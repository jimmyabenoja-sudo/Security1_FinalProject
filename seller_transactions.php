<?php
$page_title = 'Listing Transaction Records';
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'seller') {
    header('Location: buyer_home.php');
    exit();
}

$seller_id = $_SESSION['user_id'];

$filter = $_GET['filter'] ?? 'all';
$allowed_filters = ['all', 'available', 'rented', 'sold', 'inquiries'];
if (!in_array($filter, $allowed_filters, true)) {
    $filter = 'all';
}

/* -------------------------------------------------------------------------
 * Load the seller's listings and all related activity.
 * ---------------------------------------------------------------------- */
$stmt = $conn->prepare('SELECT * FROM properties WHERE seller_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$seller_id]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare('SELECT * FROM transactions WHERE seller_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$seller_id]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$transactions_by_property = [];
$transactions_by_id = [];
foreach ($transactions as $transaction) {
    $transactions_by_property[(int) $transaction['property_id']][] = $transaction;
    $transactions_by_id[(int) $transaction['id']] = $transaction;
}

$stmt = $conn->prepare('SELECT m.property_id, m.sender_id AS buyer_id,
        MIN(m.id) AS first_message_id,
        MIN(m.created_at) AS first_inquiry,
        MAX(m.created_at) AS last_inquiry,
        COUNT(*) AS message_count,
        u.username, u.first_name, u.last_name
    FROM messages m
    JOIN properties p ON p.id = m.property_id
    LEFT JOIN users u ON u.id_number = m.sender_id
    WHERE p.seller_id = ? AND m.sender_id <> ?
    GROUP BY m.property_id, m.sender_id, u.username, u.first_name, u.last_name
    ORDER BY first_inquiry ASC');
$stmt->execute([$seller_id, $seller_id]);
$inquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$inquiries_by_property = [];
$buyer_names = [];
foreach ($inquiries as $inquiry) {
    $inquiries_by_property[(int) $inquiry['property_id']][] = $inquiry;

    $buyer_name = trim(($inquiry['first_name'] ?? '') . ' ' . ($inquiry['last_name'] ?? ''));
    if ($buyer_name === '') {
        $buyer_name = $inquiry['username'] ?? $inquiry['buyer_id'];
    }
    $buyer_names[$inquiry['buyer_id']] = $buyer_name;
}

$activity_by_property = [];
try {
    $stmt = $conn->prepare('SELECT * FROM listing_activity WHERE seller_id = ? ORDER BY created_at ASC, id ASC');
    $stmt->execute([$seller_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $activity_row) {
        $activity_by_property[(int) $activity_row['property_id']][] = $activity_row;
    }
} catch (PDOException $e) {
    // Older installations may not have the listing_activity table yet.
}

/* -------------------------------------------------------------------------
 * Build one record per listing.
 * ---------------------------------------------------------------------- */
$summary = [
    'total' => count($properties),
    'available' => 0,
    'rented' => 0,
    'occupied' => 0,
    'sold' => 0,
    'unavailable' => 0,
    'inquiry_threads' => 0,
    'inquiry_contacts' => 0,
    'completed_sales' => 0.0,
    'completed_rent' => 0.0,
    'completed_count' => 0,
];

$inquirer_ids = [];
$records = [];

foreach ($properties as $property) {
    $property_id = (int) $property['id'];
    $status = listing_record_status($property['status'], $property['listing_type']);
    $property_transactions = $transactions_by_property[$property_id] ?? [];
    $property_inquiries = $inquiries_by_property[$property_id] ?? [];
    $activity = $activity_by_property[$property_id] ?? [];

    if (isset($summary[$status['key']])) {
        $summary[$status['key']]++;
    }

    $summary['inquiry_threads'] += count($property_inquiries);
    foreach ($property_inquiries as $inquiry) {
        $inquirer_ids[$inquiry['buyer_id']] = true;
    }

    $latest_transaction = $property_transactions[0] ?? null;

    // Show the selected buyer/occupant at a glance.
    $current_buyer_id = null;
    $current_buyer_name = null;

    if ($property['status'] === 'occupied') {
        foreach (array_reverse($activity) as $activity_row) {
            if ($activity_row['event_type'] === 'status_changed' && !empty($activity_row['buyer_id'])) {
                $current_buyer_id = $activity_row['buyer_id'];
                break;
            }
        }
    }

    if ($current_buyer_id === null && $latest_transaction && !empty($latest_transaction['buyer_id'])) {
        $current_buyer_id = $latest_transaction['buyer_id'];
        $current_buyer_name = $latest_transaction['buyer_name'];
    }

    if ($current_buyer_id === null) {
        foreach (array_reverse($activity) as $activity_row) {
            if ($activity_row['event_type'] === 'status_changed' && !empty($activity_row['buyer_id'])) {
                $current_buyer_id = $activity_row['buyer_id'];
                break;
            }
        }
    }

    if ($current_buyer_id !== null && $current_buyer_name === null) {
        $current_buyer_name = $buyer_names[$current_buyer_id] ?? $current_buyer_id;
    }

    $timeline = [];
    $seen = [];

    foreach ($activity as $activity_row) {
        $reference = $activity_row['reference_id'];
        $event_key = $activity_row['event_type'] . ':' . ($reference !== null ? $reference : 'row-' . $activity_row['id']);

        if (isset($seen[$event_key])) {
            continue;
        }
        $seen[$event_key] = true;

        $buyer_id = $activity_row['buyer_id'] ?? null;
        $transaction = null;

        if ($activity_row['event_type'] === 'transaction' && $reference !== null) {
            $transaction = $transactions_by_id[(int) $reference] ?? null;
        }

        $timeline[] = [
            'event_type' => $activity_row['event_type'],
            'old_status' => $activity_row['old_status'],
            'new_status' => $activity_row['new_status'],
            'details' => $activity_row['details'],
            'buyer_id' => $buyer_id,
            'buyer_name' => $buyer_id ? ($buyer_names[$buyer_id] ?? $buyer_id) : null,
            'transaction' => $transaction,
            'created_at' => $activity_row['created_at'],
        ];
    }

    // Fall back to the listing date for installations without a logged "listed" event.
    $listed_key = 'listed:' . $property_id;
    if (!isset($seen[$listed_key])) {
        $seen[$listed_key] = true;
        $timeline[] = [
            'event_type' => 'listed',
            'old_status' => null,
            'new_status' => $property['status'],
            'details' => 'Listing published.',
            'buyer_id' => null,
            'buyer_name' => null,
            'transaction' => null,
            'created_at' => $property['created_at'],
        ];
    }

    // Fall back to message data for inquiries that were not logged.
    foreach ($property_inquiries as $inquiry) {
        $reference = $inquiry['first_message_id'] ?? $inquiry['buyer_id'];
        $inquiry_key = 'inquiry:' . $reference;
        if (isset($seen[$inquiry_key])) {
            continue;
        }
        $seen[$inquiry_key] = true;
        $timeline[] = [
            'event_type' => 'inquiry',
            'old_status' => null,
            'new_status' => null,
            'details' => 'First inquiry received.',
            'buyer_id' => $inquiry['buyer_id'],
            'buyer_name' => $buyer_names[$inquiry['buyer_id']] ?? $inquiry['buyer_id'],
            'transaction' => null,
            'created_at' => $inquiry['first_inquiry'],
        ];
    }

    // Fall back to transaction data for transactions that were not logged.
    foreach ($property_transactions as $transaction) {
        $transaction_key = 'transaction:' . $transaction['id'];
        if (isset($seen[$transaction_key])) {
            continue;
        }
        $seen[$transaction_key] = true;
        $timeline[] = [
            'event_type' => 'transaction',
            'old_status' => null,
            'new_status' => $transaction['transaction_type'] === 'rent' ? 'rented' : 'sold',
            'details' => '',
            'buyer_id' => $transaction['buyer_id'],
            'buyer_name' => $transaction['buyer_name'] ?: ($buyer_names[$transaction['buyer_id']] ?? null),
            'transaction' => $transaction,
            'created_at' => $transaction['created_at'],
        ];
    }

    usort($timeline, function ($a, $b) {
        $compare = strcmp((string) $a['created_at'], (string) $b['created_at']);
        if ($compare !== 0) {
            return $compare;
        }

        $order = ['listed' => 0, 'inquiry' => 1, 'updated' => 2, 'status_changed' => 3, 'transaction' => 4];

        return ($order[$a['event_type']] ?? 9) <=> ($order[$b['event_type']] ?? 9);
    });

    $records[] = [
        'property' => $property,
        'status' => $status,
        'transactions' => $property_transactions,
        'latest_transaction' => $latest_transaction,
        'inquiries' => $property_inquiries,
        'timeline' => $timeline,
        'current_buyer_name' => $current_buyer_name,
    ];
}

$summary['inquiry_contacts'] = count($inquirer_ids);

foreach ($transactions as $transaction) {
    if ($transaction['status'] !== 'completed') {
        continue;
    }

    $summary['completed_count']++;
    if ($transaction['transaction_type'] === 'rent') {
        $summary['completed_rent'] += (float) $transaction['amount'];
    } else {
        $summary['completed_sales'] += (float) $transaction['amount'];
    }
}

$filtered_records = array_values(array_filter($records, function ($record) use ($filter) {
    if ($filter === 'available') {
        return $record['status']['key'] === 'available';
    }
    if ($filter === 'rented') {
        return in_array($record['status']['key'], ['rented', 'occupied'], true);
    }
    if ($filter === 'sold') {
        return $record['status']['key'] === 'sold';
    }
    if ($filter === 'inquiries') {
        return count($record['inquiries']) > 0;
    }

    return true;
}));

$tx_styles = [
    'completed' => ['#f0fdf4', '#166534'],
    'pending' => ['#fffbeb', '#b45309'],
    'cancelled' => ['#fef2f2', '#b91c1c'],
];

$filters = [
    'all' => 'All Listings',
    'available' => 'Available',
    'rented' => 'Rented / Occupied',
    'sold' => 'Sold',
    'inquiries' => 'With Inquiries',
];

$event_dot_colors = [
    'listed' => '#2563eb',
    'inquiry' => '#d97706',
    'updated' => '#7c3aed',
    'status_changed' => '#64748b',
    'transaction' => '#16a34a',
];

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> Seller Records
        </div>
        <h1>Listing <span>Transaction Records</span></h1>
        <p>Every listing, buyer inquiry, status change, and completed deal in one place.</p>
    </div>
    <div class="welcome-actions" style="display: flex; gap: 8px; flex-wrap: wrap;">
        <a href="seller_listings.php" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;">My Listings</a>
        <a href="seller_listing_form.php" class="btn btn-primary" style="font-size: 13.5px; padding: 9px 18px;">+ Add Listing</a>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 14px; margin-bottom: 18px;">
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: var(--shadow-sm);">
        <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px;">Total Listings</div>
        <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: #1e40af; margin-top: 4px;"><?php echo (int) $summary['total']; ?></div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;"><?php echo (int) $summary['available']; ?> available &bull; <?php echo (int) $summary['unavailable']; ?> unavailable</div>
    </div>
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: var(--shadow-sm);">
        <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px;">Available Now</div>
        <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: #166534; margin-top: 4px;"><?php echo (int) $summary['available']; ?></div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">Open for inquiries</div>
    </div>
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: var(--shadow-sm);">
        <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px;">Rented / Occupied</div>
        <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: #b45309; margin-top: 4px;"><?php echo (int) ($summary['rented'] + $summary['occupied']); ?></div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;"><?php echo (int) $summary['rented']; ?> rented &bull; <?php echo (int) $summary['occupied']; ?> occupied</div>
    </div>
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: var(--shadow-sm);">
        <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px;">Sold</div>
        <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: #b91c1c; margin-top: 4px;"><?php echo (int) $summary['sold']; ?></div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">Sale listings marked sold</div>
    </div>
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: var(--shadow-sm);">
        <div style="font-size: 11.5px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px;">Inquiries</div>
        <div style="font-family: var(--font-heading); font-size: 24px; font-weight: 800; color: #1d4ed8; margin-top: 4px;"><?php echo (int) $summary['inquiry_threads']; ?></div>
        <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;"><?php echo (int) $summary['inquiry_contacts']; ?> unique buyer<?php echo $summary['inquiry_contacts'] === 1 ? '' : 's'; ?></div>
    </div>
</div>

<div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px; margin-bottom: 20px; display: flex; gap: 18px; flex-wrap: wrap; font-size: 12.5px; color: #475569;">
    <span><strong>Completed sales:</strong> &#8369;<?php echo number_format($summary['completed_sales'], 0); ?></span>
    <span><strong>Monthly rent value:</strong> &#8369;<?php echo number_format($summary['completed_rent'], 0); ?></span>
    <span><strong>Closed deals:</strong> <?php echo (int) $summary['completed_count']; ?></span>
</div>

<div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px;">
    <?php foreach ($filters as $filter_key => $filter_label): ?>
        <a href="seller_transactions.php?filter=<?php echo urlencode($filter_key); ?>"
           style="padding: 8px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 700; text-decoration: none; border: 1px solid <?php echo $filter === $filter_key ? '#2563eb' : '#cbd5e1'; ?>; background: <?php echo $filter === $filter_key ? '#2563eb' : '#ffffff'; ?>; color: <?php echo $filter === $filter_key ? '#ffffff' : '#475569'; ?>;">
            <?php echo htmlspecialchars($filter_label); ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($summary['total'] === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 44px; text-align: center; color: #64748b;">
        <div style="font-size: 34px; margin-bottom: 8px; color: #cbd5e1;">&#128203;</div>
        <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #334155;">No listings yet.</p>
        <p style="margin-bottom: 18px;">Add your first listing and its inquiries, status, and deals will be recorded here.</p>
        <a href="seller_listing_form.php" class="btn btn-primary" style="padding: 10px 24px;">+ Add New Listing</a>
    </div>
<?php elseif (count($filtered_records) === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 36px; text-align: center; color: #64748b;">
        <p style="font-size: 15px; font-weight: 600; margin-bottom: 8px; color: #334155;">No records match this filter.</p>
        <a href="seller_transactions.php" style="font-size: 13px; color: #1d4ed8; font-weight: 700; text-decoration: none;">Show all listings</a>
    </div>
<?php else: ?>
    <?php foreach ($filtered_records as $record): ?>
        <?php
        $property = $record['property'];
        $property_id = (int) $property['id'];
        $status = $record['status'];
        $property_inquiries = $record['inquiries'];
        $latest_transaction = $record['latest_transaction'];
        $timeline = $record['timeline'];
        ?>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: var(--shadow-sm); padding: 20px 22px; margin-bottom: 16px;">
            <div style="display: flex; gap: 16px; align-items: flex-start; flex-wrap: wrap;">
                <img src="<?php echo htmlspecialchars(property_image_url($property['image'])); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>"
                     data-full-image="<?php echo htmlspecialchars(property_image_url($property['image'])); ?>"
                     data-image-alt="<?php echo htmlspecialchars($property['title']); ?>"
                     title="View full photo"
                     style="width: 120px; height: 88px; object-fit: cover; border-radius: 10px; flex-shrink: 0; cursor: zoom-in;">

                <div style="flex: 1; min-width: 220px;">
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 5px;">
                        <a href="property.php?id=<?php echo $property_id; ?>" style="font-weight: 800; color: #0b1527; text-decoration: none; font-size: 16px;">
                            <?php echo htmlspecialchars($property['title']); ?>
                        </a>
                        <span style="background: <?php echo $status['background']; ?>; color: <?php echo $status['color']; ?>; border-radius: 999px; padding: 4px 10px; font-size: 11.5px; font-weight: 700;">
                            <?php echo htmlspecialchars($status['label']); ?>
                        </span>
                        <span style="background: #eff6ff; color: #1d4ed8; border-radius: 999px; padding: 4px 10px; font-size: 11.5px; font-weight: 700;">
                            <?php echo $property['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?>
                        </span>
                    </div>
                    <div style="font-size: 12.5px; color: #64748b;">
                        <?php echo htmlspecialchars($property['city']); ?> &bull;
                        Listed <?php echo date('M j, Y', strtotime($property['created_at'])); ?> &bull;
                        Listing #<?php echo $property_id; ?>
                    </div>
                    <?php if (!empty($record['current_buyer_name']) && in_array($status['key'], ['rented', 'sold', 'occupied'], true)): ?>
                        <div style="font-size: 12.5px; color: #475569; margin-top: 4px;">
                            <?php
                            if ($status['key'] === 'rented') {
                                echo 'Rented to: ';
                            } elseif ($status['key'] === 'sold') {
                                echo 'Sold to: ';
                            } else {
                                echo 'Occupied by: ';
                            }
                            ?>
                            <strong><?php echo htmlspecialchars($record['current_buyer_name']); ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="text-align: right; min-width: 150px;">
                    <div style="font-family: var(--font-heading); font-size: 20px; font-weight: 800; color: #1e40af;">
                        <?php echo format_property_price($property['price'], $property['listing_type']); ?>
                    </div>
                    <div style="font-size: 11.5px; color: #94a3b8; margin-top: 3px;">
                        <?php echo count($property_inquiries); ?> inquir<?php echo count($property_inquiries) === 1 ? 'y' : 'ies'; ?>
                    </div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 14px; margin-top: 18px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                    <div style="font-size: 11.5px; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 10px;">
                        Buyer Inquiries (<?php echo count($property_inquiries); ?>)
                    </div>

                    <?php if (count($property_inquiries) === 0): ?>
                        <p style="font-size: 13px; color: #94a3b8; margin: 0;">No inquiries yet.</p>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <?php foreach ($property_inquiries as $inquiry): ?>
                                <?php
                                $buyer_name = trim(($inquiry['first_name'] ?? '') . ' ' . ($inquiry['last_name'] ?? ''));
                                if ($buyer_name === '') {
                                    $buyer_name = $inquiry['username'] ?? $inquiry['buyer_id'];
                                }
                                $initial = strtoupper(mb_substr($buyer_name, 0, 1));
                                ?>
                                <div style="display: flex; gap: 10px; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                                    <div style="display: flex; gap: 10px; align-items: center; min-width: 0;">
                                        <div style="width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #1e40af, #2563eb); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; flex-shrink: 0;">
                                            <?php echo htmlspecialchars($initial); ?>
                                        </div>
                                        <div style="min-width: 0;">
                                            <div style="font-weight: 700; color: #0b1527; font-size: 13px;">
                                                <?php echo htmlspecialchars($buyer_name); ?>
                                                <span style="font-size: 11.5px; color: #94a3b8; font-weight: 500;">@<?php echo htmlspecialchars($inquiry['username'] ?? $inquiry['buyer_id']); ?></span>
                                            </div>
                                            <div style="font-size: 11.5px; color: #64748b;">
                                                First: <?php echo date('M j, Y', strtotime($inquiry['first_inquiry'])); ?>
                                                &bull; <?php echo (int) $inquiry['message_count']; ?> message<?php echo (int) $inquiry['message_count'] === 1 ? '' : 's'; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <a href="seller_chat.php?property_id=<?php echo $property_id; ?>&buyer_id=<?php echo urlencode($inquiry['buyer_id']); ?>"
                                       class="btn" style="padding: 6px 10px; font-size: 11.5px; background: #eff6ff; color: #1d4ed8; white-space: nowrap;">Chat</a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;">
                    <div style="font-size: 11.5px; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 10px;">
                        Latest Transaction
                    </div>

                    <?php if (!$latest_transaction): ?>
                        <p style="font-size: 13px; color: #94a3b8; margin: 0;">No transaction recorded yet.</p>
                    <?php else: ?>
                        <?php $tx_style = $tx_styles[$latest_transaction['status']] ?? ['#f1f5f9', '#475569']; ?>
                        <div style="display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                            <div>
                                <div style="font-weight: 800; color: #0b1527; font-size: 13.5px;">
                                    <?php echo $latest_transaction['transaction_type'] === 'rent' ? 'Rental' : 'Sale'; ?>
                                    &bull; <?php echo format_property_price($latest_transaction['amount'], $latest_transaction['transaction_type']); ?>
                                </div>
                                <div style="font-size: 12px; color: #64748b; margin-top: 3px;">
                                    Buyer: <?php echo htmlspecialchars($latest_transaction['buyer_name'] ?: '—'); ?>
                                </div>
                                <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">
                                    <?php echo date('M j, Y g:i A', strtotime($latest_transaction['created_at'])); ?>
                                </div>
                            </div>
                            <span style="background: <?php echo $tx_style[0]; ?>; color: <?php echo $tx_style[1]; ?>; border-radius: 999px; padding: 4px 10px; font-size: 11.5px; font-weight: 700; align-self: flex-start;">
                                <?php echo ucfirst($latest_transaction['status']); ?>
                            </span>
                        </div>
                        <?php if (count($record['transactions']) > 1): ?>
                            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 8px;">
                                + <?php echo count($record['transactions']) - 1; ?> earlier transaction<?php echo count($record['transactions']) - 1 === 1 ? '' : 's'; ?> in the activity record below.
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <details style="margin-top: 16px; border-top: 1px solid #e2e8f0; padding-top: 14px;">
                <summary style="cursor: pointer; font-weight: 700; color: #1d4ed8; font-size: 12.5px;">
                    View full activity record (<?php echo count($timeline); ?> event<?php echo count($timeline) === 1 ? '' : 's'; ?>)
                </summary>

                <div style="margin-top: 14px; border-left: 2px solid #e2e8f0; padding-left: 16px;">
                    <?php foreach ($timeline as $event): ?>
                        <?php
                        $dot_color = $event_dot_colors[$event['event_type']] ?? '#94a3b8';
                        $transaction = $event['transaction'];

                        if ($event['event_type'] === 'listed') {
                            $event_title = 'Listing published';
                        } elseif ($event['event_type'] === 'inquiry') {
                            $event_title = 'Inquiry from ' . ($event['buyer_name'] ?: 'a buyer');
                        } elseif ($event['event_type'] === 'updated') {
                            $event_title = 'Listing details updated';
                        } elseif ($event['event_type'] === 'status_changed') {
                            $event_title = 'Status changed';
                        } elseif ($event['event_type'] === 'transaction') {
                            $event_title = $transaction
                                ? ($transaction['transaction_type'] === 'rent' ? 'Rental completed' : 'Sale completed')
                                : 'Transaction recorded';
                        } else {
                            $event_title = ucfirst(str_replace('_', ' ', $event['event_type']));
                        }

                        if ($event['event_type'] === 'transaction' && $transaction) {
                            $event_detail = ($transaction['transaction_type'] === 'rent' ? 'Rental' : 'Sale')
                                . ' with ' . ($transaction['buyer_name'] ?: 'buyer')
                                . ' for PHP ' . number_format((float) $transaction['amount'], 0) . '.';
                        } else {
                            $event_detail = $event['details'] ?: '';
                        }

                        if ($event['event_type'] === 'status_changed' && $event['buyer_name']
                            && strpos($event_detail, $event['buyer_name']) === false) {
                            $event_detail = trim($event_detail . ' Buyer: ' . $event['buyer_name'] . '.');
                        }
                        ?>
                        <div style="position: relative; padding-bottom: 14px;">
                            <span style="position: absolute; left: -21px; top: 4px; width: 9px; height: 9px; border-radius: 50%; background: <?php echo $dot_color; ?>; border: 2px solid #ffffff; box-shadow: 0 0 0 1px <?php echo $dot_color; ?>;"></span>
                            <div style="font-weight: 700; color: #0b1527; font-size: 13px;"><?php echo htmlspecialchars($event_title); ?></div>
                            <?php if ($event_detail !== ''): ?>
                                <div style="font-size: 12.5px; color: #64748b; margin-top: 2px;"><?php echo htmlspecialchars($event_detail); ?></div>
                            <?php endif; ?>
                            <div style="font-size: 11.5px; color: #94a3b8; margin-top: 2px;">
                                <?php echo date('M j, Y g:i A', strtotime($event['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </details>

            <div style="display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap;">
                <a href="property.php?id=<?php echo $property_id; ?>" class="btn" style="padding: 7px 14px; font-size: 12px; background: #eff6ff; color: #1d4ed8;">View Listing</a>
                <a href="seller_messages.php" class="btn" style="padding: 7px 14px; font-size: 12px; background: #f1f5f9; color: #334155;">Messages</a>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

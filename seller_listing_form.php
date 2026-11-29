<?php
$page_title = 'Add Listing';
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

$is_admin = (($_SESSION['role'] ?? '') === 'admin');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!$is_admin && ($_SESSION['account_type'] ?? '') !== 'seller') {
    header('Location: buyer_home.php');
    exit();
}

$seller_id = $is_admin ? '' : $_SESSION['user_id'];
$max_images = 8;

$property_types = ['house', 'condo', 'apartment', 'villa', 'lot', 'commercial'];
$status_options = ['available' => 'Available', 'occupied' => 'Occupied', 'sold' => 'Sold / Rented', 'unavailable' => 'Unavailable'];

$editing = false;
$property = null;
$existing_images = [];
$edit_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($edit_id) {
    if ($is_admin) {
        $stmt = $conn->prepare('SELECT * FROM properties WHERE id = ?');
        $stmt->execute([$edit_id]);
    } else {
        $stmt = $conn->prepare('SELECT * FROM properties WHERE id = ? AND seller_id = ?');
        $stmt->execute([$edit_id, $seller_id]);
    }
    $property = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$property) {
        $not_found_location = $is_admin
            ? 'admin_listings.php?error=' . urlencode('That listing could not be found.')
            : 'seller_listings.php?error=' . urlencode('That listing could not be found.');
        header('Location: ' . $not_found_location);
        exit();
    }

    $editing = true;
    $page_title = 'Edit Listing';

    // Administrators edit the listing on behalf of its seller.
    if ($is_admin) {
        $seller_id = (string) $property['seller_id'];
    }

    $existing_images = property_gallery_rows($conn, $property['id']);

    // Legacy listings may only have a cover image. Create the gallery row once.
    if (count($existing_images) === 0 && $property['image'] !== '') {
        $stmt = $conn->prepare('INSERT INTO property_images (property_id, image, sort_order) VALUES (?, ?, 0)');
        $stmt->execute([$property['id'], $property['image']]);
        $existing_images = property_gallery_rows($conn, $property['id']);
    }
}

// Administrators moderate listings; they do not create new ones.
if ($is_admin && !$editing) {
    header('Location: admin_listings.php?error=' . urlencode('Administrators can edit or remove listings, but not create new ones.'));
    exit();
}

$stmt = $conn->prepare('SELECT first_name, last_name, username FROM users WHERE id_number = ?');
$stmt->execute([$seller_id]);
$seller_row = $stmt->fetch(PDO::FETCH_ASSOC);
$seller_name = trim(($seller_row['first_name'] ?? '') . ' ' . ($seller_row['last_name'] ?? ''));
if ($seller_name === '') {
    $seller_name = $seller_row['username'] ?? $seller_id;
}

$inquirers = [];
$current_buyer_id = '';
if ($editing) {
    $inquirers = property_inquirers($conn, (int) $property['id'], $seller_id);

    if (in_array($property['status'], ['occupied', 'sold'], true)) {
        $stmt = $conn->prepare("SELECT buyer_id FROM transactions
            WHERE property_id = ? AND status = 'completed' AND buyer_id IS NOT NULL
            ORDER BY created_at DESC, id DESC
            LIMIT 1");
        $stmt->execute([$property['id']]);
        $current_buyer_id = (string) $stmt->fetchColumn();

        if ($current_buyer_id === '') {
            try {
                $stmt = $conn->prepare("SELECT buyer_id FROM listing_activity
                    WHERE property_id = ? AND event_type = 'status_changed' AND buyer_id IS NOT NULL
                    ORDER BY created_at DESC, id DESC
                    LIMIT 1");
                $stmt->execute([$property['id']]);
                $current_buyer_id = (string) $stmt->fetchColumn();
            } catch (PDOException $e) {
                $current_buyer_id = '';
            }
        }
    }
}

$form = [
    'title' => $property['title'] ?? '',
    'description' => $property['description'] ?? '',
    'property_type' => $property['property_type'] ?? 'house',
    'listing_type' => $property['listing_type'] ?? 'sale',
    'price' => $property['price'] ?? '',
    'city' => $property['city'] ?? '',
    'address' => $property['address'] ?? '',
    'beds' => $property['beds'] ?? 0,
    'baths' => $property['baths'] ?? 0,
    'area_sqft' => $property['area_sqft'] ?? 0,
    'status' => $property['status'] ?? 'available',
    'buyer_id' => $current_buyer_id,
];

$errors = [];
$selected_buyer = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['title'] = trim($_POST['title'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['property_type'] = trim($_POST['property_type'] ?? '');
    $form['listing_type'] = trim($_POST['listing_type'] ?? '');
    $form['price'] = trim($_POST['price'] ?? '');
    $form['city'] = trim($_POST['city'] ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $form['beds'] = trim($_POST['beds'] ?? '0');
    $form['baths'] = trim($_POST['baths'] ?? '0');
    $form['area_sqft'] = trim($_POST['area_sqft'] ?? '0');
    $form['status'] = trim($_POST['status'] ?? 'available');
    $form['buyer_id'] = trim($_POST['buyer_id'] ?? '');

    if ($form['title'] === '') {
        $errors[] = 'Please enter a listing title.';
    } elseif (mb_strlen($form['title']) > 150) {
        $errors[] = 'The title must not exceed 150 characters.';
    }

    if ($form['description'] === '') {
        $errors[] = 'Please add a short description.';
    }

    if (!in_array($form['property_type'], $property_types, true)) {
        $errors[] = 'Please choose a valid property type.';
    }

    if (!in_array($form['listing_type'], ['sale', 'rent'], true)) {
        $errors[] = 'Please choose a valid listing type.';
    }

    $price_clean = str_replace([',', ' ', "\xC2\xA0"], '', $form['price']);
    if ($price_clean === '' || !is_numeric($price_clean) || (float) $price_clean <= 0) {
        $errors[] = 'Please enter a valid price greater than zero.';
    }

    if ($form['city'] === '' || mb_strlen($form['city']) > 100) {
        $errors[] = 'Please enter a city (maximum 100 characters).';
    }

    if ($form['address'] === '' || mb_strlen($form['address']) > 255) {
        $errors[] = 'Please enter an address (maximum 255 characters).';
    }

    if (!is_numeric($form['beds']) || (int) $form['beds'] < 0) {
        $errors[] = 'Bedrooms must be zero or more.';
    }

    if (!is_numeric($form['baths']) || (float) $form['baths'] < 0) {
        $errors[] = 'Bathrooms must be zero or more.';
    }

    if (!is_numeric($form['area_sqft']) || (int) $form['area_sqft'] < 0) {
        $errors[] = 'Floor area must be zero or more.';
    }

    if (!array_key_exists($form['status'], $status_options)) {
        $errors[] = 'Please choose a valid status.';
    }

    if (in_array($form['status'], ['occupied', 'sold'], true) && count($inquirers) > 0) {
        if ($form['buyer_id'] === '') {
            $errors[] = 'Please select the buyer who occupied or bought this listing.';
        } else {
            foreach ($inquirers as $inquirer) {
                if ((string) $inquirer['buyer_id'] === $form['buyer_id']) {
                    $selected_buyer = $inquirer;
                    break;
                }
            }

            if (!$selected_buyer) {
                $errors[] = 'The selected buyer is not linked to this listing.';
            }
        }
    } elseif (!in_array($form['status'], ['occupied', 'sold'], true)) {
        $form['buyer_id'] = '';
    }

    // Collect uploaded files (supports the multiple `images[]` input).
    $upload_files = [];
    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        foreach ($_FILES['images']['name'] as $i => $name) {
            $error = $_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $upload_files[] = [
                'error' => $error,
                'size' => $_FILES['images']['size'][$i] ?? 0,
                'tmp_name' => $_FILES['images']['tmp_name'][$i] ?? '',
            ];
        }
    }

    $new_images = [];
    $ext_map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    foreach ($upload_files as $file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'One of the photos failed to upload. Please try again.';
            continue;
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Each photo must be 5MB or smaller.';
            continue;
        }

        $info = @getimagesize($file['tmp_name']);
        $mime = $info['mime'] ?? '';

        if (!isset($ext_map[$mime])) {
            $errors[] = 'Photos must be JPG, PNG, or WEBP images.';
            continue;
        }

        $filename = 'prop_' . bin2hex(random_bytes(8)) . '.' . $ext_map[$mime];
        $destination = __DIR__ . '/assets/uploads/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $new_images[] = 'uploads/' . $filename;
        } else {
            $errors[] = 'One of the photos could not be saved. Please try again.';
        }
    }

    $remove_ids = [];
    if ($editing) {
        $posted_removals = $_POST['remove_images'] ?? [];
        if (is_array($posted_removals)) {
            $valid_ids = array_map('intval', array_column($existing_images, 'id'));
            $remove_ids = array_values(array_intersect(array_map('intval', $posted_removals), $valid_ids));
        }
    }

    $remaining_count = $editing ? count($existing_images) - count($remove_ids) : 0;
    $total_after_upload = $remaining_count + count($new_images);

    if ($total_after_upload === 0) {
        $errors[] = 'Please upload at least one photo for the listing.';
    } elseif ($total_after_upload > $max_images) {
        $errors[] = 'You can upload up to ' . $max_images . ' photos per listing.';
    }

    if (count($errors) > 0) {
        foreach ($new_images as $image_path) {
            @unlink(__DIR__ . '/assets/' . $image_path);
        }
    }

    if (count($errors) === 0) {
        $beds = (int) $form['beds'];
        $baths = (float) $form['baths'];
        $area_sqft = (int) $form['area_sqft'];
        $price = (float) $price_clean;

        if ($editing) {
            // Remove checked gallery photos.
            if (count($remove_ids) > 0) {
                $placeholders = implode(',', array_fill(0, count($remove_ids), '?'));
                $params = array_merge([$property['id']], $remove_ids);

                $stmt = $conn->prepare("SELECT id, image FROM property_images WHERE property_id = ? AND id IN ($placeholders)");
                $stmt->execute($params);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    if (strpos($row['image'], 'uploads/') === 0) {
                        @unlink(__DIR__ . '/assets/' . $row['image']);
                    }
                }

                $stmt = $conn->prepare("DELETE FROM property_images WHERE property_id = ? AND id IN ($placeholders)");
                $stmt->execute($params);
            }

            // Append newly uploaded photos.
            $stmt = $conn->prepare('SELECT COALESCE(MAX(sort_order), -1) FROM property_images WHERE property_id = ?');
            $stmt->execute([$property['id']]);
            $next_order = (int) $stmt->fetchColumn() + 1;

            $stmt = $conn->prepare('INSERT INTO property_images (property_id, image, sort_order) VALUES (?, ?, ?)');
            foreach ($new_images as $offset => $image_path) {
                $stmt->execute([$property['id'], $image_path, $next_order + $offset]);
            }

            // Decide which photo is the cover.
            $gallery_after = property_gallery_rows($conn, $property['id']);
            $selected_cover_id = filter_input(INPUT_POST, 'cover_image', FILTER_VALIDATE_INT);
            $cover_value = null;

            if ($selected_cover_id) {
                foreach ($gallery_after as $row) {
                    if ((int) $row['id'] === (int) $selected_cover_id) {
                        $cover_value = $row['image'];
                        break;
                    }
                }
            }

            if ($cover_value === null) {
                foreach ($gallery_after as $row) {
                    if ($row['image'] === $property['image']) {
                        $cover_value = $row['image'];
                        break;
                    }
                }
            }

            if ($cover_value === null && count($gallery_after) > 0) {
                $cover_value = $gallery_after[0]['image'];
            }

            $old_status = $property['status'];
            $old_listing_type = $property['listing_type'];
            $old_buyer_id = $current_buyer_id;

            $stmt = $conn->prepare('UPDATE properties
                SET title = ?, description = ?, property_type = ?, listing_type = ?, price = ?,
                    city = ?, address = ?, beds = ?, baths = ?, area_sqft = ?, status = ?, image = ?
                WHERE id = ? AND seller_id = ?');
            $stmt->execute([
                $form['title'], $form['description'], $form['property_type'], $form['listing_type'], $price,
                $form['city'], $form['address'], $beds, $baths, $area_sqft, $form['status'], $cover_value,
                $property['id'], $seller_id
            ]);

            log_listing_activity($conn, $seller_id, $property['id'], 'updated', [
                'details' => 'Listing details updated.',
            ]);

            $buyer_changed = $selected_buyer
                && (string) $selected_buyer['buyer_id'] !== (string) $old_buyer_id;

            if ($old_status !== $form['status'] || $buyer_changed) {
                if ($old_status !== $form['status']) {
                    $status_details = 'Status changed from ' . listing_status_label($old_status, $old_listing_type)
                        . ' to ' . listing_status_label($form['status'], $form['listing_type']) . '.';
                } else {
                    $status_details = 'Buyer/occupant updated.';
                }

                if ($selected_buyer) {
                    $status_details .= ' Buyer: ' . $selected_buyer['display_name'] . '.';
                }

                log_listing_activity($conn, $seller_id, $property['id'], 'status_changed', [
                    'old_status' => $old_status,
                    'new_status' => $form['status'],
                    'buyer_id' => $selected_buyer['buyer_id'] ?? null,
                    'details' => $status_details,
                ]);
            }

            $saved_id = (int) $property['id'];
            $success_message = 'Listing updated successfully.';
        } else {
            $cover_value = $new_images[0];

            $stmt = $conn->prepare('INSERT INTO properties
                (seller_id, seller_name, title, description, property_type, listing_type, price,
                 city, address, beds, baths, area_sqft, status, image)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $seller_id, $seller_name, $form['title'], $form['description'], $form['property_type'],
                $form['listing_type'], $price, $form['city'], $form['address'], $beds, $baths,
                $area_sqft, $form['status'], $cover_value
            ]);

            $saved_id = (int) $conn->lastInsertId();

            $stmt = $conn->prepare('INSERT INTO property_images (property_id, image, sort_order) VALUES (?, ?, ?)');
            foreach ($new_images as $offset => $image_path) {
                $stmt->execute([$saved_id, $image_path, $offset]);
            }

            log_listing_activity($conn, $seller_id, $saved_id, 'listed', [
                'reference_id' => $saved_id,
                'new_status' => $form['status'],
                'details' => 'Listing published.',
            ]);

            $success_message = 'Listing published successfully.';
        }

        $should_record_transaction = $form['status'] === 'sold'
            || ($form['status'] === 'occupied' && $form['listing_type'] === 'rent');

        if ($should_record_transaction) {
            record_sold_transaction(
                $conn,
                $saved_id,
                $seller_id,
                $price,
                $form['listing_type'],
                $selected_buyer['buyer_id'] ?? null,
                $selected_buyer['display_name'] ?? null
            );
        }

        $success_location = $is_admin
            ? 'admin_listings.php?success=' . urlencode($success_message)
            : 'seller_listings.php?success=' . urlencode($success_message);
        header('Location: ' . $success_location);
        exit();
    }
}

include 'includes/header.php';
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> Seller Listings
        </div>
        <h1><?php echo $editing ? 'Edit' : 'Add'; ?> <span>Listing</span></h1>
        <p>Fill in the property details and upload one or more photos.</p>
    </div>
    <div class="welcome-actions">
        <a href="<?php echo $is_admin ? 'admin_listings.php' : 'seller_listings.php'; ?>" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;"><?php echo $is_admin ? 'Back to Listings' : 'Back to My Listings'; ?></a>
    </div>
</div>

<?php if (count($errors) > 0): ?>
    <div class="alert alert-error" role="alert" style="margin-bottom: 18px; display: block;">
        <strong>Please fix the following:</strong>
        <ul style="margin: 6px 0 0 18px; padding: 0;">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="listing-form-panel" style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 26px 28px; box-shadow: var(--shadow-sm);">
    <form action="seller_listing_form.php<?php echo $editing ? '?id=' . (int) $property['id'] : ''; ?>" method="POST" enctype="multipart/form-data" autocomplete="off">
        <div class="section-title">Listing Details</div>

        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" maxlength="150" value="<?php echo htmlspecialchars($form['title']); ?>" required autocomplete="off">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4" required
                      style="width: 100%; padding: 11px 13px; border: 1.5px solid var(--border-color); border-radius: var(--radius-sm); font-size: 14px; font-family: var(--font-body); background: #f8fafc; resize: vertical; box-sizing: border-box;"><?php echo htmlspecialchars($form['description']); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="property_type">Property Type</label>
                <select id="property_type" name="property_type" required>
                    <?php foreach ($property_types as $t): ?>
                        <option value="<?php echo $t; ?>" <?php echo $form['property_type'] === $t ? 'selected' : ''; ?>>
                            <?php echo property_type_label($t); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="listing_type">Listing Type</label>
                <select id="listing_type" name="listing_type" required>
                    <option value="sale" <?php echo $form['listing_type'] === 'sale' ? 'selected' : ''; ?>>For Sale</option>
                    <option value="rent" <?php echo $form['listing_type'] === 'rent' ? 'selected' : ''; ?>>For Rent</option>
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <?php foreach ($status_options as $value => $label): ?>
                        <option value="<?php echo $value; ?>" <?php echo $form['status'] === $value ? 'selected' : ''; ?>>
                            <?php echo $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-row" id="buyer-group" style="display: none;">
            <div class="form-group">
                <label for="buyer_id">Buyer / Occupant</label>
                <?php if ($editing && count($inquirers) > 0): ?>
                    <select id="buyer_id" name="buyer_id"
                            data-has-buyers="1">
                        <option value="">Select buyer</option>
                        <?php foreach ($inquirers as $inquirer): ?>
                            <option value="<?php echo htmlspecialchars($inquirer['buyer_id']); ?>"
                                <?php echo $form['buyer_id'] === (string) $inquirer['buyer_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($inquirer['display_name']); ?>
                                <?php if (!empty($inquirer['username'])): ?> (@<?php echo htmlspecialchars($inquirer['username']); ?>)<?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">
                        Choose the buyer who occupied or bought this listing. Only buyers who sent an inquiry are shown.
                    </div>
                <?php else: ?>
                    <div style="padding: 10px 13px; border: 1px solid #e2e8f0; border-radius: var(--radius-sm); background: #f8fafc; font-size: 13px; color: #64748b;">
                        <?php echo $editing
                            ? 'No buyer inquiries yet. You can still save the status without a buyer.'
                            : 'Buyer selection becomes available after a buyer inquires about this listing.'; ?>
                    </div>
                    <input type="hidden" id="buyer_id" name="buyer_id" value="">
                <?php endif; ?>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Price (&#8369;)</label>
                <input type="number" id="price" name="price" min="0" step="any" value="<?php echo htmlspecialchars($form['price']); ?>" required autocomplete="off">
            </div>
            <div class="form-group">
                <label for="city">City</label>
                <input type="text" id="city" name="city" maxlength="100" value="<?php echo htmlspecialchars($form['city']); ?>" required autocomplete="off">
            </div>
        </div>

        <div class="form-group">
            <label for="address">Address</label>
            <input type="text" id="address" name="address" maxlength="255" value="<?php echo htmlspecialchars($form['address']); ?>" required autocomplete="off">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="beds">Bedrooms</label>
                <input type="number" id="beds" name="beds" min="0" step="1" value="<?php echo htmlspecialchars($form['beds']); ?>" autocomplete="off">
            </div>
            <div class="form-group">
                <label for="baths">Bathrooms</label>
                <input type="number" id="baths" name="baths" min="0" step="0.5" value="<?php echo htmlspecialchars($form['baths']); ?>" autocomplete="off">
            </div>
            <div class="form-group">
                <label for="area_sqft">Floor Area (sq ft)</label>
                <input type="number" id="area_sqft" name="area_sqft" min="0" step="1" value="<?php echo htmlspecialchars($form['area_sqft']); ?>" autocomplete="off">
            </div>
        </div>

        <div class="section-title">Photos</div>

        <?php if ($editing && count($existing_images) > 0): ?>
            <p style="font-size: 13px; color: #64748b; margin: 0 0 12px;">
                Pick a cover photo, or tick Remove to delete a photo from this listing.
            </p>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; margin-bottom: 18px;">
                <?php foreach ($existing_images as $gallery_image): ?>
                    <div style="border: 1px solid #e2e8f0; border-radius: 12px; padding: 8px; background: #f8fafc;">
                        <img src="<?php echo htmlspecialchars(property_image_url($gallery_image['image'])); ?>" alt="Listing photo"
                             data-full-image="<?php echo htmlspecialchars(property_image_url($gallery_image['image'])); ?>"
                             data-image-alt="<?php echo htmlspecialchars($property['title']); ?>"
                             title="View full photo"
                             style="width: 100%; height: 100px; object-fit: cover; border-radius: 8px; display: block; cursor: zoom-in;">
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #475569; margin-top: 8px;">
                            <input type="radio" name="cover_image" value="<?php echo (int) $gallery_image['id']; ?>"
                                <?php echo $property['image'] === $gallery_image['image'] ? 'checked' : ''; ?>>
                            Cover photo
                        </label>
                        <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #b91c1c; margin-top: 4px;">
                            <input type="checkbox" name="remove_images[]" value="<?php echo (int) $gallery_image['id']; ?>">
                            Remove
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="images"><?php echo $editing ? 'Add More Photos (optional)' : 'Photos'; ?></label>
            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple
                   <?php echo $editing ? '' : 'required'; ?> style="padding: 9px 12px; background: #f8fafc;">
            <div style="font-size: 12px; color: #94a3b8; margin-top: 4px;">
                JPG, PNG, or WEBP. Up to <?php echo $max_images; ?> photos per listing, maximum 5MB each.
                <?php echo $editing ? 'New photos are added to the gallery.' : 'The first photo becomes the cover.'; ?>
            </div>
        </div>

        <div style="display: flex; gap: 10px; margin-top: 10px;">
            <button type="submit" class="btn btn-primary" style="padding: 10px 28px;"><?php echo $editing ? 'Save Changes' : 'Publish Listing'; ?></button>
            <a href="<?php echo $is_admin ? 'admin_listings.php' : 'seller_listings.php'; ?>" class="btn" style="padding: 10px 24px; background: #e2e8f0; color: #334155;">Cancel</a>
        </div>
    </form>
</div>

<script>
function toggleListingFormBuyer() {
    var status = document.getElementById('status');
    var group = document.getElementById('buyer-group');
    var buyer = document.getElementById('buyer_id');

    if (!status || !group || !buyer) {
        return;
    }

    var needsBuyer = status.value === 'occupied' || status.value === 'sold';
    group.style.display = needsBuyer ? 'flex' : 'none';
    buyer.disabled = !needsBuyer;
    buyer.required = needsBuyer && buyer.getAttribute('data-has-buyers') === '1';

    if (!needsBuyer) {
        buyer.value = '';
    }
}

var listingStatusSelect = document.getElementById('status');
if (listingStatusSelect) {
    listingStatusSelect.addEventListener('change', toggleListingFormBuyer);
    toggleListingFormBuyer();
}
</script>

<?php include 'includes/footer.php'; ?>

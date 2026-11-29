<?php
$page_title = 'Buyer Home';
$container_class = 'wide-container';
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (($_SESSION['account_type'] ?? '') !== 'buyer') {
    header('Location: home.php');
    exit();
}

include 'includes/header.php';

$username = $_SESSION['username'] ?? 'Buyer';
$member_id = $_SESSION['user_id'] ?? '';

function buyer_price($price, $listing_type)
{
    $formatted = '&#8369;' . number_format((float) $price, 0);
    return $listing_type === 'rent' ? $formatted . ' / month' : $formatted;
}

$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');
$type = trim($_GET['type'] ?? '');
$listing = trim($_GET['listing'] ?? '');

function parse_price_input($raw)
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    $raw = str_replace([',', ' ', "\xC2\xA0"], '', $raw);
    if (!is_numeric($raw)) {
        return null;
    }
    $value = (float) $raw;
    return $value < 0 ? 0.0 : $value;
}

function price_input_value($value)
{
    if ($value === null) {
        return '';
    }
    return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
}

$min_price = parse_price_input($_GET['min_price'] ?? '');
$max_price = parse_price_input($_GET['max_price'] ?? '');

$price_note = '';
if ($min_price !== null && $max_price !== null && $min_price > $max_price) {
    [$min_price, $max_price] = [$max_price, $min_price];
    $price_note = 'The minimum and maximum price were swapped.';
}

$availability = trim($_GET['availability'] ?? 'available');

if ($availability !== 'all') {
    $availability = 'available';
}

$allowed_types = ['house', 'condo', 'apartment', 'villa', 'lot', 'commercial'];
$allowed_listing = ['sale', 'rent'];

$sql = "SELECT * FROM properties WHERE 1=1";
$params = [];

if ($availability === 'available') {
    $sql .= " AND status = 'available'";
}
if ($q !== '') {
    $sql .= " AND (title LIKE ? OR description LIKE ? OR city LIKE ? OR address LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($city !== '') {
    $sql .= " AND city = ?";
    $params[] = $city;
}
if (in_array($type, $allowed_types, true)) {
    $sql .= " AND property_type = ?";
    $params[] = $type;
}
if (in_array($listing, $allowed_listing, true)) {
    $sql .= " AND listing_type = ?";
    $params[] = $listing;
}
if ($min_price !== null) {
    $sql .= " AND price >= ?";
    $params[] = $min_price;
}
if ($max_price !== null) {
    $sql .= " AND price <= ?";
    $params[] = $max_price;
}

$sql .= " ORDER BY created_at DESC, id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cities = $conn->query("SELECT DISTINCT city FROM properties ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);

$stmt = $conn->prepare("SELECT property_id FROM favorites WHERE buyer_id = ?");
$stmt->execute([$member_id]);
$favorites = array_flip(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));

$active_filters = [];
if ($q !== '') {
    $active_filters[] = 'Search: ' . $q;
}
if ($city !== '') {
    $active_filters[] = 'City: ' . $city;
}
if (in_array($type, $allowed_types, true)) {
    $active_filters[] = 'Type: ' . ucfirst($type);
}
if (in_array($listing, $allowed_listing, true)) {
    $active_filters[] = $listing === 'rent' ? 'For Rent' : 'For Sale';
}
if ($min_price !== null || $max_price !== null) {
    $active_filters[] = 'Price: '
        . ($min_price !== null ? '₱' . number_format($min_price) : 'Any')
        . ' – '
        . ($max_price !== null ? '₱' . number_format($max_price) : 'Any');
}
if ($availability === 'all') {
    $active_filters[] = 'All availability';
}
?>

<div class="dashboard-welcome">
    <div class="welcome-info">
        <div class="portal-tag" style="background: rgba(37,99,235,0.25); color: #93c5fd; margin-bottom: 8px;">
            <span class="badge-dot" style="margin-right: 4px;"></span> Buyer Account
        </div>
        <h1>Welcome, <span><?php echo htmlspecialchars($username); ?></span></h1>
        <p>Member ID: #<?php echo htmlspecialchars($member_id); ?> &bull; Search, filter, and save your favourite properties.</p>
    </div>
    <div class="welcome-actions">
        <a href="favorites.php" class="btn btn-secondary" style="font-size: 13.5px; padding: 9px 18px;">
            &#9829; My Favorites
        </a>
        <a href="logout.php" class="btn btn-primary" style="font-size: 13.5px; padding: 9px 18px; background: linear-gradient(135deg, #ef4444, #dc2626);">
            Sign Out
        </a>
    </div>
</div>

<form action="buyer_home.php" method="GET"
      style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px 22px; margin-bottom: 30px; box-shadow: var(--shadow-sm);" autocomplete="off">
    <div class="form-row">
        <div class="form-group" style="flex: 2;">
            <label for="q">Search</label>
            <input type="text" id="q" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Title, address, or city" autocomplete="off">
        </div>
        <div class="form-group">
            <label for="city">City</label>
            <select id="city" name="city">
                <option value="">All cities</option>
                <?php foreach ($cities as $c): ?>
                    <option value="<?php echo htmlspecialchars($c); ?>" <?php echo $city === $c ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($c); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="type">Property Type</label>
            <select id="type" name="type">
                <option value="">All types</option>
                <?php foreach ($allowed_types as $t): ?>
                    <option value="<?php echo $t; ?>" <?php echo $type === $t ? 'selected' : ''; ?>>
                        <?php echo ucfirst($t); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="listing">Listing</label>
            <select id="listing" name="listing">
                <option value="">Sale &amp; Rent</option>
                <option value="sale" <?php echo $listing === 'sale' ? 'selected' : ''; ?>>For Sale</option>
                <option value="rent" <?php echo $listing === 'rent' ? 'selected' : ''; ?>>For Rent</option>
            </select>
        </div>
        <div class="form-group" style="flex: 1.6;">
            <label for="min_price">Price Range (&#8369;)</label>
            <div style="display: flex; align-items: center; gap: 8px;">
                <input type="number" id="min_price" name="min_price" min="0" step="any" inputmode="decimal" value="<?php echo htmlspecialchars(price_input_value($min_price)); ?>" placeholder="Min" style="flex: 1; min-width: 0;" autocomplete="off">
                <span style="color: #94a3b8; font-size: 12.5px; font-weight: 600;">to</span>
                <input type="number" id="max_price" name="max_price" min="0" step="any" inputmode="decimal" value="<?php echo htmlspecialchars(price_input_value($max_price)); ?>" placeholder="Max" style="flex: 1; min-width: 0;" autocomplete="off">
            </div>
        </div>
        <div class="form-group">
            <label for="availability">Availability</label>
            <select id="availability" name="availability">
                <option value="available" <?php echo $availability === 'available' ? 'selected' : ''; ?>>Available only</option>
                <option value="all" <?php echo $availability === 'all' ? 'selected' : ''; ?>>All</option>
            </select>
        </div>
    </div>

    <div style="display: flex; gap: 10px;">
        <button type="submit" class="btn btn-primary" style="padding: 10px 26px;">Apply Filters</button>
        <a href="buyer_home.php" class="btn" style="padding: 10px 26px; background: #e2e8f0; color: #334155;">Reset</a>
    </div>

    <?php if (count($active_filters) > 0 || $price_note !== ''): ?>
        <div style="margin-top: 14px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; font-size: 12.5px; color: #64748b;">
            <?php if (count($active_filters) > 0): ?>
                <span style="font-weight: 700; color: #334155;">Active filters:</span>
                <?php foreach ($active_filters as $filter_label): ?>
                    <span style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; border-radius: 999px; padding: 3px 10px;">
                        <?php echo htmlspecialchars($filter_label); ?>
                    </span>
                <?php endforeach; ?>
                <a href="buyer_home.php" style="color: #64748b; text-decoration: underline;">Clear all</a>
            <?php endif; ?>
            <?php if ($price_note !== ''): ?>
                <span style="color: #b45309;">&#9888; <?php echo htmlspecialchars($price_note); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</form>

<div class="section-headline">
    <span class="badge-pill"><?php echo count($properties); ?> Result<?php echo count($properties) === 1 ? '' : 's'; ?></span>
    <h2>Available Properties</h2>
    <p>Click a property to see the full details, save it, or message the seller.</p>
</div>

<?php if (count($properties) === 0): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 40px; text-align: center; color: #64748b;">
        <p style="font-size: 16px; font-weight: 600; margin-bottom: 6px;">No properties matched your filters.</p>
        <p>Try a different city, price range, or property type.</p>
    </div>
<?php else: ?>
    <div class="property-grid">
        <?php foreach ($properties as $p): ?>
            <div class="property-card">
                <div class="property-img-wrapper">
                    <a href="property.php?id=<?php echo (int) $p['id']; ?>">
                        <img src="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>" alt="<?php echo htmlspecialchars($p['title']); ?>" class="property-img">
                    </a>
                    <button type="button" class="property-image-zoom"
                            data-full-image="<?php echo htmlspecialchars(property_image_url($p['image'])); ?>"
                            data-image-alt="<?php echo htmlspecialchars($p['title']); ?>"
                            aria-label="View full photo of <?php echo htmlspecialchars($p['title']); ?>"
                            title="View full photo">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <line x1="16.5" y1="16.5" x2="21" y2="21"></line>
                            <line x1="8" y1="11" x2="14" y2="11"></line>
                            <line x1="11" y1="8" x2="11" y2="14"></line>
                        </svg>
                    </button>
                    <span class="property-tag-badge"><?php echo htmlspecialchars(ucfirst($p['property_type'])); ?></span>
                    <?php if ($p['status'] === 'sold'): ?>
                        <span class="property-status-badge" style="background: #ef4444;">Sold</span>
                    <?php elseif ($p['status'] === 'occupied'): ?>
                        <span class="property-status-badge" style="background: #d97706;">Occupied</span>
                    <?php elseif ($p['status'] === 'unavailable'): ?>
                        <span class="property-status-badge" style="background: #64748b;">Unavailable</span>
                    <?php else: ?>
                        <span class="property-status-badge"><?php echo $p['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?></span>
                    <?php endif; ?>
                </div>
                <div class="property-body">
                    <div>
                        <div class="property-location">
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <?php echo htmlspecialchars($p['city']); ?>
                        </div>
                        <h3 class="property-title">
                            <a href="property.php?id=<?php echo (int) $p['id']; ?>" style="color: inherit; text-decoration: none;">
                                <?php echo htmlspecialchars($p['title']); ?>
                            </a>
                        </h3>
                        <div class="property-features">
                            <span><strong><?php echo (int) $p['beds']; ?></strong> Beds</span> &bull;
                            <span><strong><?php echo rtrim(rtrim(number_format((float) $p['baths'], 1), '0'), '.'); ?></strong> Baths</span> &bull;
                            <span><strong><?php echo number_format((int) $p['area_sqft']); ?></strong> sq ft</span>
                        </div>
                    </div>
                    <div class="property-footer-row">
                        <div class="property-price"><?php echo buyer_price($p['price'], $p['listing_type']); ?></div>
                        <form action="favorite_toggle.php" method="POST" style="margin: 0;" autocomplete="off">
                            <input type="hidden" name="property_id" value="<?php echo (int) $p['id']; ?>">
                            <input type="hidden" name="back" value="buyer_home.php">
                            <?php if (isset($favorites[(int) $p['id']])): ?>
                                <button type="submit" style="background: none; border: none; cursor: pointer; color: #dc2626; font-weight: 700; font-size: 13px;">&#9829; Saved</button>
                            <?php else: ?>
                                <button type="submit" style="background: none; border: none; cursor: pointer; color: #64748b; font-weight: 600; font-size: 13px;">&#9825; Save</button>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

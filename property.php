<?php
$page_title = 'Property Details';
$container_class = 'wide-container';
$body_class = 'page-property';
include 'config/db.php';
require_once 'includes/helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$is_buyer = (($_SESSION['account_type'] ?? '') === 'buyer');
$is_seller = (($_SESSION['account_type'] ?? '') === 'seller');
$is_admin = (($_SESSION['role'] ?? '') === 'admin');
$member_id = $_SESSION['user_id'];

$property_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$property_id || $property_id < 1) {
    header('Location: buyer_home.php');
    exit();
}

$stmt = $conn->prepare('SELECT * FROM properties WHERE id = ?');
$stmt->execute([$property_id]);
$property = $stmt->fetch(PDO::FETCH_ASSOC);

// Sellers may only open their own listings. Buyers can view every listing and
// administrators can inspect any listing for moderation.
if ($property && $is_seller && !$is_admin && (string) $property['seller_id'] !== (string) $member_id) {
    header('Location: seller_listings.php?error=' . urlencode('You can only view your own listings.'));
    exit();
}

$is_favorite = false;
if ($property && $is_buyer) {
    $stmt = $conn->prepare('SELECT COUNT(*) FROM favorites WHERE buyer_id = ? AND property_id = ?');
    $stmt->execute([$member_id, $property_id]);
    $is_favorite = (int) $stmt->fetchColumn() > 0;
}

$gallery = [];
if ($property) {
    $gallery = property_gallery_rows($conn, $property['id']);

    if (count($gallery) === 0 && $property['image'] !== '') {
        $gallery = [['id' => 0, 'image' => $property['image'], 'sort_order' => 0]];
    }

    // Show the cover photo first, then the rest of the gallery.
    usort($gallery, function ($a, $b) use ($property) {
        $a_cover = $a['image'] === $property['image'] ? 0 : 1;
        $b_cover = $b['image'] === $property['image'] ? 0 : 1;
        if ($a_cover !== $b_cover) {
            return $a_cover <=> $b_cover;
        }

        $order = $a['sort_order'] <=> $b['sort_order'];

        return $order !== 0 ? $order : ($a['id'] <=> $b['id']);
    });

    $property_status = property_status_badge($property['status'] ?? 'available');
}

$gallery_urls = array_map(function ($gallery_image) {
    return property_image_url($gallery_image['image']);
}, $gallery);

if (count($gallery_urls) === 0) {
    $gallery_urls = [property_image_url($property['image'])];
}

$property_type_labels = [
    'house' => 'House',
    'condo' => 'Condo',
    'apartment' => 'Apartment',
    'villa' => 'Villa',
    'lot' => 'Lot',
    'commercial' => 'Commercial',
];

// Administrators view listings with the shared admin top bar. The detail
// content keeps its light public styling so photos and text stay readable.
if ($is_admin) {
    $body_class = 'page-property';
    $container_class = 'admin-main';
}

include 'includes/header.php';
?>

<?php if (!$property): ?>
    <div style="background: #ffffff; border: 1px dashed #cbd5e1; border-radius: 16px; padding: 48px; text-align: center; color: #64748b;">
        <h2 style="color: #1e293b; margin-bottom: 8px;">Property not found</h2>
        <p style="margin-bottom: 18px;">The listing you are looking for may have been removed.</p>
        <a href="<?php echo $is_admin ? 'admin_listings.php' : 'buyer_home.php'; ?>" class="btn btn-primary" style="padding: 10px 24px;"><?php echo $is_admin ? 'Back to Listings' : 'Back to Properties'; ?></a>
    </div>
<?php else: ?>
    <?php if (isset($_GET['sent'])): ?>
        <div class="alert alert-success" role="alert" style="margin-bottom: 18px;">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span>Your message has been sent to the seller.</span>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error" role="alert" style="margin-bottom: 18px;">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span><?php echo htmlspecialchars($_GET['error']); ?></span>
        </div>
    <?php endif; ?>

    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px;">
        <a href="<?php echo $is_admin ? 'admin_listings.php' : 'buyer_home.php'; ?>" style="color: #475569; font-size: 13.5px; font-weight: 600; text-decoration: none;">
            &larr; <?php echo $is_admin ? 'Back to Listings' : 'Back to Properties'; ?>
        </a>
        <?php if ($is_buyer): ?>
            <form action="favorite_toggle.php" method="POST" style="margin: 0;">
                <input type="hidden" name="property_id" value="<?php echo (int) $property['id']; ?>">
                <input type="hidden" name="back" value="property.php?id=<?php echo (int) $property['id']; ?>">
                <button type="submit" class="btn" style="padding: 9px 20px; background: <?php echo $is_favorite ? '#fef2f2' : '#f1f5f9'; ?>; color: <?php echo $is_favorite ? '#dc2626' : '#334155'; ?>; border: 1px solid <?php echo $is_favorite ? '#fecaca' : '#e2e8f0'; ?>;">
                    <?php echo $is_favorite ? '&#9829; Saved to Favorites' : '&#9825; Save to Favorites'; ?>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; box-shadow: var(--shadow-sm); margin-bottom: 26px;">
        <div style="background: #f8fafc;">
            <div style="position: relative; background: #0f172a;">
                <img id="galleryMain" src="<?php echo htmlspecialchars(property_image_url($gallery[0]['image'] ?? $property['image'])); ?>" alt="<?php echo htmlspecialchars($property['title']); ?>"
                     style="width: 100%; max-height: 520px; object-fit: contain; display: block; background: #0f172a; cursor: zoom-in;"
                     title="Click to view full photo">
                <button type="button" id="galleryFullButton"
                        style="position: absolute; top: 14px; right: 14px; z-index: 2; padding: 8px 14px; border: 1px solid rgba(255,255,255,0.28); border-radius: 8px; background: rgba(15,23,42,0.82); color: #ffffff; font-size: 12.5px; font-weight: 700; font-family: var(--font-body); cursor: zoom-in; backdrop-filter: blur(4px);">
                    View full photo
                </button>
            </div>

            <?php if (count($gallery) > 1): ?>
                <div style="display: flex; gap: 8px; padding: 12px 16px; overflow-x: auto; border-top: 1px solid #e2e8f0; background: #ffffff;">
                    <?php foreach ($gallery as $index => $gallery_image): ?>
                        <button type="button" class="gallery-thumb"
                                data-src="<?php echo htmlspecialchars(property_image_url($gallery_image['image'])); ?>"
                                data-index="<?php echo $index; ?>"
                                aria-label="View photo <?php echo $index + 1; ?>"
                                title="Show photo <?php echo $index + 1; ?> in the main viewer"
                                style="padding: 0; border: 2px solid <?php echo $index === 0 ? '#2563eb' : 'transparent'; ?>; border-radius: 8px; background: none; cursor: pointer; flex-shrink: 0; line-height: 0;">
                            <img src="<?php echo htmlspecialchars(property_image_url($gallery_image['image'])); ?>" alt="Photo <?php echo $index + 1; ?>"
                                 style="width: 96px; height: 64px; object-fit: cover; border-radius: 6px; display: block;">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <script>
            (function () {
                var main = document.getElementById('galleryMain');
                var fullButton = document.getElementById('galleryFullButton');
                var thumbs = document.querySelectorAll('.gallery-thumb');
                var galleryImages = <?php echo json_encode(array_values($gallery_urls), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                var galleryAlt = <?php echo json_encode($property['title'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                var currentIndex = 0;

                function openCurrentPhoto() {
                    if (galleryImages.length === 0) {
                        return;
                    }

                    if (typeof window.openImageLightbox === 'function') {
                        window.openImageLightbox(galleryImages, currentIndex, galleryAlt);
                    } else {
                        window.open(main.src, '_blank', 'noopener');
                    }
                }

                if (main) {
                    main.addEventListener('click', openCurrentPhoto);
                }

                if (fullButton) {
                    fullButton.addEventListener('click', openCurrentPhoto);
                }

                thumbs.forEach(function (thumb) {
                    thumb.addEventListener('click', function () {
                        var index = parseInt(thumb.getAttribute('data-index'), 10);
                        var source = thumb.getAttribute('data-src');

                        currentIndex = isNaN(index) ? 0 : index;
                        main.src = source;

                        thumbs.forEach(function (item) {
                            item.style.borderColor = 'transparent';
                        });
                        thumb.style.borderColor = '#2563eb';
                    });
                });
            })();
        </script>

        <div style="padding: 28px 32px;">
            <div style="display: flex; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 280px;">
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                        <span class="badge-pill" style="margin: 0;"><?php echo $property['listing_type'] === 'rent' ? 'For Rent' : 'For Sale'; ?></span>
                        <span class="badge-pill" style="margin: 0; background: #eff6ff; color: #1d4ed8;"><?php echo htmlspecialchars($property_type_labels[$property['property_type']] ?? ucfirst($property['property_type'])); ?></span>
                        <span class="badge-pill" style="margin: 0; background: <?php echo $property_status['background']; ?>; color: <?php echo $property_status['color']; ?>;">
                            <?php echo $property_status['label']; ?>
                        </span>
                    </div>

                    <h1 style="font-family: var(--font-heading); font-size: 30px; color: #0b1527; margin: 0 0 8px;"><?php echo htmlspecialchars($property['title']); ?></h1>
                    <?php
                    $full_location = $property['address'];
                    if (stripos($full_location, $property['city']) === false) {
                        $full_location .= ', ' . $property['city'];
                    }
                    ?>
                    <p style="color: #64748b; font-size: 14px; margin: 0;">
                        &#128205; <?php echo htmlspecialchars($full_location); ?>
                    </p>
                </div>

                <div style="text-align: right; min-width: 200px;">
                    <div style="font-family: var(--font-heading); font-size: 30px; font-weight: 800; color: #1e40af;">
                        &#8369;<?php echo number_format((float) $property['price'], 0); ?>
                        <?php if ($property['listing_type'] === 'rent'): ?>
                            <span style="font-size: 14px; color: #64748b; font-weight: 600;">/ month</span>
                        <?php endif; ?>
                    </div>
                    <div style="color: #64748b; font-size: 12.5px; margin-top: 4px;">
                        Listing #<?php echo (int) $property['id']; ?> &bull; <?php echo count($gallery); ?> photo<?php echo count($gallery) === 1 ? '' : 's'; ?>
                    </div>
                </div>
            </div>

            <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 22px 0;">

            <h2 style="font-family: var(--font-heading); font-size: 17px; color: #0b1527; margin: 0 0 10px;">About this property</h2>
            <p style="color: #475569; font-size: 14px; line-height: 1.7; margin: 0 0 22px;"><?php echo nl2br(htmlspecialchars($property['description'])); ?></p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 12px;">
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; text-align: center;">
                    <div style="font-weight: 800; font-size: 19px; color: #0b1527;"><?php echo (int) $property['beds']; ?></div>
                    <div style="font-size: 12px; color: #64748b;">Bedrooms</div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; text-align: center;">
                    <div style="font-weight: 800; font-size: 19px; color: #0b1527;"><?php echo rtrim(rtrim(number_format((float) $property['baths'], 1), '0'), '.'); ?></div>
                    <div style="font-size: 12px; color: #64748b;">Bathrooms</div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; text-align: center;">
                    <div style="font-weight: 800; font-size: 19px; color: #0b1527;"><?php echo number_format((int) $property['area_sqft']); ?></div>
                    <div style="font-size: 12px; color: #64748b;">Square Feet</div>
                </div>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; text-align: center;">
                    <div style="font-weight: 800; font-size: 19px; color: #0b1527;"><?php echo htmlspecialchars($property_type_labels[$property['property_type']] ?? ucfirst($property['property_type'])); ?></div>
                    <div style="font-size: 12px; color: #64748b;">Property Type</div>
                </div>
            </div>
        </div>
    </div>

    <div class="property-detail-layout">
        <!-- Seller card -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--shadow-sm); align-self: start;">
            <div class="portal-tag" style="margin-bottom: 14px;">Listed by</div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 14px;">
                <div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #1e40af, #2563eb); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px;">
                    <?php echo htmlspecialchars(strtoupper(substr($property['seller_name'], 0, 1))); ?>
                </div>
                <div>
                    <div style="font-weight: 700; color: #0b1527;"><?php echo htmlspecialchars($property['seller_name']); ?></div>
                    <div style="font-size: 12.5px; color: #64748b;">Seller ID: <?php echo htmlspecialchars($property['seller_id']); ?></div>
                </div>
            </div>
            <p style="font-size: 13px; color: #64748b; line-height: 1.6; margin: 0;">
                Send a message to ask about viewing schedules, payment terms, or any other details about this property.
            </p>
        </div>

        <!-- Message form -->
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: var(--shadow-sm);">
            <h2 style="font-family: var(--font-heading); font-size: 18px; color: #0b1527; margin: 0 0 4px;">Message the Seller</h2>
            <?php if ($is_buyer): ?>
                <p style="font-size: 13px; color: #64748b; margin: 0 0 16px;">Your message will be sent to <?php echo htmlspecialchars($property['seller_name']); ?>.</p>
                <form action="send_message.php" method="POST">
                    <input type="hidden" name="property_id" value="<?php echo (int) $property['id']; ?>">
                    <div class="form-group">
                        <label for="message">Your Message</label>
                        <textarea id="message" name="message" rows="5" maxlength="1000" required
                                  placeholder="Hi, I'm interested in this property. When can I schedule a viewing?"
                                  style="width: 100%; padding: 11px 13px; border: 1.5px solid var(--border-color); border-radius: var(--radius-sm); font-size: 14px; font-family: var(--font-body); background: #f8fafc; resize: vertical; box-sizing: border-box;"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding: 10px 26px;">Send Message</button>
                </form>
            <?php else: ?>
                <p style="font-size: 13.5px; color: #64748b; margin: 0;">
                    Messaging is available to buyer accounts. This listing belongs to <?php echo htmlspecialchars($property['seller_name']); ?>.
                </p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

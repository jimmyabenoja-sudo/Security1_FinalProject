USE realstate_db;

-- Listing activity / transaction record migration.
-- Run once on an existing installation. Fresh installations get the table
-- from setup.php, reset_db.php, or sql/database.sql.

CREATE TABLE IF NOT EXISTS listing_activity (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    seller_id VARCHAR(20) NOT NULL,
    property_id INT NOT NULL,
    buyer_id VARCHAR(20) DEFAULT NULL,
    event_type ENUM('listed','updated','inquiry','status_changed','transaction') NOT NULL,
    reference_id BIGINT UNSIGNED DEFAULT NULL,
    old_status VARCHAR(20) DEFAULT NULL,
    new_status VARCHAR(20) DEFAULT NULL,
    details VARCHAR(500) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_listing_activity_ref (event_type, reference_id),
    INDEX idx_listing_activity_seller (seller_id),
    INDEX idx_listing_activity_property (property_id),
    INDEX idx_listing_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Backfill the original "listing published" date.
INSERT IGNORE INTO listing_activity
    (seller_id, property_id, event_type, reference_id, details, created_at)
SELECT p.seller_id, p.id, 'listed', p.id, 'Listing published.', p.created_at
FROM properties p;

-- Backfill the first inquiry from each buyer for each listing.
INSERT IGNORE INTO listing_activity
    (seller_id, property_id, buyer_id, event_type, reference_id, details, created_at)
SELECT p.seller_id, m.property_id, m.sender_id, 'inquiry', m.id,
       CONCAT('Inquiry received: ', LEFT(m.message, 180)),
       m.created_at
FROM messages m
JOIN properties p ON p.id = m.property_id
WHERE m.sender_id <> p.seller_id
  AND m.id = (
      SELECT MIN(m2.id)
      FROM messages m2
      WHERE m2.property_id = m.property_id
        AND m2.sender_id = m.sender_id
  );

-- Backfill completed transactions.
INSERT IGNORE INTO listing_activity
    (seller_id, property_id, buyer_id, event_type, reference_id, new_status, details, created_at)
SELECT t.seller_id, t.property_id, t.buyer_id, 'transaction', t.id,
       IF(t.transaction_type = 'rent', 'rented', 'sold'),
       CONCAT('Transaction recorded: ',
              IF(t.transaction_type = 'rent', 'Rental', 'Sale'),
              ' - ', COALESCE(t.buyer_name, 'Buyer'),
              ' - PHP ', FORMAT(t.amount, 0), '.'),
       t.created_at
FROM transactions t
WHERE t.status = 'completed';

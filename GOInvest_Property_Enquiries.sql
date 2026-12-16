-- GOInvest Rent Ease Finder: property enquiries table
-- Select the realestatephp database in phpMyAdmin before running this script.
CREATE TABLE IF NOT EXISTS `property_enquiries` (
  `enquiry_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `property_id` INT NOT NULL,
  `message` TEXT NOT NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`enquiry_id`),
  KEY `idx_enquiry_user` (`user_id`),
  KEY `idx_enquiry_property` (`property_id`),
  KEY `idx_enquiry_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

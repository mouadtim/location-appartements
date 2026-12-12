CREATE TABLE `reservation_payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `reservation_id` INT UNSIGNED NOT NULL,
  `stripe_payment_intent_id` VARCHAR(255) NOT NULL,
  `amount_minor` BIGINT UNSIGNED NOT NULL,
  `currency` CHAR(3) NOT NULL,
  `status` ENUM('pending', 'succeeded', 'refunded') NOT NULL DEFAULT 'pending',
  `client_email_claimed_at` TIMESTAMP NULL DEFAULT NULL,
  `owner_email_claimed_at` TIMESTAMP NULL DEFAULT NULL,
  `client_email_sent_at` TIMESTAMP NULL DEFAULT NULL,
  `owner_email_sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_reservation_payment_reservation` (`reservation_id`),
  UNIQUE KEY `uq_reservation_payment_intent` (`stripe_payment_intent_id`),
  CONSTRAINT `fk_reservation_payment_reservation`
    FOREIGN KEY (`reservation_id`) REFERENCES `reservations`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

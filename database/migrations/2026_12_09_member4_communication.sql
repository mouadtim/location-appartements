-- Run once on installations created before the Member 4 communication module.
-- Do not run this migration after importing the updated schema.sql.

ALTER TABLE `notifications`
  ADD COLUMN `email_open_token_hash` CHAR(64) DEFAULT NULL AFTER `is_read`,
  ADD COLUMN `email_sent_at` TIMESTAMP NULL DEFAULT NULL AFTER `email_open_token_hash`,
  ADD UNIQUE KEY `uq_notifications_email_open_token` (`email_open_token_hash`),
  ADD KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`);

ALTER TABLE `messages`
  ADD KEY `idx_messages_conversation_read` (`conversation_id`, `is_read`, `sender_id`, `id`);

ALTER TABLE `reservations`
  ADD KEY `idx_reservations_availability` (`apartment_id`, `status`, `start_date`, `end_date`);

CREATE TABLE `owner_client_email_notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `email_claimed_at` TIMESTAMP NULL DEFAULT NULL,
  `email_sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_owner_client_email_notice` (`owner_id`, `client_id`),
  CONSTRAINT `fk_owner_client_notice_owner`
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_owner_client_notice_client`
    FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB;

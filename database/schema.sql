
-- ============================================================================
-- Projet 6 : Application Web de gestion de location d'appartements
-- Base de données : location_appartements
--
-- IMPORTANT :
-- Script d'installation initiale à exécuter une seule fois sur une base vierge.
-- Ne pas réimporter après avoir commencé à enregistrer des données.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `location_appartements`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `location_appartements`;

-- ----------------------------------------------------------------------------
-- 1. Table users
-- Administrateur, propriétaire et client
-- ----------------------------------------------------------------------------

CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `role` ENUM('admin', 'owner', 'client') NOT NULL DEFAULT 'client',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 2. Table apartments
-- Annonces des propriétaires
--
-- status :
--   pending  : en attente de validation
--   approved : approuvée par l'administrateur
--   rejected : rejetée par l'administrateur
--
-- is_active :
--   1 : annonce activée par le propriétaire
--   0 : annonce désactivée par le propriétaire
--
-- Une annonce publique doit être approved ET active.
-- ----------------------------------------------------------------------------

CREATE TABLE `apartments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` TEXT NOT NULL,
  `address` VARCHAR(255) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `price_per_night` DECIMAL(10, 2) NOT NULL,
  `rooms` INT UNSIGNED NOT NULL DEFAULT 1,
  `max_capacity` INT UNSIGNED NOT NULL DEFAULT 2,
  `status` ENUM('pending', 'approved', 'rejected')
    NOT NULL DEFAULT 'pending',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  CONSTRAINT `fk_apartments_owner`
    FOREIGN KEY (`owner_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 3. Table apartment_photos
-- Plusieurs photos peuvent être associées à un appartement.
-- La désactivation d'un appartement ne supprime aucune photo.
-- ----------------------------------------------------------------------------

CREATE TABLE `apartment_photos` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `apartment_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `is_cover` TINYINT(1) NOT NULL DEFAULT 0,
  `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  CONSTRAINT `fk_photos_apartment`
    FOREIGN KEY (`apartment_id`)
    REFERENCES `apartments`(`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 4. Table reservations
-- Conservation de l'historique des réservations.
-- ----------------------------------------------------------------------------

CREATE TABLE `reservations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `apartment_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `guests_count` INT UNSIGNED NOT NULL,
  `total_price` DECIMAL(10, 2) NOT NULL,
  `status` ENUM('pending', 'confirmed', 'rejected', 'cancelled')
    NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  KEY `idx_reservations_availability`
    (`apartment_id`, `status`, `start_date`, `end_date`),

  CONSTRAINT `fk_reservations_apartment`
    FOREIGN KEY (`apartment_id`)
    REFERENCES `apartments`(`id`)
    ON DELETE RESTRICT,

  CONSTRAINT `fk_reservations_client`
    FOREIGN KEY (`client_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 5. Table reservation_payments
-- Paiement Stripe rattaché à une réservation confirmée par le propriétaire.
-- ----------------------------------------------------------------------------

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
    FOREIGN KEY (`reservation_id`)
    REFERENCES `reservations`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 6. Table conversations
-- Échanges entre un client et un propriétaire au sujet d'un appartement.
-- ----------------------------------------------------------------------------

CREATE TABLE `conversations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `apartment_id` INT UNSIGNED NOT NULL,
  `owner_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY `uq_conversation_parties`
    (`apartment_id`, `owner_id`, `client_id`),

  CONSTRAINT `fk_conv_apartment`
    FOREIGN KEY (`apartment_id`)
    REFERENCES `apartments`(`id`)
    ON DELETE RESTRICT,

  CONSTRAINT `fk_conv_owner`
    FOREIGN KEY (`owner_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT,

  CONSTRAINT `fk_conv_client`
    FOREIGN KEY (`client_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 7. Table messages
-- Conservation des messages et de leur historique.
-- ----------------------------------------------------------------------------

CREATE TABLE `messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  KEY `idx_messages_conversation_read`
    (`conversation_id`, `is_read`, `sender_id`, `id`),

  CONSTRAINT `fk_msg_conversation`
    FOREIGN KEY (`conversation_id`)
    REFERENCES `conversations`(`id`)
    ON DELETE RESTRICT,

  CONSTRAINT `fk_msg_sender`
    FOREIGN KEY (`sender_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 8. Table notifications
-- Les notifications sont associées à un utilisateur.
-- ----------------------------------------------------------------------------

CREATE TABLE `notifications` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `content` VARCHAR(255) NOT NULL,
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `email_open_token_hash` CHAR(64) DEFAULT NULL,
  `email_sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY `uq_notifications_email_open_token`
    (`email_open_token_hash`),
  KEY `idx_notifications_user_read`
    (`user_id`, `is_read`, `created_at`),

  CONSTRAINT `fk_notif_user`
    FOREIGN KEY (`user_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ----------------------------------------------------------------------------
-- 9. Notifications email envoyees au premier contact client/proprietaire.
-- Une ligne unique par paire evite les emails repetes pour chaque message.
-- ----------------------------------------------------------------------------

CREATE TABLE `owner_client_email_notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `owner_id` INT UNSIGNED NOT NULL,
  `client_id` INT UNSIGNED NOT NULL,
  `email_claimed_at` TIMESTAMP NULL DEFAULT NULL,
  `email_sent_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY `uq_owner_client_email_notice` (`owner_id`, `client_id`),

  CONSTRAINT `fk_owner_client_notice_owner`
    FOREIGN KEY (`owner_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT,

  CONSTRAINT `fk_owner_client_notice_client`
    FOREIGN KEY (`client_id`)
    REFERENCES `users`(`id`)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- DONNÉES DE DÉMONSTRATION
-- Mot de passe des trois comptes : password
-- À insérer uniquement lors de l'installation initiale.
-- ============================================================================

INSERT INTO `users`
  (`full_name`, `email`, `password`, `phone`, `role`)
VALUES
  (
    'Admin Plateforme',
    'admin@location.ma',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0600000001',
    'admin'
  ),
  (
    'Karim Propriétaire',
    'owner@location.ma',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0600000002',
    'owner'
  ),
  (
    'Salma Client',
    'client@location.ma',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    '0600000003',
    'client'
  );
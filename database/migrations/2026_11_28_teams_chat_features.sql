-- ==============================================================================
-- Devioz 24 — Migración: Funcionalidades Avanzadas de Chat estilo Microsoft Teams
-- Soporta: Canales públicos/privados, Respuestas (Reply), Edición, Reacciones,
-- Mensajes fijados (Pin), Mensajes programados y Aprobaciones (Approvals).
-- ==============================================================================

CREATE TABLE IF NOT EXISTS `chat_channels` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL DEFAULT NULL,
    `visibility` ENUM('public', 'private') NOT NULL DEFAULT 'public',
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_chat_channels_visibility` (`visibility`),
    CONSTRAINT `fk_chat_channels_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_channel_members` (
    `channel_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `role` ENUM('owner', 'member') NOT NULL DEFAULT 'member',
    `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`channel_id`, `user_id`),
    CONSTRAINT `fk_ccm_channel` FOREIGN KEY (`channel_id`) REFERENCES `chat_channels` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ccm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_message_reactions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `message_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `emoji` VARCHAR(16) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_msg_user_emoji` (`message_id`, `user_id`, `emoji`),
    INDEX `idx_cmr_message` (`message_id`),
    CONSTRAINT `fk_cmr_message` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cmr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `messages`
    ADD COLUMN `channel_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `project_id`,
    ADD COLUMN `reply_to_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `channel_id`,
    ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `read_at`,
    ADD COLUMN `edited_at` TIMESTAMP NULL DEFAULT NULL AFTER `is_pinned`,
    ADD COLUMN `scheduled_at` TIMESTAMP NULL DEFAULT NULL AFTER `edited_at`,
    ADD COLUMN `approval_status` ENUM('none', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'none' AFTER `scheduled_at`,
    ADD COLUMN `approval_title` VARCHAR(255) NULL DEFAULT NULL AFTER `approval_status`,
    ADD COLUMN `approval_decided_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `approval_title`,
    ADD COLUMN `approval_decided_at` TIMESTAMP NULL DEFAULT NULL AFTER `approval_decided_by`,
    ADD INDEX `idx_messages_channel` (`channel_id`, `created_at`),
    ADD INDEX `idx_messages_pinned` (`is_pinned`),
    ADD INDEX `idx_messages_scheduled` (`scheduled_at`);

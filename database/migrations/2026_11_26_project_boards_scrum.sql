CREATE TABLE IF NOT EXISTS `project_members` (
    `project_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `project_role` ENUM('lead', 'admin', 'member', 'observer') NOT NULL DEFAULT 'member',
    `joined_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`project_id`, `user_id`),
    CONSTRAINT `fk_project_members_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_project_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `boards` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_boards_project` (`project_id`),
    CONSTRAINT `fk_boards_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_boards_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `board_columns` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `board_id` BIGINT UNSIGNED NOT NULL,
    `column_key` VARCHAR(40) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `position` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `category` ENUM('backlog', 'active', 'done') NOT NULL DEFAULT 'active',
    `wip_limit` SMALLINT UNSIGNED NULL,
    UNIQUE KEY `uq_board_column_key` (`board_id`, `column_key`),
    UNIQUE KEY `uq_board_column_position` (`board_id`, `position`),
    CONSTRAINT `fk_board_columns_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sprints` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `board_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `goal` TEXT NULL,
    `status` ENUM('planned', 'active', 'completed') NOT NULL DEFAULT 'planned',
    `starts_at` DATE NULL,
    `ends_at` DATE NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_sprints_board_status` (`board_id`, `status`),
    CONSTRAINT `fk_sprints_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sprints_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `issues` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `project_id` BIGINT UNSIGNED NOT NULL,
    `board_id` BIGINT UNSIGNED NOT NULL,
    `column_id` BIGINT UNSIGNED NOT NULL,
    `sprint_id` BIGINT UNSIGNED NULL,
    `parent_issue_id` BIGINT UNSIGNED NULL,
    `issue_type` ENUM('epic', 'story', 'task', 'bug') NOT NULL DEFAULT 'task',
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `priority` ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
    `assignee_id` BIGINT UNSIGNED NULL,
    `reporter_id` BIGINT UNSIGNED NULL,
    `story_points` DECIMAL(5,1) NULL,
    `due_date` DATE NULL,
    `position` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_issues_board_column` (`board_id`, `column_id`, `position`),
    INDEX `idx_issues_project_assignee` (`project_id`, `assignee_id`),
    INDEX `idx_issues_sprint` (`sprint_id`),
    CONSTRAINT `fk_issues_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_issues_board` FOREIGN KEY (`board_id`) REFERENCES `boards` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_issues_column` FOREIGN KEY (`column_id`) REFERENCES `board_columns` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_issues_sprint` FOREIGN KEY (`sprint_id`) REFERENCES `sprints` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issues_parent` FOREIGN KEY (`parent_issue_id`) REFERENCES `issues` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issues_assignee` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issues_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `issue_status_history` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `issue_id` BIGINT UNSIGNED NOT NULL,
    `from_column_id` BIGINT UNSIGNED NULL,
    `to_column_id` BIGINT UNSIGNED NOT NULL,
    `changed_by` BIGINT UNSIGNED NULL,
    `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_issue_history_issue_date` (`issue_id`, `changed_at`),
    CONSTRAINT `fk_issue_history_issue` FOREIGN KEY (`issue_id`) REFERENCES `issues` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_issue_history_from` FOREIGN KEY (`from_column_id`) REFERENCES `board_columns` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_issue_history_to` FOREIGN KEY (`to_column_id`) REFERENCES `board_columns` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_issue_history_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `issue_comments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `issue_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `body` TEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_issue_comments_issue_date` (`issue_id`, `created_at`),
    CONSTRAINT `fk_issue_comments_issue` FOREIGN KEY (`issue_id`) REFERENCES `issues` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_issue_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `boards` (`project_id`, `name`)
SELECT p.`id`, CONCAT(p.`code`, ' - Tablero')
FROM `projects` p
WHERE p.`deleted_at` IS NULL
  AND NOT EXISTS (SELECT 1 FROM `boards` b WHERE b.`project_id` = p.`id`);

INSERT IGNORE INTO `board_columns` (`board_id`, `column_key`, `name`, `position`, `category`)
SELECT b.`id`, defaults_table.`column_key`, defaults_table.`name`, defaults_table.`position`, defaults_table.`category`
FROM `boards` b
CROSS JOIN (
    SELECT 'backlog' AS `column_key`, 'Pendiente' AS `name`, 1 AS `position`, 'backlog' AS `category`
    UNION ALL SELECT 'in_progress', 'En progreso', 2, 'active'
    UNION ALL SELECT 'review', 'En revisión', 3, 'active'
    UNION ALL SELECT 'done', 'Finalizado', 4, 'done'
) defaults_table;

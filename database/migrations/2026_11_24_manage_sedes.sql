-- Ejecutar una sola vez en una base de datos existente.
-- Las asignaciones antiguas de Lima Norte se trasladan a Cercado, según decisión
-- del administrador. Villa pasa a llamarse Villa María.
CREATE TABLE IF NOT EXISTS `sedes` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `sedes_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `sedes` (`name`, `active`) VALUES
    ('Cercado', 1),
    ('Villa María', 1);

ALTER TABLE `users` MODIFY `sede` VARCHAR(100) NULL DEFAULT NULL;
ALTER TABLE `projects` MODIFY `sede` VARCHAR(100) NULL DEFAULT NULL;

UPDATE `users` SET `sede` = 'Cercado' WHERE `sede` = 'Lima Norte';
UPDATE `projects` SET `sede` = 'Cercado' WHERE `sede` = 'Lima Norte';
UPDATE `users` SET `sede` = 'Villa María' WHERE `sede` = 'Villa';
UPDATE `projects` SET `sede` = 'Villa María' WHERE `sede` = 'Villa';

-- ==============================================================================
-- DEVIOZ 24 — REINICIO LIMPIO A 9 USUARIOS (3 ADMIN, 5 LÍDERES TÉCNICOS, 1 DEV)
-- Elimina todos los demás usuarios y datos de prueba, dejando el sistema listo.
-- ==============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Limpieza de tablas operativas y usuarios previos (ignora tablas opcionales si no existen)
DELETE FROM `messages`;
DELETE FROM `lounge_reactions`;
DELETE FROM `lounge_comments`;
DELETE FROM `lounge_posts`;
DELETE FROM `evaluations`;
DELETE FROM `comments`;
DELETE FROM `deliveries`;
DELETE FROM `milestones`;
DELETE FROM `project_files`;
DELETE FROM `check_ins`;
DELETE FROM `audit_logs`;
DELETE FROM `projects`;
DELETE FROM `users`;

-- Sedes base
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

-- 9 usuarios exactos: 3 Admin, 5 Líderes Técnicos, 1 Developer (Jhon Julca)
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `active`, `sede`, `headline`, `bio`, `created_at`, `updated_at`) VALUES
(1, 'Admin Principal Devioz', 'admin1@devioz.io', NOW(), '$2y$10$avXBfM2stcLbzMKwwLnmpOxkEwakyX4YleJ6hBzmFmuHC4RNyKdFS', 'admin', 1, 'Cercado', 'Administrador Principal & Supervisión QA', 'Administración general de Devioz 24, proyectos, usuarios y auditorías QA.', NOW(), NOW()),
(2, 'Admin Operaciones Devioz', 'admin2@devioz.io', NOW(), '$2y$10$Abxpr78VBp31CpFCD413TOCN29HBgufmEXMgyah7lttroWSwNa/FO', 'admin', 1, 'Cercado', 'Administrador de Operaciones & Calidad', 'Gestión operativa, revisión de entregables y control de sedes.', NOW(), NOW()),
(3, 'Admin Plataforma Devioz', 'admin3@devioz.io', NOW(), '$2y$10$9agF16CqOD38k5ge5X2ks.mkg0806KcUayBTCOOFJslW/PTRMItHa', 'admin', 1, 'Villa María', 'Administrador de Plataforma & Seguridad', 'Administración de plataforma, soporte técnico y auditoría.', NOW(), NOW()),
(4, 'Líder Técnico 1', 'lider1@devioz.io', NOW(), '$2y$10$60i3hFufjOiANcwl/vDx6.yUWSMUXf/bNamvim99UuD5v7W4qpHOm', 'lider', 1, 'Cercado', 'Líder Técnico / PM — Equipo 1', 'Supervisión técnica, revisión de avances y coordinación de equipo.', NOW(), NOW()),
(5, 'Líder Técnico 2', 'lider2@devioz.io', NOW(), '$2y$10$ePsxO6xO0sHJZiuZkT9gDON4OSbVZ9EXLAk07RbCLkuQQ1P88t.t6', 'lider', 1, 'Cercado', 'Líder Técnico / PM — Equipo 2', 'Supervisión técnica, revisión de avances y coordinación de equipo.', NOW(), NOW()),
(6, 'Líder Técnico 3', 'lider3@devioz.io', NOW(), '$2y$10$rBFnUBC.GCgIVKnaVB5LHu3tB3HfoeNKs0SRI/GD4tl8VQSoWXwYW', 'lider', 1, 'Cercado', 'Líder Técnico / PM — Equipo 3', 'Supervisión técnica, revisión de avances y coordinación de equipo.', NOW(), NOW()),
(7, 'Líder Técnico 4', 'lider4@devioz.io', NOW(), '$2y$10$boNjEzB4GggBZ8Vjy/Gc6.pUSzzXQHuM.H2Y6cgRCjDxIbx/z2xdO', 'lider', 1, 'Villa María', 'Líder Técnico / PM — Equipo 4', 'Supervisión técnica, revisión de avances y coordinación de equipo.', NOW(), NOW()),
(8, 'Líder Técnico 5', 'lider5@devioz.io', NOW(), '$2y$10$bgbbpL6qrySqfJXwDDtIl.JTm04Pj5gVuGcSg77.6qR/n3yC0JxUa', 'lider', 1, 'Villa María', 'Líder Técnico / PM — Equipo 5', 'Supervisión técnica, revisión de avances y coordinación de equipo.', NOW(), NOW()),
(9, 'Jhon Julca', 'jhon.julca@devioz.io', NOW(), '$2y$10$6oroTfTOLNtoWLsR.YaF0eP4knGZpw18cbyVTeS9LkrPvZPWHjhJy', 'developer', 1, 'Cercado', 'Ingeniero de Software & Data Engineer', 'Desarrollador activo asignable a proyectos SDLC de Devioz 24.', NOW(), NOW());

ALTER TABLE `users` AUTO_INCREMENT = 10;

SET FOREIGN_KEY_CHECKS = 1;
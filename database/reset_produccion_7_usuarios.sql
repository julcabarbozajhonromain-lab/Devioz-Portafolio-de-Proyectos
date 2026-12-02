-- ==============================================================================
-- DEVIOZ 24 — REINICIO LIMPIO A PRODUCCIÓN (7 USUARIOS INICIALES)
-- Deja el sistema en blanco (sin proyectos, chats, entregas ni publicaciones de prueba)
-- e inserta únicamente: 1 Super Admin, 5 Líderes Técnicos y 1 Developer (Jhon Julca).
-- ==============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Limpieza completa de tablas operativas y de prueba
TRUNCATE TABLE `chat_message_reactions`;
TRUNCATE TABLE `chat_channel_members`;
TRUNCATE TABLE `chat_channels`;
TRUNCATE TABLE `messages`;
TRUNCATE TABLE `lounge_reactions`;
TRUNCATE TABLE `lounge_comments`;
TRUNCATE TABLE `lounge_posts`;
TRUNCATE TABLE `quality_audits`;
TRUNCATE TABLE `evaluations`;
TRUNCATE TABLE `comments`;
TRUNCATE TABLE `deliveries`;
TRUNCATE TABLE `milestones`;
TRUNCATE TABLE `project_files`;
TRUNCATE TABLE `check_ins`;
TRUNCATE TABLE `audit_logs`;
TRUNCATE TABLE `projects`;
TRUNCATE TABLE `users`;

-- 2. Sedes base disponibles
INSERT IGNORE INTO `sedes` (`name`, `active`) VALUES
('Cercado', 1),
('Villa María', 1);

-- 3. Inserción de los 7 usuarios iniciales con contraseñas cifradas (bcrypt)
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `active`, `sede`, `headline`, `bio`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin Devioz', 'superadmin@devioz.io', NOW(), '$2y$10$TmBlrOqQK.D9rHXckp337.QZ44ZcJm4Hq/erVwD8T2Mn0nJmwgaOK', 'admin', 1, 'Cercado', 'Super Administrador & Director de Plataforma', 'Control total de usuarios, proyectos, sedes, auditorías QA y configuración global de Devioz 24.', NOW(), NOW()),
(2, 'Líder Técnico 1', 'lider1@devioz.io', NOW(), '$2y$10$eIYn9s.k.hvRjCmCUAnTxuJ6uz05fXcK8KKFW7DtMeb9wBQpm91Wa', 'lider', 1, 'Cercado', 'Líder Técnico / PM — Equipo 1', 'Supervisión técnica, revisión de entregas y coordinación de equipo.', NOW(), NOW()),
(3, 'Líder Técnico 2', 'lider2@devioz.io', NOW(), '$2y$10$vsSLdDz4FBgAiTaUcal31.zNlpAGP/d9GzWEVUrnxZEDDf5/B6Hky', 'lider', 1, 'Cercado', 'Líder Técnico / PM — Equipo 2', 'Supervisión técnica, revisión de entregas y coordinación de equipo.', NOW(), NOW()),
(4, 'Líder Técnico 3', 'lider3@devioz.io', NOW(), '$2y$10$QufsZ4kx5nxXMLTi79DjHu9SZ9EXySKVb6O.VWYIGExcYPsuIgvD2', 'lider', 1, 'Cercado', 'Líder Técnico / PM — Equipo 3', 'Supervisión técnica, revisión de entregas y coordinación de equipo.', NOW(), NOW()),
(5, 'Líder Técnico 4', 'lider4@devioz.io', NOW(), '$2y$10$EG1DYKVtTTDxgOsVLhzk9ecxGiDkLkr.K4LcrPzgRluugJuv7lXai', 'lider', 1, 'Villa María', 'Líder Técnico / PM — Equipo 4', 'Supervisión técnica, revisión de entregas y coordinación de equipo.', NOW(), NOW()),
(6, 'Líder Técnico 5', 'lider5@devioz.io', NOW(), '$2y$10$ibCpxNkVqljFRYJ5NzA2kOM89ms8Q9gbo4GVy8wRGKL0UAOKc5lEq', 'lider', 1, 'Villa María', 'Líder Técnico / PM — Equipo 5', 'Supervisión técnica, revisión de entregas y coordinación de equipo.', NOW(), NOW()),
(7, 'Jhon Julca', 'jhon.julca@devioz.io', NOW(), '$2y$10$AR2i9QW/B9sjPvVdjs3n/e6OiK.m5W/2C3g3pb1uVxZEDTKUgaXm2', 'developer', 1, 'Cercado', 'Ingeniero de Software & Data Engineer', 'Desarrollador activo asignable a proyectos SDLC de Devioz 24.', NOW(), NOW());

ALTER TABLE `users` AUTO_INCREMENT = 8;

SET FOREIGN_KEY_CHECKS = 1;
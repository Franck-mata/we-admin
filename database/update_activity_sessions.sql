-- Script SQL de mise à jour (à exécuter dans phpMyAdmin)
-- Ce script ignore la colonne 'type' qui est déjà présente dans votre table 'courses'.

-- 1. Ajout du créateur de l'activité sur la table 'courses'
ALTER TABLE `courses` 
  ADD COLUMN `created_by_user_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `teacher_id`;

ALTER TABLE `courses` 
  ADD CONSTRAINT `courses_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- 2. Ajout des colonnes pour les activités et coordonnées GPS sur 'class_sessions'
ALTER TABLE `class_sessions`
  ADD COLUMN `session_type` VARCHAR(30) NOT NULL DEFAULT 'main' AFTER `course_id`,
  ADD COLUMN `lat` DECIMAL(10, 8) NULL DEFAULT NULL AFTER `qr_secret`,
  ADD COLUMN `lng` DECIMAL(11, 8) NULL DEFAULT NULL AFTER `lat`,
  ADD COLUMN `radius_m` DECIMAL(8, 2) NULL DEFAULT NULL AFTER `lng`;

-- 3. Mise à jour de la tolérance GPS pour les bâtiments fermés (Kinshasa / campus ISIPA Shaumba)
-- Permet aux smartphones Android et iPhone de valider même avec un signal satellite atténué en intérieur
UPDATE `course_settings` 
SET `geo_max_accuracy_m` = 250, 
    `geo_radius_m` = GREATEST(`geo_radius_m`, 300);

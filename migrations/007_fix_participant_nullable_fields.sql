-- Migration 007: Fix tournament_registration_participants nullable fields
-- Fixes "email is not allowed to be empty" error during tournament registration.
-- email and phone are optional for participants (especially young players).

ALTER TABLE `tournament_registration_participants`
    MODIFY COLUMN `email` VARCHAR(255) DEFAULT NULL,
    MODIFY COLUMN `phone` VARCHAR(20) DEFAULT NULL;

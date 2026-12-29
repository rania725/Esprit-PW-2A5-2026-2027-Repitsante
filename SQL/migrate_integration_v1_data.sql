-- Additively migrate local source data into the isolated integration database.
-- This script never writes to repit_sante or repitsante_medical.
-- Run only after SQL/integration_v1_test.sql and only when both source schemas exist.

SET NAMES utf8mb4;
USE repit_sante_integration_v1_test;

CREATE TABLE IF NOT EXISTS integration_pending_medical_records (
    source_fiche_id INT UNSIGNED NOT NULL PRIMARY KEY,
    source_user_id INT UNSIGNED NOT NULL,
    type_sanguin ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    maladies TEXT NOT NULL,
    description TEXT NOT NULL,
    `date` DATE NOT NULL,
    confirmed_target_user_id INT UNSIGNED NULL,
    KEY idx_pending_medical_target_user (confirmed_target_user_id),
    CONSTRAINT fk_pending_medical_target_user
        FOREIGN KEY (confirmed_target_user_id) REFERENCES users (id)
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS integration_pending_prescriptions (
    source_ordonnance_id INT UNSIGNED NOT NULL PRIMARY KEY,
    source_fiche_id INT UNSIGNED NOT NULL,
    medicaments TEXT NOT NULL,
    `date` DATE NOT NULL,
    conseils TEXT NOT NULL,
    CONSTRAINT fk_pending_prescription_record
        FOREIGN KEY (source_fiche_id)
        REFERENCES integration_pending_medical_records (source_fiche_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

START TRANSACTION;

-- Preserve account hashes and statuses. Retain a source ID when it is free;
-- let MySQL allocate a different ID when it would collide with a test account.
-- Existing identities or partial username/email collisions are never updated.
INSERT INTO users (
    id, username, first_name, last_name, email, password, role, phone,
    profile_photo, is_blocked, created_at
)
SELECT
    CASE WHEN target_id.id IS NULL THEN source.id ELSE NULL END,
    source.username,
    source.first_name,
    source.last_name,
    source.email,
    source.password,
    source.role,
    source.phone,
    source.profile_photo,
    source.is_blocked,
    source.created_at
FROM repit_sante.users AS source
LEFT JOIN users AS target_identity
    ON target_identity.username = source.username
    OR target_identity.email = source.email
LEFT JOIN users AS target_id
    ON target_id.id = source.id
WHERE target_identity.id IS NULL;

-- Preserve source records and their prescription relationships without
-- assigning a patient account. An operator must confirm each identity before
-- copying a pending record into the application tables.
INSERT INTO integration_pending_medical_records (
    source_fiche_id, source_user_id, type_sanguin, maladies, description, `date`
)
SELECT
    source.id_fiche, source.id_user, source.type_sanguin,
    source.maladies, source.description, source.`date`
FROM repitsante_medical.FicheMedicale AS source
WHERE NOT EXISTS (
    SELECT 1
    FROM integration_pending_medical_records AS pending
    WHERE pending.source_fiche_id = source.id_fiche
);

INSERT INTO integration_pending_prescriptions (
    source_ordonnance_id, source_fiche_id, medicaments, `date`, conseils
)
SELECT
    source.id_ordonnance, source.id_fiche, source.medicaments,
    source.`date`, source.conseils
FROM repitsante_medical.Ordonnance AS source
WHERE NOT EXISTS (
    SELECT 1
    FROM integration_pending_prescriptions AS pending
    WHERE pending.source_ordonnance_id = source.id_ordonnance
);

COMMIT;

-- Review skipped username/email collisions and pending medical ownership.
SELECT
    source.id AS source_user_id,
    source.username,
    source.email,
    CASE
        WHEN target.username = source.username AND target.email = source.email
            THEN 'already present'
        ELSE 'identity collision; skipped'
    END AS migration_status
FROM repit_sante.users AS source
JOIN users AS target
    ON target.username = source.username
    OR target.email = source.email
ORDER BY source.id;

SELECT
    source_fiche_id,
    source_user_id,
    confirmed_target_user_id,
    'pending identity confirmation' AS migration_status
FROM integration_pending_medical_records
ORDER BY source_fiche_id;

SELECT
    source_fiche_id,
    COUNT(*) AS pending_prescriptions
FROM integration_pending_prescriptions
GROUP BY source_fiche_id
ORDER BY source_fiche_id;

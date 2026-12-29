USE repit_sante_integration_v1_test;

ALTER TABLE users
    MODIFY role ENUM('user', 'admin', 'medecin') NOT NULL DEFAULT 'user';

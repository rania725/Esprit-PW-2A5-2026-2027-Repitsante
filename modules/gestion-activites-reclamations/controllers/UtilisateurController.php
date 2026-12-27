<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Utilisateur.php';

class UtilisateurController
{
    public function getParId(int $id): ?array
    {
        $requete = config::getConnexion()->prepare('SELECT * FROM utilisateur WHERE id = :id LIMIT 1');
        $requete->execute(['id' => $id]);
        $utilisateur = $requete->fetch();
        return $utilisateur ?: null;
    }

    public function getParEmail(string $email): ?array
    {
        $requete = config::getConnexion()->prepare('SELECT * FROM utilisateur WHERE email = :email LIMIT 1');
        $requete->execute(['email' => strtolower(trim($email))]);
        $utilisateur = $requete->fetch();
        return $utilisateur ?: null;
    }

    public function creer(Utilisateur $utilisateur, string $statut, ?string $tokenVerification): int
    {
        $requete = config::getConnexion()->prepare(
            'INSERT INTO utilisateur (nom, email, mot_de_passe, role, statut_compte, token_verification)
             VALUES (:nom, :email, :mot_de_passe, :role, :statut_compte, :token_verification)'
        );
        $requete->execute([
            'nom' => $utilisateur->getNom(),
            'email' => $utilisateur->getEmail(),
            'mot_de_passe' => $utilisateur->getMotDePasseHash(),
            'role' => $utilisateur->getRole(),
            'statut_compte' => $statut,
            'token_verification' => $tokenVerification,
        ]);
        return (int)config::getConnexion()->lastInsertId();
    }

    public function creerAdministrateurInitial(Utilisateur $utilisateur): int
    {
        $id = $this->creer($utilisateur, 'actif', null);
        $requete = config::getConnexion()->prepare('UPDATE utilisateur SET email_verifie_le = NOW() WHERE id = :id');
        $requete->execute(['id' => $id]);
        return $id;
    }

    public function verifierEmail(string $tokenHash): ?array
    {
        $requete = config::getConnexion()->prepare(
            'SELECT * FROM utilisateur WHERE token_verification = :token AND email_verifie_le IS NULL LIMIT 1'
        );
        $requete->execute(['token' => $tokenHash]);
        $utilisateur = $requete->fetch();
        if (!$utilisateur) return null;

        $statut = $utilisateur['role'] === 'patient' ? 'actif' : 'en_attente';
        $miseAJour = config::getConnexion()->prepare(
            'UPDATE utilisateur SET email_verifie_le = NOW(), token_verification = NULL, statut_compte = :statut WHERE id = :id'
        );
        $miseAJour->execute(['statut' => $statut, 'id' => $utilisateur['id']]);
        $utilisateur['email_verifie_le'] = date('Y-m-d H:i:s');
        $utilisateur['token_verification'] = null;
        $utilisateur['statut_compte'] = $statut;
        return $utilisateur;
    }

    public function compteEmailVerifieExiste(): bool
    {
        return (int)config::getConnexion()->query(
            "SELECT COUNT(*) FROM utilisateur WHERE email_verifie_le IS NOT NULL"
        )->fetchColumn() > 0;
    }

    public function administrateurExiste(): bool
    {
        return (int)config::getConnexion()->query(
            "SELECT COUNT(*) FROM utilisateur WHERE role = 'administrateur'"
        )->fetchColumn() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function getTous(): array
    {
        return config::getConnexion()->query(
            'SELECT id, nom, email, role, statut_compte, email_verifie_le, date_creation
             FROM utilisateur ORDER BY date_creation DESC, id DESC'
        )->fetchAll();
    }

    public function mettreAJourProfil(int $id, string $nom): bool
    {
        $requete = config::getConnexion()->prepare('UPDATE utilisateur SET nom = :nom WHERE id = :id');
        return $requete->execute(['nom' => trim($nom), 'id' => $id]);
    }

    public function changerMotDePasse(int $id, string $hash): bool
    {
        $requete = config::getConnexion()->prepare('UPDATE utilisateur SET mot_de_passe = :hash WHERE id = :id');
        return $requete->execute(['hash' => $hash, 'id' => $id]);
    }

    public function creerTokenReinitialisation(int $id, string $tokenHash): void
    {
        $requete = config::getConnexion()->prepare(
            'UPDATE utilisateur SET token_reinitialisation = :token, token_expiration = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = :id'
        );
        $requete->execute(['token' => $tokenHash, 'id' => $id]);
    }

    public function reinitialiserMotDePasse(string $tokenHash, string $passwordHash): bool
    {
        $requete = config::getConnexion()->prepare(
            'UPDATE utilisateur SET mot_de_passe = :hash, token_reinitialisation = NULL, token_expiration = NULL
             WHERE token_reinitialisation = :token AND token_expiration >= NOW() AND email_verifie_le IS NOT NULL'
        );
        $requete->execute(['hash' => $passwordHash, 'token' => $tokenHash]);
        return $requete->rowCount() === 1;
    }

    public function activerResponsable(int $id): bool
    {
        $requete = config::getConnexion()->prepare(
            "UPDATE utilisateur SET statut_compte = 'actif' WHERE id = :id AND role = 'responsable_service' AND email_verifie_le IS NOT NULL"
        );
        $requete->execute(['id' => $id]);
        return $requete->rowCount() === 1;
    }

    public function modifierRole(int $id, string $role): bool
    {
        if (!in_array($role, ['patient', 'responsable_service'], true)) return false;
        $requete = config::getConnexion()->prepare(
            "UPDATE utilisateur SET role = :nouveau_role,
             statut_compte = CASE WHEN :role_service = 'responsable_service' THEN 'en_attente'
                                  WHEN email_verifie_le IS NOT NULL THEN 'actif' ELSE 'en_attente' END
             WHERE id = :id AND role <> 'administrateur'"
        );
        $requete->execute(['nouveau_role' => $role, 'role_service' => $role, 'id' => $id]);
        return $requete->rowCount() > 0;
    }

    public function suspendre(int $id): bool
    {
        $requete = config::getConnexion()->prepare(
            "UPDATE utilisateur SET statut_compte = 'suspendu' WHERE id = :id AND role <> 'administrateur'"
        );
        $requete->execute(['id' => $id]);
        return $requete->rowCount() === 1;
    }

    public function reactiver(int $id): bool
    {
        $requete = config::getConnexion()->prepare(
            "UPDATE utilisateur
             SET statut_compte = CASE WHEN email_verifie_le IS NOT NULL THEN 'actif' ELSE 'en_attente' END
             WHERE id = :id AND role <> 'administrateur' AND statut_compte = 'suspendu'"
        );
        $requete->execute(['id' => $id]);
        return $requete->rowCount() === 1;
    }
}


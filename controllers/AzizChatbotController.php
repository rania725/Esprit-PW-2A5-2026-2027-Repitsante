<?php
declare(strict_types=1);

/**
 * [RECONSTRUIT — Aziz / medazizabdelleoui]
 * Assistant chatbot persistant (tables `chatbot_conversations` et `chatbot_messages`).
 * Nommé AzizChatbotController pour éviter tout conflit avec ChatbotController (module Rendez-vous d'Ameni).
 */
require_once dirname(__DIR__) . '/core/Api.php';
require_once dirname(__DIR__) . '/config/database.php';

final class AzizChatbotController
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    private function ownerHash(): string
    {
        $userId = Api::userId();
        $seed = $userId ? "user:{$userId}" : ('session:' . session_id());
        return hash('sha256', $seed);
    }

    private function currentConversationId(): int
    {
        $owner = $this->ownerHash();
        $st = $this->pdo->prepare(
            'SELECT id FROM chatbot_conversations WHERE owner_hash = :owner ORDER BY updated_at DESC LIMIT 1'
        );
        $st->execute(['owner' => $owner]);
        $row = $st->fetch();
        if ($row) {
            return (int) $row['id'];
        }
        return (int) $this->createConversation();
    }

    private function createConversation(): int
    {
        $st = $this->pdo->prepare(
            'INSERT INTO chatbot_conversations (user_id, owner_hash) VALUES (:uid, :owner)'
        );
        $st->execute([
            'uid' => Api::userId(),
            'owner' => $this->ownerHash(),
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function newConversation(): array
    {
        $id = $this->createConversation();
        return ['success' => true, 'conversation_id' => $id, 'messages' => []];
    }

    public function history(array $query = []): array
    {
        $convId = (int) ($query['conversation_id'] ?? 0);
        if ($convId <= 0) {
            $convId = $this->currentConversationId();
        } else {
            $check = $this->pdo->prepare(
                'SELECT id FROM chatbot_conversations WHERE id = :id AND owner_hash = :owner LIMIT 1'
            );
            $check->execute(['id' => $convId, 'owner' => $this->ownerHash()]);
            if (!$check->fetch()) {
                $convId = $this->currentConversationId();
            }
        }

        $st = $this->pdo->prepare(
            'SELECT id, role, content, created_at FROM chatbot_messages WHERE conversation_id = :cid ORDER BY id ASC LIMIT 100'
        );
        $st->execute(['cid' => $convId]);

        return [
            'success' => true,
            'conversation_id' => $convId,
            'messages' => $st->fetchAll(),
        ];
    }

    public function send(array $body): array
    {
        $message = trim((string) ($body['message'] ?? ''));
        if ($message === '' || mb_strlen($message) > 1000) {
            Api::fail('Veuillez saisir un message entre 1 et 1000 caractères.', 422);
        }

        $convId = $this->currentConversationId();
        $ins = $this->pdo->prepare(
            'INSERT INTO chatbot_messages (conversation_id, role, content) VALUES (:cid, :role, :content)'
        );
        $ins->execute(['cid' => $convId, 'role' => 'user', 'content' => $message]);

        $reply = $this->generateReply($message);
        $ins->execute(['cid' => $convId, 'role' => 'assistant', 'content' => $reply]);

        $this->pdo->prepare('UPDATE chatbot_conversations SET updated_at = NOW() WHERE id = :id')
            ->execute(['id' => $convId]);

        return [
            'success' => true,
            'conversation_id' => $convId,
            'reply' => $reply,
        ];
    }

    private function generateReply(string $message): string
    {
        $t = mb_strtolower($message);

        if (str_contains($t, 'don') || str_contains($t, 'sang') || str_contains($t, 'groupe')) {
            $count = (int) $this->pdo->query("SELECT COUNT(*) FROM demande_don WHERE statut = 'en_attente'")->fetchColumn();
            return "Vous pouvez consulter les demandes de don de sang ou en déposer une dans la rubrique Dons de sang. Il y a actuellement {$count} demande(s) en attente de validation.";
        }
        if (str_contains($t, 'article') || str_contains($t, 'conseil') || str_contains($t, 'santé')) {
            $count = (int) $this->pdo->query("SELECT COUNT(*) FROM article WHERE statut = 'publie'")->fetchColumn();
            return "Nous avons {$count} article(s) santé publié(s) sur la prévention, le sommeil, la santé mentale et l’activité physique adaptée.";
        }
        if (str_contains($t, 'rdv') || str_contains($t, 'rendez') || str_contains($t, 'créneau') || str_contains($t, 'creneau')) {
            $count = (int) $this->pdo->query('SELECT COUNT(*) FROM creneau WHERE disponibilite = 1')->fetchColumn();
            return "Il y a actuellement {$count} créneau(x) disponible(s). Connectez-vous puis ouvrez la section Rendez-vous pour réserver.";
        }
        if (str_contains($t, 'événement') || str_contains($t, 'evenement') || str_contains($t, 'sponsor')) {
            $count = (int) $this->pdo->query('SELECT COUNT(*) FROM Evenement')->fetchColumn();
            return "Répit Santé propose {$count} événement(s) et partenariats. Consultez la page Événements & Sponsors pour voir les détails.";
        }
        if (str_contains($t, 'activité') || str_contains($t, 'activite') || str_contains($t, 'réclamation') || str_contains($t, 'reclamation')) {
            return "Vous pouvez découvrir nos activités adaptées et suivre vos réclamations (texte ou vocal) depuis la rubrique Activités & Réclamations.";
        }
        if (str_contains($t, 'fiche') || str_contains($t, 'ordonnance') || str_contains($t, 'médecin') || str_contains($t, 'medecin')) {
            return "Vos fiches médicales et ordonnances (avec téléchargement PDF) sont accessibles depuis votre espace patient après connexion.";
        }

        return "Bonjour ! Je suis l’assistant Répit Santé. Posez-moi une question sur les dons de sang, les articles, les rendez-vous, les événements, les activités ou vos fiches médicales.";
    }
}

<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Subscription.php';

class SubscriptionController {

    public function addSubscription(Subscription $subscription) {
        $sql = "INSERT INTO subscription (member_id, activity_id, subscription_date) 
                VALUES (:member_id, :activity_id, :subscription_date)";
        
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'member_id' => $subscription->getMemberId(),
                'activity_id' => $subscription->getActivityId(),
                'subscription_date' => $subscription->getSubscriptionDate()
            ]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }

    public function getAllSubscriptions(): array {
        $sql = "SELECT s.id, s.subscription_date, 
                       m.first_name, m.last_name, 
                       a.name AS activity_name 
                FROM subscription s
                JOIN member m ON s.member_id = m.id
                JOIN activity a ON s.activity_id = a.id";
                
        $db = config::getConnexion();
        try {
            $query = $db->query($sql);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }
}
?>
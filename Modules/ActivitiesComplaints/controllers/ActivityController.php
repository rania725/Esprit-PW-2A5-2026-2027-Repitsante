<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Activity.php';

class ActivityController {

  
    public function addActivity(Activity $activity) {
        $sql = "INSERT INTO activity (name, category, description, day, time, price, spots, badge, status, promotion, places) 
                VALUES (:name, :category, :description, :day, :time, :price, :spots, :badge, :status, :promotion, :places)";
        
        $db = config::getConnexion();
        
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'name' => $activity->getName(),
                'category' => $activity->getCategory(),
                'description' => $activity->getDescription(),
                'day' => $activity->getDay(),
                'time' => $activity->getTime(),
                'price' => $activity->getPrice(),
                'spots' => $activity->getSpots(),
                'badge' => $activity->getBadge(),
                'status' => $activity->getStatus(),
                'promotion' => $activity->getPromotion() ? 1 : 0,
                'places' => $activity->getPlaces()
            ]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }

    // Méthode pour récupérer toutes les activités
    public function getAllActivities(): array {
        $sql = "SELECT * FROM activity ";
        $db = config::getConnexion();
        
        try {
            $query = $db->query($sql);
            return $query->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }
    public function getActivityById(int $id) {
        $sql = "SELECT * FROM activity WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return null;
        }
    }
    public function updateActivity(Activity $activity, int $id) {
        $sql = "UPDATE activity SET name = :name, category = :category, description = :description, day = :day, time = :time, price = :price, spots = :spots, badge = :badge, status = :status, promotion = :promotion, places = :places WHERE id = :id";
        
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'name' => $activity->getName(),
                'category' => $activity->getCategory(),
                'description' => $activity->getDescription(),
                'day' => $activity->getDay(),
                'time' => $activity->getTime(),
                'price' => $activity->getPrice(),
                'spots' => $activity->getSpots(),
                'badge' => $activity->getBadge(),
                'status' => $activity->getStatus(),
                'promotion' => $activity->getPromotion() ? 1 : 0,
                'places' => $activity->getPlaces()
            ]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }
    public function deleteActivity(int $id) {
        $sql = "DELETE FROM activity WHERE id = :id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
    }
}
?>
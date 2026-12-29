<?php
class Subscription {
    private ?int $id = null;
    private int $memberId;
    private int $activityId;
    private string $subscriptionDate;

    // Le paramètre subscriptionDate devient optionnel et prend la date du jour par défaut
    public function __construct(int $memberId, int $activityId, ?string $subscriptionDate = null) {
        $this->memberId = $memberId;
        $this->activityId = $activityId;
        $this->subscriptionDate = $subscriptionDate ?? date('Y-m-d');
    }

    // Getters & Setters
    public function getId(): ?int { return $this->id; }
    public function getMemberId(): int { return $this->memberId; }
    public function getActivityId(): int { return $this->activityId; }
    public function getSubscriptionDate(): string { return $this->subscriptionDate; }

    public function getFormattedDate(string $format = 'd/m/Y'): string {
        $dateObj = new DateTime($this->subscriptionDate);
        return $dateObj->format($format);
    }

    public function setId(int $id): void { $this->id = $id; }
    public function setMemberId(int $memberId): void { $this->memberId = $memberId; }
    public function setActivityId(int $activityId): void { $this->activityId = $activityId; }
    public function setSubscriptionDate(string $subscriptionDate): void { $this->subscriptionDate = $subscriptionDate; }
}
?>
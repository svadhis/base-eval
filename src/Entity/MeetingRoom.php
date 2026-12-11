<?php

declare(strict_types=1);

namespace App\Entity;

final class MeetingRoom extends Room
{
    private const LONG_SESSION_THRESHOLD_HOURS = 4;
    private const LONG_SESSION_DISCOUNT_RATE = 0.10;

    private string $videoConferenceSystem;

    public function __construct(
        int $id,
        int $cityId,
        string $name,
        int $capacity,
        float $hourlyRate,
        bool $isAvailable,
        string $videoConferenceSystem
    ) {
        parent::__construct($id, $cityId, $name, $capacity, $hourlyRate, $isAvailable);
        $this->videoConferenceSystem = $videoConferenceSystem;
    }

    public function getVideoConferenceSystem(): string
    {
        return $this->videoConferenceSystem;
    }

    public function calculateTotalCost(int $hours): float
    {
        $total = $this->hourlyRate * $hours;

        if ($hours > self::LONG_SESSION_THRESHOLD_HOURS) {
            $total *= 1 - self::LONG_SESSION_DISCOUNT_RATE;
        }

        return round($total, 2);
    }

    public function getCategoryLabel(): string
    {
        return 'Salle de réunion';
    }

    public function getEquipmentSummary(): string
    {
        return 'Visioconférence : ' . $this->videoConferenceSystem;
    }

    public function getType(): string
    {
        return 'meeting';
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

final class TrainingRoom extends Room
{
    private const TECHNICAL_SETUP_FEE = 45.00;

    private int $workstationsCount;

    public function __construct(
        int $id,
        int $cityId,
        string $name,
        int $capacity,
        float $hourlyRate,
        bool $isAvailable,
        int $workstationsCount
    ) {
        parent::__construct($id, $cityId, $name, $capacity, $hourlyRate, $isAvailable);
        $this->workstationsCount = $workstationsCount;
    }

    public function getWorkstationsCount(): int
    {
        return $this->workstationsCount;
    }

    public function calculateTotalCost(int $hours): float
    {
        return round(($this->hourlyRate * $hours) + self::TECHNICAL_SETUP_FEE, 2);
    }

    public function getCategoryLabel(): string
    {
        return 'Salle de formation';
    }

    public function getEquipmentSummary(): string
    {
        return $this->workstationsCount . ' postes informatiques';
    }

    public function getType(): string
    {
        return 'training';
    }
}

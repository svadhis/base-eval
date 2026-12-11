<?php

declare(strict_types=1);

namespace App\Entity;

abstract class Room
{
    protected int $id;
    protected int $cityId;
    protected string $name;
    protected int $capacity;
    protected float $hourlyRate;
    protected bool $isAvailable;

    public function __construct(
        int $id,
        int $cityId,
        string $name,
        int $capacity,
        float $hourlyRate,
        bool $isAvailable
    ) {
        $this->id = $id;
        $this->cityId = $cityId;
        $this->name = $name;
        $this->capacity = $capacity;
        $this->hourlyRate = $hourlyRate;
        $this->isAvailable = $isAvailable;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCityId(): int
    {
        return $this->cityId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getHourlyRate(): float
    {
        return $this->hourlyRate;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    abstract public function calculateTotalCost(int $hours): float;

    abstract public function getCategoryLabel(): string;

    abstract public function getEquipmentSummary(): string;

    abstract public function getType(): string;
}

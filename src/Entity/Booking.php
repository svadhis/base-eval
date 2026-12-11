<?php

declare(strict_types=1);

namespace App\Entity;

final class Booking
{
    private ?int $id;
    private int $roomId;
    private string $bookerName;
    private string $bookingDate;
    private int $hoursCount;

    public function __construct(
        int $roomId,
        string $bookerName,
        string $bookingDate,
        int $hoursCount,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->roomId = $roomId;
        $this->bookerName = $bookerName;
        $this->bookingDate = $bookingDate;
        $this->hoursCount = $hoursCount;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRoomId(): int
    {
        return $this->roomId;
    }

    public function getBookerName(): string
    {
        return $this->bookerName;
    }

    public function getBookingDate(): string
    {
        return $this->bookingDate;
    }

    public function getHoursCount(): int
    {
        return $this->hoursCount;
    }
}

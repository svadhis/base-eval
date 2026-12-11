<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Booking;
use PDO;

final class BookingRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function create(Booking $booking): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO bookings (room_id, booker_name, booking_date, hours_count)
             VALUES (:room_id, :booker_name, :booking_date, :hours_count)'
        );
        $statement->bindValue(':room_id', $booking->getRoomId(), PDO::PARAM_INT);
        $statement->bindValue(':booker_name', $booking->getBookerName(), PDO::PARAM_STR);
        $statement->bindValue(':booking_date', $booking->getBookingDate(), PDO::PARAM_STR);
        $statement->bindValue(':hours_count', $booking->getHoursCount(), PDO::PARAM_INT);
        $statement->execute();

        return (int) $this->connection->lastInsertId();
    }
}

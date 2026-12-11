<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\MeetingRoom;
use App\Entity\Room;
use App\Entity\TrainingRoom;
use InvalidArgumentException;
use PDO;

final class RoomRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function findByCity(int $cityId): array
    {
        $statement = $this->connection->prepare(
            'SELECT
                r.id,
                r.city_id,
                r.name,
                r.capacity,
                r.type,
                r.hourly_rate,
                r.video_conference_system,
                r.workstations_count,
                NOT EXISTS (
                    SELECT 1
                    FROM bookings b
                    WHERE b.room_id = r.id
                      AND b.booking_date = CURDATE()
                ) AS is_available
            FROM rooms r
            WHERE r.city_id = :city_id
            ORDER BY r.name ASC'
        );
        $statement->bindValue(':city_id', $cityId, PDO::PARAM_INT);
        $statement->execute();

        $rooms = [];
        foreach ($statement->fetchAll() as $row) {
            $rooms[] = $this->hydrateRoom($row);
        }

        return $rooms;
    }

    public function findById(int $id): ?Room
    {
        $statement = $this->connection->prepare(
            'SELECT
                r.id,
                r.city_id,
                r.name,
                r.capacity,
                r.type,
                r.hourly_rate,
                r.video_conference_system,
                r.workstations_count,
                NOT EXISTS (
                    SELECT 1
                    FROM bookings b
                    WHERE b.room_id = r.id
                      AND b.booking_date = CURDATE()
                ) AS is_available
            FROM rooms r
            WHERE r.id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return $this->hydrateRoom($row);
    }

    private function hydrateRoom(array $row): Room
    {
        $id = (int) $row['id'];
        $cityId = (int) $row['city_id'];
        $name = (string) $row['name'];
        $capacity = (int) $row['capacity'];
        $hourlyRate = (float) $row['hourly_rate'];
        $isAvailable = (bool) $row['is_available'];

        return match ((string) $row['type']) {
            'meeting' => new MeetingRoom(
                $id,
                $cityId,
                $name,
                $capacity,
                $hourlyRate,
                $isAvailable,
                (string) ($row['video_conference_system'] ?? 'Système standard')
            ),
            'training' => new TrainingRoom(
                $id,
                $cityId,
                $name,
                $capacity,
                $hourlyRate,
                $isAvailable,
                (int) ($row['workstations_count'] ?? 0)
            ),
            default => throw new InvalidArgumentException('Unknown room type: ' . (string) $row['type']),
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\City;
use PDO;

final class CityRepository
{
    private PDO $connection;

    public function __construct(PDO $connection)
    {
        $this->connection = $connection;
    }

    public function findAll(): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, postal_code FROM cities ORDER BY id ASC'
        );
        $statement->execute();

        $cities = [];
        foreach ($statement->fetchAll() as $row) {
            $cities[] = new City(
                (int) $row['id'],
                (string) $row['name'],
                (string) $row['postal_code']
            );
        }

        return $cities;
    }

    public function findById(int $id): ?City
    {
        $statement = $this->connection->prepare(
            'SELECT id, name, postal_code FROM cities WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new City(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['postal_code']
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Entity;

final class City
{
    private int $id;
    private string $name;
    private string $postalCode;

    public function __construct(int $id, string $name, string $postalCode)
    {
        $this->id = $id;
        $this->name = $name;
        $this->postalCode = $postalCode;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }
}

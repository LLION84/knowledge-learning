<?php

namespace App\Entity;

use App\Entity\Trait\AuditableTrait;          // ← NEW: import the trait
use App\Repository\ThemeRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A training theme (e.g. Music, Computing). The highest level of the catalog.
 */
#[ORM\Entity(repositoryClass: ThemeRepository::class)]
class Theme
{
    use AuditableTrait;                         // ← NEW: adds createdAt, updatedAt, createdBy, updatedBy

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }
}

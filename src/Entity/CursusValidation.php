<?php

namespace App\Entity;

use App\Entity\Trait\AuditableTrait;
use App\Repository\CursusValidationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Records that a user has validated a whole cursus
 * (created automatically when all its lessons are validated).
 */
#[ORM\Entity(repositoryClass: CursusValidationRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_user_cursus', columns: ['user_id', 'cursus_id'])]
class CursusValidation
{
    use AuditableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Cursus $cursus = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getCursus(): ?Cursus
    {
        return $this->cursus;
    }

    public function setCursus(?Cursus $cursus): static
    {
        $this->cursus = $cursus;

        return $this;
    }
}

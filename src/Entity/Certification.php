<?php

namespace App\Entity;

use App\Entity\Trait\AuditableTrait;
use App\Repository\CertificationRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * A certification obtained by a user for a theme
 * (created automatically when all the cursus of the theme are validated).
 */
#[ORM\Entity(repositoryClass: CertificationRepository::class)]
#[ORM\UniqueConstraint(name: 'unique_user_theme', columns: ['user_id', 'theme_id'])]
class Certification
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
    private ?Theme $theme = null;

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

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }
}

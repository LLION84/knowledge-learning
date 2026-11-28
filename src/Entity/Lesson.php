<?php

namespace App\Entity;

use App\Entity\Trait\AuditableTrait;
use App\Repository\LessonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A lesson (e.g. "Discovering the instrument") that belongs to a cursus.
 * It can be bought alone, or comes with the purchase of its cursus.
 */
#[ORM\Entity(repositoryClass: LessonRepository::class)]
class Lesson
{
    use AuditableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    /**
     * Price in euros, stored as DECIMAL to avoid rounding errors (e.g. "26.00").
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price = null;

    /**
     * Text content of the lesson (long text, so TEXT instead of VARCHAR).
     */
    #[ORM\Column(type: Types::TEXT)]
    private ?string $content = null;

    /**
     * Link to the lesson video (optional).
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $videoUrl = null;

    /**
     * The cursus this lesson belongs to. Deleting the cursus deletes its lessons.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Cursus $cursus = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getVideoUrl(): ?string
    {
        return $this->videoUrl;
    }

    public function setVideoUrl(?string $videoUrl): static
    {
        $this->videoUrl = $videoUrl;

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

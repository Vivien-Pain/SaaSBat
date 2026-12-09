<?php

namespace App\Entity;

use App\Repository\MeasurementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MeasurementRepository::class)]
class Measurement
{
    public const CATEGORY_VERTICAL = 'vertical';     // Mur, cloison, façade (Largeur x Hauteur)
    public const CATEGORY_HORIZONTAL = 'horizontal'; // Terrasse, sol, plafond (Longueur x Largeur)
    public const CATEGORY_LINEAR = 'linear';         // Plinthe, bordure, garde-corps (Longueur)

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'measurements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Zone $zone = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Photo $photo = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    private string $surfaceCategory = self::CATEGORY_VERTICAL;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $wallType = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $supportCondition = 'bon';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $specificities = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    #[Assert\Positive(message: 'La largeur doit être supérieure à 0.')]
    private ?float $width = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    #[Assert\Positive(message: 'La hauteur doit être supérieure à 0.')]
    private ?float $height = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    #[Assert\Positive(message: 'La longueur doit être supérieure à 0.')]
    private ?float $length = null;

    #[ORM\Column(type: Types::FLOAT)]
    private float $calculatedArea = 0.0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getZone(): ?Zone
    {
        return $this->zone;
    }

    public function setZone(?Zone $zone): static
    {
        $this->zone = $zone;

        return $this;
    }

    public function getPhoto(): ?Photo
    {
        return $this->photo;
    }

    public function setPhoto(?Photo $photo): static
    {
        $this->photo = $photo;

        return $this;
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

    public function getSurfaceCategory(): string
    {
        return $this->surfaceCategory;
    }

    public function setSurfaceCategory(string $surfaceCategory): static
    {
        $this->surfaceCategory = $surfaceCategory;
        $this->computeArea();

        return $this;
    }

    public function getWallType(): ?string
    {
        return $this->wallType;
    }

    public function setWallType(?string $wallType): static
    {
        $this->wallType = $wallType;

        return $this;
    }

    public function getSupportCondition(): ?string
    {
        return $this->supportCondition;
    }

    public function setSupportCondition(?string $supportCondition): static
    {
        $this->supportCondition = $supportCondition;

        return $this;
    }

    public function getSpecificities(): ?string
    {
        return $this->specificities;
    }

    public function setSpecificities(?string $specificities): static
    {
        $this->specificities = $specificities;

        return $this;
    }

    public function getWidth(): ?float
    {
        return $this->width;
    }

    public function setWidth(?float $width): static
    {
        $this->width = $width;
        $this->computeArea();

        return $this;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(?float $height): static
    {
        $this->height = $height;
        $this->computeArea();

        return $this;
    }

    public function getLength(): ?float
    {
        return $this->length;
    }

    public function setLength(?float $length): static
    {
        $this->length = $length;
        $this->computeArea();

        return $this;
    }

    public function getCalculatedArea(): float
    {
        return $this->calculatedArea;
    }

    public function setCalculatedArea(float $calculatedArea): static
    {
        $this->calculatedArea = $calculatedArea;

        return $this;
    }

    public function computeArea(): void
    {
        $this->calculatedArea = match ($this->surfaceCategory) {
            self::CATEGORY_VERTICAL => ($this->width ?? 0.0) * ($this->height ?? 0.0),
            self::CATEGORY_HORIZONTAL => ($this->length ?? 0.0) * ($this->width ?? 0.0),
            self::CATEGORY_LINEAR => $this->length ?? 0.0,
            default => 0.0,
        };
    }
}

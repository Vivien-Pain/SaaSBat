<?php

namespace App\Entity;

use App\Repository\MeasurementRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MeasurementRepository::class)]
class Measurement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    private ?string $wallType = null;

    #[ORM\Column(length: 100)]
    private ?string $supportCondition = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $specificities = '';

    #[ORM\Column]
    #[Assert\GreaterThan(value: 0, message: 'La largeur doit être supérieure à 0.')]
    #[Assert\LessThanOrEqual(value: 9999.9, message: 'La largeur ne peut pas dépasser 9999,9 m.')]
    private ?float $width = null;

    #[ORM\Column]
    #[Assert\GreaterThan(value: 0, message: 'La hauteur doit être supérieure à 0.')]
    #[Assert\LessThanOrEqual(value: 9999.9, message: 'La hauteur ne peut pas dépasser 9999,9 m.')]
    private ?float $height = null;

    #[ORM\Column]
    private ?float $calculatedArea = null;

    #[ORM\ManyToOne(inversedBy: 'measurements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Zone $zone = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true)]
    private ?Photo $photo = null;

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

    public function getWallType(): ?string
    {
        return $this->wallType;
    }

    public function setWallType(string $wallType): static
    {
        $this->wallType = $wallType;

        return $this;
    }

    public function getSupportCondition(): ?string
    {
        return $this->supportCondition;
    }

    public function setSupportCondition(string $supportCondition): static
    {
        $this->supportCondition = $supportCondition;

        return $this;
    }

    public function getSpecificities(): string
    {
        return $this->specificities;
    }

    public function setSpecificities(?string $specificities): static
    {
        $this->specificities = $specificities ?? '';

        return $this;
    }

    public function getWidth(): ?float
    {
        return $this->width;
    }

    public function setWidth(float $width): static
    {
        $this->width = round($width, 4);

        return $this;
    }

    public function getHeight(): ?float
    {
        return $this->height;
    }

    public function setHeight(float $height): static
    {
        $this->height = round($height, 4);

        return $this;
    }

    public function getCalculatedArea(): ?float
    {
        return $this->calculatedArea;
    }

    public function setCalculatedArea(float $calculatedArea): static
    {
        $this->calculatedArea = round($calculatedArea, 4);

        return $this;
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

}

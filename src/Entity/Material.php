<?php

namespace App\Entity;

use App\Repository\MaterialRepository;
use App\Service\UnitCatalog;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MaterialRepository::class)]
class Material
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom du matériau est obligatoire.')]
    private ?string $name = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'L’unité du matériau est obligatoire.')]
    private ?string $unit = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 1)]
    #[Assert\PositiveOrZero(message: 'Le prix unitaire ne peut pas être négatif.')]
    #[Assert\LessThanOrEqual(value: 9999.9, message: 'Le prix unitaire ne peut pas dépasser 9999,9 €.')]
    private ?string $unitPrice = null;

    /**
     * @var Collection<int, KitMaterial>
     */
    #[ORM\OneToMany(targetEntity: KitMaterial::class, mappedBy: 'material')]
    private Collection $kitMaterials;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    public function __construct()
    {
        $this->kitMaterials = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return $this->name ?? '';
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

    public function getUnit(): ?string
    {
        return UnitCatalog::normalize($this->unit) ?? $this->unit;
    }

    public function setUnit(string $unit): static
    {
        $this->unit = UnitCatalog::normalize($unit) ?? $unit;

        return $this;
    }

    public function getUnitPrice(): ?string
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(string $unitPrice): static
    {
        $this->unitPrice = (string) round((float) $unitPrice, 1);

        return $this;
    }

    /**
     * @return Collection<int, KitMaterial>
     */
    public function getKitMaterials(): Collection
    {
        return $this->kitMaterials;
    }

    public function addKitMaterial(KitMaterial $kitMaterial): static
    {
        if (!$this->kitMaterials->contains($kitMaterial)) {
            $this->kitMaterials->add($kitMaterial);
            $kitMaterial->setMaterial($this);
        }

        return $this;
    }

    public function removeKitMaterial(KitMaterial $kitMaterial): static
    {
        if ($this->kitMaterials->removeElement($kitMaterial)) {
            // set the owning side to null (unless already changed)
            if ($kitMaterial->getMaterial() === $this) {
                $kitMaterial->setMaterial(null);
            }
        }

        return $this;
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
}

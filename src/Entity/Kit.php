<?php

namespace App\Entity;

use App\Repository\KitRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: KitRepository::class)]
class Kit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le nom du kit est obligatoire.')]
    private ?string $name = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'Le temps de pose ne peut pas être négatif.')]
    #[Assert\LessThanOrEqual(
        value: 9999.9,
        message: 'Le temps de pose ne peut pas dépasser 9999,9.',
    )]
    private ?float $laborTime = null;

    /**
     * @var Collection<int, KitMaterial>
     */
    #[ORM\OneToMany(targetEntity: KitMaterial::class, mappedBy: 'kit', orphanRemoval: true)]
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

    public function getLaborTime(): ?float
    {
        return $this->laborTime;
    }

    public function setLaborTime(float $laborTime): static
    {
        $this->laborTime = round($laborTime, 1);

        return $this;
    }

    public function getMaterialCostPerArea(): float
    {
        return $this->calculateForArea(1.0, null)['material_total'];
    }

    public function hasValidMaterialOwnership(): bool
    {
        $user = $this->user;
        if (null === $user) {
            return false;
        }

        foreach ($this->kitMaterials as $kitMaterial) {
            $material = $kitMaterial->getMaterial();
            if (null === $material || $user !== $material->getUser()) {
                return false;
            }
        }

        return true;
    }

    public function getLaborCostPerArea(float $hourlyRate): float
    {
        return $this->calculateForArea(1.0, $hourlyRate)['labor_total']
            ?? throw new \LogicException('A configured hourly rate must produce a labor cost.');
    }

    /**
     * @return array{
     *     area: float,
     *     materials: list<array{material: Material, quantity: float, unit_price: float, total: float}>,
     *     material_total: float,
     *     labor_hours: ?float,
     *     labor_total: ?float,
     *     total: ?float
     * }
     */
    public function calculateForMeasurement(Measurement $measurement, ?float $hourlyRate): array
    {
        if (!in_array($measurement->getSurfaceCategory(), [Measurement::CATEGORY_VERTICAL, Measurement::CATEGORY_HORIZONTAL], true)) {
            throw new \InvalidArgumentException('Kits can only be calculated for area-based measurements.');
        }

        return $this->calculateForArea($measurement->getCalculatedArea(), $hourlyRate);
    }

    /**
     * @return array{
     *     area: float,
     *     materials: list<array{material: Material, quantity: float, unit_price: float, total: float}>,
     *     material_total: float,
     *     labor_hours: ?float,
     *     labor_total: ?float,
     *     total: ?float
     * }
     */
    private function calculateForArea(float $area, ?float $hourlyRate): array
    {
        if (!is_finite($area) || $area <= 0) {
            throw new \InvalidArgumentException('The measured area must be greater than zero.');
        }

        if (null !== $hourlyRate && (!is_finite($hourlyRate) || $hourlyRate < 0)) {
            throw new \InvalidArgumentException('The hourly rate must be zero or greater.');
        }

        if (null !== $hourlyRate && null === $this->laborTime) {
            throw new \LogicException('A kit must have a labor time to calculate its cost.');
        }

        $materials = [];
        $materialTotal = 0.0;
        foreach ($this->kitMaterials as $kitMaterial) {
            $material = $kitMaterial->getMaterial();
            $quantity = $kitMaterial->getQuantity();
            $unitPrice = $material?->getUnitPrice();

            if (null === $material || null === $quantity || null === $unitPrice) {
                throw new \LogicException('A kit must have complete material data to calculate its cost.');
            }

            if ($this->user !== $material->getUser()) {
                throw new \LogicException('A kit can only include materials from its own artisan catalog.');
            }

            $materialQuantity = $area * $quantity;
            $lineTotal = round($materialQuantity * (float) $unitPrice, 2);
            $materials[] = [
                'material' => $material,
                'quantity' => $materialQuantity,
                'unit_price' => (float) $unitPrice,
                'total' => $lineTotal,
            ];
            $materialTotal += $lineTotal;
        }

        $laborHours = null === $hourlyRate ? null : $area * $this->laborTime;
        $laborTotal = null === $laborHours ? null : round($laborHours * $hourlyRate, 2);

        return [
            'area' => $area,
            'materials' => $materials,
            'material_total' => round($materialTotal, 2),
            'labor_hours' => $laborHours,
            'labor_total' => $laborTotal,
            'total' => null === $laborTotal ? null : round($materialTotal + $laborTotal, 2),
        ];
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
            $kitMaterial->setKit($this);
        }

        return $this;
    }

    public function removeKitMaterial(KitMaterial $kitMaterial): static
    {
        if ($this->kitMaterials->removeElement($kitMaterial)) {
            if ($kitMaterial->getKit() === $this) {
                $kitMaterial->setKit(null);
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

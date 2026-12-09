<?php

namespace App\Entity;

use App\Repository\KitMaterialRepository;
use App\Service\UnitCatalog;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: KitMaterialRepository::class)]
class KitMaterial
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'kitMaterials')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Sélectionnez un kit.')]
    private ?Kit $kit = null;

    #[ORM\ManyToOne(inversedBy: 'kitMaterials')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Sélectionnez un matériau.')]
    private ?Material $material = null;

    #[ORM\Column]
    #[Assert\Positive(message: 'La quantité par m² doit être supérieure à zéro.')]
    #[Assert\LessThanOrEqual(
        value: 9999.9,
        message: 'La quantité par m² ne peut pas dépasser 9999,9.',
    )]
    private ?float $quantity = null;

    #[Assert\Callback]
    public function validateMaterialOwnership(ExecutionContextInterface $context): void
    {
        $kitUserId = $this->kit?->getUser()?->getId();
        $materialUserId = $this->material?->getUser()?->getId();

        if (null !== $kitUserId && null !== $materialUserId && $kitUserId !== $materialUserId) {
            $context->buildViolation('Un kit ne peut contenir que des matériaux de son propre artisan.')
                ->atPath('material')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function __toString(): string
    {
        return sprintf(
            '%s : %s %s/m²',
            $this->material?->getName() ?? 'Matériau',
            $this->quantity ?? 0,
            UnitCatalog::symbol($this->material?->getUnit(), 'metric'),
        );
    }

    public function getKit(): ?Kit
    {
        return $this->kit;
    }

    public function setKit(?Kit $kit): static
    {
        $this->kit = $kit;

        return $this;
    }

    public function getMaterial(): ?Material
    {
        return $this->material;
    }

    public function setMaterial(?Material $material): static
    {
        $this->material = $material;

        return $this;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    public function setQuantity(float $quantity): static
    {
        $this->quantity = round($quantity, 1);

        return $this;
    }
}

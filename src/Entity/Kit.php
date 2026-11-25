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

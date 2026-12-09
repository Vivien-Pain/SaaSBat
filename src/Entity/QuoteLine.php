<?php

namespace App\Entity;

use App\Repository\QuoteLineRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: QuoteLineRepository::class)]
class QuoteLine
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'quoteLines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Quote $quote = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Kit $kit = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Measurement $measurement = null;

    #[ORM\Column(length: 255)]
    private ?string $clientLabel = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    #[Assert\Positive]
    private ?string $quantity = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    #[Assert\PositiveOrZero]
    private ?string $unitPrice = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\PositiveOrZero]
    private ?string $totalPrice = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\Range(min: 0, max: 100)]
    private ?string $vatRate = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\PositiveOrZero]
    private ?string $vatAmount = null;

    #[ORM\Column(type: Types::JSON)]
    private array $materialsSnapshot = [];

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 4)]
    #[Assert\PositiveOrZero]
    private ?string $laborHours = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\PositiveOrZero]
    private ?string $laborCost = null;

    public function getTotalTtc(): ?float
    {
        if (null === $this->totalPrice || null === $this->vatAmount) {
            return null;
        }

        return round((float) $this->totalPrice + (float) $this->vatAmount, 2);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQuote(): ?Quote
    {
        return $this->quote;
    }

    public function setQuote(?Quote $quote): static
    {
        $this->quote = $quote;

        return $this;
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

    public function getMeasurement(): ?Measurement
    {
        return $this->measurement;
    }

    public function setMeasurement(?Measurement $measurement): static
    {
        $this->measurement = $measurement;

        return $this;
    }

    public function getClientLabel(): ?string
    {
        return $this->clientLabel;
    }

    public function setClientLabel(string $clientLabel): static
    {
        $this->clientLabel = $clientLabel;

        return $this;
    }

    public function getQuantity(): ?string
    {
        return $this->quantity;
    }

    public function setQuantity(string $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnitPrice(): ?string
    {
        return $this->unitPrice;
    }

    public function setUnitPrice(string $unitPrice): static
    {
        $this->unitPrice = $unitPrice;

        return $this;
    }

    public function getTotalPrice(): ?string
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(string $totalPrice): static
    {
        $this->totalPrice = $totalPrice;

        return $this;
    }

    public function getVatRate(): ?string
    {
        return $this->vatRate;
    }

    public function setVatRate(string $vatRate): static
    {
        $this->vatRate = $vatRate;

        return $this;
    }

    public function getVatAmount(): ?string
    {
        return $this->vatAmount;
    }

    public function setVatAmount(string $vatAmount): static
    {
        $this->vatAmount = $vatAmount;

        return $this;
    }

    public function getMaterialsSnapshot(): array
    {
        return $this->materialsSnapshot;
    }

    public function setMaterialsSnapshot(array $materialsSnapshot): static
    {
        $this->materialsSnapshot = $materialsSnapshot;

        return $this;
    }

    public function getLaborHours(): ?string
    {
        return $this->laborHours;
    }

    public function setLaborHours(string $laborHours): static
    {
        $this->laborHours = $laborHours;

        return $this;
    }

    public function getLaborCost(): ?string
    {
        return $this->laborCost;
    }

    public function setLaborCost(string $laborCost): static
    {
        $this->laborCost = $laborCost;

        return $this;
    }
}

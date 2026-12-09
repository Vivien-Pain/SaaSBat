<?php

namespace App\Entity;

use App\Repository\QuoteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: QuoteRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_QUOTE_REFERENCE', fields: ['reference'])]
class Quote
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * @var Collection<int, QuoteLine>
     */
    #[ORM\OneToMany(targetEntity: QuoteLine::class, mappedBy: 'quote', orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $quoteLines;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Project $project = null;

    #[ORM\Column(length: 64)]
    #[Assert\NotBlank]
    private ?string $reference = null;

    #[ORM\Column(length: 20)]
    #[Assert\Choice(choices: ['draft', 'sent'])]
    private ?string $status = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\PositiveOrZero]
    private ?string $totalHt = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 12, scale: 2)]
    #[Assert\PositiveOrZero]
    private ?string $totalTtc = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    public function __construct()
    {
        $this->quoteLines = new ArrayCollection();
        $this->reference = 'DEV-'.strtoupper(bin2hex(random_bytes(6)));
        $this->status = 'draft';
        $this->totalHt = '0.00';
        $this->totalTtc = '0.00';
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Collection<int, QuoteLine>
     */
    public function getQuoteLines(): Collection
    {
        return $this->quoteLines;
    }

    public function addQuoteLine(QuoteLine $quoteLine): static
    {
        if (!$this->quoteLines->contains($quoteLine)) {
            $this->quoteLines->add($quoteLine);
            $quoteLine->setQuote($this);
        }

        return $this;
    }

    public function removeQuoteLine(QuoteLine $quoteLine): static
    {
        if ($this->quoteLines->removeElement($quoteLine)) {
            // set the owning side to null (unless already changed)
            if ($quoteLine->getQuote() === $this) {
                $quoteLine->setQuote(null);
            }
        }

        return $this;
    }

    public function isDraft(): bool
    {
        return 'draft' === $this->status;
    }

    public function markAsSent(): void
    {
        if (!$this->isDraft()) {
            throw new \LogicException('Only a draft quote can be marked as sent.');
        }

        $this->status = 'sent';
    }

    public function recalculateTotals(): void
    {
        $totalHt = 0.0;
        $totalTtc = 0.0;

        foreach ($this->quoteLines as $quoteLine) {
            if (null === $quoteLine->getTotalPrice() || null === $quoteLine->getVatAmount()) {
                throw new \LogicException('A quote line must have calculated totals.');
            }

            $lineHt = (float) $quoteLine->getTotalPrice();
            $totalHt += $lineHt;
            $totalTtc += $lineHt + (float) $quoteLine->getVatAmount();
        }

        $this->totalHt = number_format(round($totalHt, 2), 2, '.', '');
        $this->totalTtc = number_format(round($totalTtc, 2), 2, '.', '');
    }

    public function getTotalVat(): float
    {
        return round((float) $this->totalTtc - (float) $this->totalHt, 2);
    }

    public function getProject(): ?Project
    {
        return $this->project;
    }

    public function setProject(?Project $project): static
    {
        $this->project = $project;

        return $this;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(string $reference): static
    {
        $this->reference = $reference;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTotalHt(): ?string
    {
        return $this->totalHt;
    }

    public function setTotalHt(string $totalHt): static
    {
        $this->totalHt = $totalHt;

        return $this;
    }

    public function getTotalTtc(): ?string
    {
        return $this->totalTtc;
    }

    public function setTotalTtc(string $totalTtc): static
    {
        $this->totalTtc = $totalTtc;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}

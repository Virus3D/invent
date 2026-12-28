<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BalanceType;
use App\Repository\BalanceHistoryRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BalanceHistoryRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: 'balance_history')]
#[ORM\Index(columns: ['inventory_item_id', 'changed_at'], name: 'idx_bh_item_date')]
class BalanceHistory
{
    #[ORM\Column]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    private ?int $id = null;

    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: InventoryItem::class, inversedBy: 'balanceHistories')]
    private ?InventoryItem $inventoryItem = null;

    #[ORM\Column(type: 'string', length: 20, enumType: BalanceType::class)]
    private ?BalanceType $previousBalanceType = null;

    #[ORM\Column(type: 'string', length: 20, enumType: BalanceType::class)]
    private ?BalanceType $newBalanceType = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $reason = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $changedBy = null;

    #[ORM\Column]
    private ?DateTimeImmutable $changedAt = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]

    /**
     * @var array<string, mixed>|null
     */
    private ?array $additionalData = null;

    public function __construct()
    {
        $this->changedAt = new DateTimeImmutable();
    }// end __construct()

    public function getId(): ?int
    {
        return $this->id;
    }// end getId()

    public function getInventoryItem(): ?InventoryItem
    {
        return $this->inventoryItem;
    }// end getInventoryItem()

    public function setInventoryItem(?InventoryItem $inventoryItem): static
    {
        $this->inventoryItem = $inventoryItem;

        return $this;
    }// end setInventoryItem()

    public function getPreviousBalanceType(): ?BalanceType
    {
        return $this->previousBalanceType;
    }// end getPreviousBalanceType()

    public function setPreviousBalanceType(BalanceType $previousBalanceType): static
    {
        $this->previousBalanceType = $previousBalanceType;

        return $this;
    }// end setPreviousBalanceType()

    public function getNewBalanceType(): ?BalanceType
    {
        return $this->newBalanceType;
    }// end getNewBalanceType()

    public function setNewBalanceType(BalanceType $newBalanceType): static
    {
        $this->newBalanceType = $newBalanceType;

        return $this;
    }// end setNewBalanceType()

    public function getReason(): ?string
    {
        return $this->reason;
    }// end getReason()

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }// end setReason()

    public function getChangedBy(): ?string
    {
        return $this->changedBy;
    }// end getChangedBy()

    public function setChangedBy(?string $changedBy): static
    {
        $this->changedBy = $changedBy;

        return $this;
    }// end setChangedBy()

    public function getChangedAt(): ?DateTimeImmutable
    {
        return $this->changedAt;
    }// end getChangedAt()

    public function setChangedAt(DateTimeImmutable $changedAt): static
    {
        $this->changedAt = $changedAt;

        return $this;
    }// end setChangedAt()

    /**
     * @return array<string, mixed>|null
     */
    public function getAdditionalData(): ?array
    {
        return $this->additionalData;
    }// end getAdditionalData()

    public function setAdditionalData(?array $additionalData): static
    {
        $this->additionalData = $additionalData;

        return $this;
    }// end setAdditionalData()

    public function getChangeType(): string
    {
        if (null === $this->previousBalanceType || null === $this->newBalanceType) {
            return 'Изменение статуса баланса';
        }

        if ($this->previousBalanceType->isOnBalance() && $this->newBalanceType->isOffBalance()) {
            return 'Перемещено за баланс';
        }

        if ($this->previousBalanceType->isOffBalance() && $this->newBalanceType->isOnBalance()) {
            return 'Возвращено на баланс';
        }

        return 'Изменение статуса баланса';
    }// end getChangeType()

    public function getChangeIcon(): string
    {
        if (null === $this->previousBalanceType || null === $this->newBalanceType) {
            return 'fa-exchange-alt';
        }

        if ($this->previousBalanceType->isOnBalance() && $this->newBalanceType->isOffBalance()) {
            // С баланса за баланс.
            return 'fa-arrow-right';
        }

        if ($this->previousBalanceType->isOffBalance() && $this->newBalanceType->isOnBalance()) {
            // С забаланса на баланс.
            return 'fa-arrow-left';
        }

        return 'fa-exchange-alt';
    }// end getChangeIcon()

    public function getChangeColor(): string
    {
        if (null === $this->previousBalanceType || null === $this->newBalanceType) {
            return 'info';
        }

        if ($this->previousBalanceType->isOnBalance() && $this->newBalanceType->isOffBalance()) {
            return 'warning';
        } elseif ($this->previousBalanceType->isOffBalance() && $this->newBalanceType->isOnBalance()) {
            return 'success';
        }

        return 'info';
    }// end getChangeColor()
}// end class

<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LocationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

use function sprintf;

#[ORM\Index(columns: ['inventory_number'], name: 'idx_item_inv_num')]
#[ORM\Index(columns: ['category', 'balance_type'], name: 'idx_item_cat_bal')]
#[ORM\Index(columns: ['status'], name: 'idx_item_status')]
#[ORM\Entity(repositoryClass: LocationRepository::class)]
class Location
{
    #[ORM\Column]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    private ?int $id = null;

    #[Assert\Length(max: 100)]
    #[Assert\NotBlank]
    #[ORM\Column(length: 100)]
    private ?string $name = null;

    #[Assert\Length(max: 10)]
    #[Assert\NotBlank]
    #[ORM\Column(length: 10)]
    private ?string $roomNumber = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\OneToMany(mappedBy: 'location', targetEntity: InventoryItem::class)]
    private Collection $inventoryItems;

    #[ORM\OneToMany(mappedBy: 'toLocation', targetEntity: MovementLog::class)]
    private Collection $movementLogs;

    #[ORM\OneToMany(mappedBy: 'location', targetEntity: Material::class)]
    private Collection $materials;

    #[ORM\OneToMany(mappedBy: 'location', targetEntity: SoftwareLicense::class)]
    private Collection $softwareLicenses;

    #[ORM\OneToMany(mappedBy: 'targetLocation', targetEntity: MaterialConsumption::class)]
    private Collection $materialConsumptions;

    #[ORM\OneToMany(mappedBy: 'location', targetEntity: Furniture::class)]
    private Collection $furnitures;

    public function __construct()
    {
        $this->inventoryItems       = new ArrayCollection();
        $this->movementLogs         = new ArrayCollection();
        $this->materials            = new ArrayCollection();
        $this->softwareLicenses     = new ArrayCollection();
        $this->materialConsumptions = new ArrayCollection();
        $this->furnitures           = new ArrayCollection();
    }// end __construct()

    /**
     * Get the ID of the location.
     */
    public function getId(): ?int
    {
        return $this->id;
    }// end getId()

    /**
     * Get the name for the location.
     */
    public function getName(): ?string
    {
        return $this->name;
    }// end getName()

    /**
     * Set the name for the location.
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }// end setName()

    /**
     * Get the room number for the location.
     */
    public function getRoomNumber(): ?string
    {
        return $this->roomNumber;
    }// end getRoomNumber()

    /**
     * Set the room number for the location.
     */
    public function setRoomNumber(string $roomNumber): static
    {
        $this->roomNumber = $roomNumber;

        return $this;
    }// end setRoomNumber()

    /**
     * Get the description for the location.
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }// end getDescription()

    /**
     * Set the description for the location.
     */
    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }// end setDescription()

    /**
     * Get all inventory items associated with this location.
     *
     * @return Collection<int, InventoryItem>
     */
    public function getInventoryItems(): Collection
    {
        return $this->inventoryItems;
    }// end getInventoryItems()

    /**
     * Get all movement logs associated with this location.
     *
     * @return Collection<int, MovementLog>
     */
    public function getMovementLogs(): Collection
    {
        return $this->movementLogs;
    }// end getMovementLogs()

    /**
     * Get all licenses associated with this location.
     *
     * @return Collection<int, SoftwareLicense>
     */
    public function getSoftwareLicenses(): Collection
    {
        return $this->softwareLicenses;
    }// end getSoftwareLicenses()

    /**
     * Get all materials associated with this location.
     *
     * @return Collection<int, Material>
     */
    public function getMaterials(): Collection
    {
        return $this->materials;
    }// end getMaterials()

    /**
     * Get all getMaterial consumptions associated with this location.
     *
     * @return Collection<int, MaterialConsumption>
     */
    public function getMaterialConsumptions(): Collection
    {
        return $this->materialConsumptions;
    }// end getMaterialConsumptions()

    /**
     * Get all furniture associated with this location.
     *
     * @return Collection<int, Furniture>
     */
    public function getFurnitures(): Collection
    {
        return $this->furnitures;
    }// end getFurnitures()

    /**
     * Открепить все связанные сущности перед удалением.
     */
    #[ORM\PreRemove]
    public function detachRelations(): void
    {
        foreach ($this->inventoryItems as $item) {
            $item->setLocation(null);
        }

        foreach ($this->furnitures as $item) {
            $item->setLocation(null);
        }

        foreach ($this->materials as $item) {
            $item->setLocation(null);
        }

        foreach ($this->softwareLicenses as $item) {
            $item->setLocation(null);
        }

        foreach ($this->materialConsumptions as $item) {
            $item->setLocation(null);
        }
    }// end detachRelations()

    /**
     * Returns the string representation of the location.
     */
    public function __toString(): string
    {
        return sprintf('%s (каб. %s)', $this->name, $this->roomNumber);
    }// end __toString()
}// end class

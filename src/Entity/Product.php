<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[UniqueEntity(fields: ['name'], message: 'A product with this name already exists.')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['export'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['export'])]
    private ?string $name = null;

    #[ORM\Column]
    #[Groups(['export'])]
    private ?int $stockCount = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['export'])]
    private ?int $minStockThreshold = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['export'])]
    private ?int $maxTargetStock = null;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[Groups(['export'])]
    private ?Category $category = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $lowStockAlertDismissed = false;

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

    public function getStockCount(): ?int
    {
        return $this->stockCount;
    }

    public function setStockCount(int $stockCount): static
    {
        $this->stockCount = $stockCount;

        return $this;
    }

    public function getMinStockThreshold(): ?int
    {
        return $this->minStockThreshold;
    }

    public function setMinStockThreshold(?int $minStockThreshold): static
    {
        $this->minStockThreshold = $minStockThreshold;

        return $this;
    }

    public function getMaxTargetStock(): ?int
    {
        return $this->maxTargetStock;
    }

    public function setMaxTargetStock(?int $maxTargetStock): static
    {
        $this->maxTargetStock = $maxTargetStock;

        return $this;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(?Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function isLowStockAlertDismissed(): bool
    {
        return $this->lowStockAlertDismissed;
    }

    public function setLowStockAlertDismissed(bool $lowStockAlertDismissed): static
    {
        $this->lowStockAlertDismissed = $lowStockAlertDismissed;

        return $this;
    }
}

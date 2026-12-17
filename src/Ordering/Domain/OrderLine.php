<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Dish;
use App\Shared\Domain\Money;

/**
 * Ligne de commande : un plat, une quantité, un prix unitaire (annexe D).
 * Le nom du plat est recopié pour que la commande reste lisible si la carte change.
 * Mapping Doctrine : Ordering/Infrastructure/Persistence/Mapping/OrderLine.orm.xml.
 */
class OrderLine
{
    private ?int $id = null;
    private Order $order;
    private Dish $dish;
    private string $dishName;
    private int $quantity;
    /** Prix unitaire au moment de la commande. */
    private Money $unitPrice;

    public function __construct(Order $order, Dish $dish, int $quantity, Money $unitPrice)
    {
        if ($quantity < 1) {
            throw new \DomainException('Une ligne avec zéro plat, ça n\'existe pas.');
        }
        $this->order = $order;
        $this->dish = $dish;
        $this->dishName = $dish->getName();
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    public function getDish(): Dish
    {
        return $this->dish;
    }

    public function getDishName(): string
    {
        return $this->dishName;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function getAmount(): Money
    {
        return $this->unitPrice->times($this->quantity);
    }
}

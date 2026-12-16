<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Product;

/**
 * Ligne de commande : un produit, une quantité, un prix unitaire (annexe D).
 * Le nom du produit est recopié pour que la commande reste lisible si la carte change.
 * Mapping Doctrine : Ordering/Infrastructure/Persistence/Mapping/OrderLine.orm.xml.
 */
class OrderLine
{
    private ?int $id = null;
    private Order $order;
    private Product $product;
    private string $productName;
    private int $quantity;
    /** Prix unitaire en centimes au moment de la commande. */
    private int $unitPrice;

    public function __construct(Order $order, Product $product, int $quantity, int $unitPrice)
    {
        if ($quantity < 1) {
            throw new \DomainException('Une ligne avec zéro produit, ça n\'existe pas.');
        }
        $this->order = $order;
        $this->product = $product;
        $this->productName = $product->getName();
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

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPrice(): int
    {
        return $this->unitPrice;
    }

    public function getLineTotal(): int
    {
        return $this->quantity * $this->unitPrice;
    }
}

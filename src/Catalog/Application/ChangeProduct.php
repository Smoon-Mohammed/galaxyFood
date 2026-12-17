<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use App\Shared\Domain\Money;

/** Cas d'usage « Modifier un produit » : un nouveau prix ne touche pas les commandes passées (C 3.2). */
final class ChangeProduct
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function __invoke(Product $product, ProductData $data): void
    {
        $product->rename((string) $data->name);
        $product->describe((string) $data->description);
        $product->changePrice(Money::fromCents((int) $data->price));
        $product->moveTo($data->section ?? MenuSection::Main);
        $this->products->save($product);
    }
}

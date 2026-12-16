<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;

/** Cas d'usage « Masquer / proposer un produit » (rupture, annexe B). */
final class ToggleProductAvailability
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function __invoke(Product $product): void
    {
        $product->isAvailable() ? $product->hide() : $product->show();
        $this->products->save($product);
    }
}

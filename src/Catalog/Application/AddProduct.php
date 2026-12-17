<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use App\Catalog\Domain\Restaurant;
use App\Shared\Domain\Money;

/** Cas d'usage « Ajouter un produit à ma carte ». */
final class AddProduct
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function __invoke(Restaurant $restaurant, ProductData $data): Product
    {
        $product = new Product($restaurant, (string) $data->name, Money::fromCents((int) $data->price), $data->section ?? MenuSection::Main, (string) $data->description);
        $this->products->save($product);

        return $product;
    }
}

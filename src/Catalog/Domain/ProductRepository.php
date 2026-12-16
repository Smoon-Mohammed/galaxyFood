<?php

namespace App\Catalog\Domain;

/** Port : retrouver et enregistrer des produits de la carte. */
interface ProductRepository
{
    public function save(Product $product): void;

    /**
     * @param list<int> $ids
     *
     * @return list<Product>
     */
    public function ofIds(array $ids): array;
}

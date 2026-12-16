<?php

namespace App\Ordering\Application;

use App\Identity\Domain\User;
use App\Ordering\Domain\CartRepository;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRefused;
use App\Ordering\Domain\OrderRepository;

/**
 * Cas d'usage « Passer commande » : transforme le panier en commande puis le vide.
 * Il orchestre ; les règles (restaurant ouvert, minimum, produits disponibles…) sont dans Order::place().
 */
final class PlaceOrder
{
    public function __construct(
        private readonly ViewCart $viewCart,
        private readonly CartRepository $carts,
        private readonly OrderRepository $orders,
    ) {
    }

    /** @throws OrderRefused */
    public function __invoke(User $customer): Order
    {
        $cart = ($this->viewCart)();
        if ($cart->isEmpty()) {
            throw OrderRefused::emptyCart();
        }

        $order = Order::place($customer, $cart->restaurant, $cart->items);
        $this->orders->save($order);

        $emptied = $this->carts->get();
        $emptied->clear();
        $this->carts->save($emptied);

        return $order;
    }
}

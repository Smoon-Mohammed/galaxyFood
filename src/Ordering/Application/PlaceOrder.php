<?php

namespace App\Ordering\Application;

use App\Identity\Domain\User;
use App\Ordering\Domain\CartRepository;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRefused;
use App\Ordering\Domain\OrderRepository;
use App\Promotion\Domain\PromoCodeRefused;
use App\Promotion\Domain\PromoCodeUse;
use App\Promotion\Domain\PromoCodeUseRepository;
use App\Shared\Application\Transaction;

/**
 * Cas d'usage « Passer commande » : transforme le panier en commande puis le vide.
 * Il orchestre ; les règles (restaurant ouvert, minimum, plats disponibles…) sont dans Order::place().
 */
final class PlaceOrder
{
    public function __construct(
        private readonly ViewCart $viewCart,
        private readonly CartRepository $carts,
        private readonly OrderRepository $orders,
        private readonly PromoCodeUseRepository $uses,
        private readonly Transaction $transaction,
    ) {
    }

    /** @throws OrderRefused|PromoCodeRefused */
    public function __invoke(User $customer): Order
    {
        $cart = ($this->viewCart)();
        if ($cart->isEmpty()) {
            throw OrderRefused::emptyCart();
        }

        $code = $cart->promotion?->getCode();
        if (null !== $code && $this->uses->hasUsed((int) $customer->getId(), $code)) {
            throw PromoCodeRefused::alreadyUsed($code);
        }

        $order = Order::place($customer, $cart->restaurant, $cart->items, $cart->promotion);
        // La commande et l'utilisation du code sont enregistrées ensemble, ou pas du tout.
        $this->transaction->run(function () use ($order, $customer, $code): void {
            $this->orders->save($order);
            if (null !== $code) {
                $this->uses->save(new PromoCodeUse($code, (int) $customer->getId(), (int) $order->getId()));
            }
        });

        $emptied = $this->carts->get();
        $emptied->clear();
        $this->carts->save($emptied);

        return $order;
    }
}

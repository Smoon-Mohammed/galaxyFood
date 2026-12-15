<?php

namespace App\Ordering;

use App\Entity\Order;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Cas d'usage « Passer commande » : transforme le panier en commande puis le vide.
 */
final class PlaceOrder
{
    public function __construct(
        private readonly CartStorage $cartStorage,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** @throws OrderRefused */
    public function __invoke(User $customer): Order
    {
        $cart = $this->cartStorage->get();
        $restaurant = $this->cartStorage->getRestaurant($cart);
        if (null === $restaurant || $cart->isEmpty()) {
            throw OrderRefused::emptyCart();
        }

        $order = Order::place($customer, $restaurant, $this->cartStorage->getItems($cart));

        $this->em->persist($order);
        $this->em->flush();

        $cart->clear();
        $this->cartStorage->save($cart);

        return $order;
    }
}

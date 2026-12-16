<?php

namespace App\Ordering\Infrastructure\Session;

use App\Ordering\Domain\Cart;
use App\Ordering\Domain\CartRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/** Adaptateur du port CartRepository : le panier vit dans la session, rien n'est écrit en base. */
final class SessionCartRepository implements CartRepository
{
    private const SESSION_KEY = 'foodgalaxy_cart';

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function get(): Cart
    {
        return Cart::fromArray($this->requestStack->getSession()->get(self::SESSION_KEY, []));
    }

    public function save(Cart $cart): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart->toArray());
    }
}

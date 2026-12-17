<?php

namespace App\Ordering\Infrastructure\Session;

use App\Ordering\Domain\Cart;
use App\Ordering\Domain\CartRepository;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Où vit le panier selon le canal. Sur le site : dans la session. Dans l'application mobile : sur le téléphone,
 * qui l'envoie en entier à chaque fois ; il ne dure ici que le temps de la requête.
 * C'est la seule différence entre les deux canaux : les cas d'usage et les règles sont les mêmes (R15).
 */
#[AsAlias(CartRepository::class)]
final class CartRepositoryByChannel implements CartRepository
{
    private const ATTRIBUTE = '_mobile_cart';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly SessionCartRepository $site,
    ) {
    }

    public function get(): Cart
    {
        return $this->isMobile()
            ? $this->requestStack->getMainRequest()->attributes->get(self::ATTRIBUTE) ?? new Cart()
            : $this->site->get();
    }

    public function save(Cart $cart): void
    {
        $this->isMobile()
            ? $this->requestStack->getMainRequest()->attributes->set(self::ATTRIBUTE, $cart)
            : $this->site->save($cart);
    }

    private function isMobile(): bool
    {
        return str_starts_with($this->requestStack->getMainRequest()?->attributes->getString('_route') ?? '', 'api_');
    }
}

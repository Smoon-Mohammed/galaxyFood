<?php

namespace App\Catalog\Infrastructure\Security;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * Le restaurant du restaurateur connecté. Sert à tous les écrans de l'espace restaurant,
 * qu'ils viennent du catalogue (carte) ou de la commande (commandes reçues).
 */
final class CurrentRestaurant
{
    public function __construct(private readonly Security $security)
    {
    }

    public function get(): Restaurant
    {
        $user = $this->security->getUser();
        $restaurant = $user instanceof User ? $user->getRestaurant() : null;
        if (null === $restaurant) {
            throw new AccessDeniedException("Aucun restaurant n'est rattaché à ce compte.");
        }

        return $restaurant;
    }

    /** La pizzeria ne voit pas ce que vend le japonais d'à côté (annexe B) : 404, pas 403. */
    public function denyUnlessMine(Restaurant $restaurant): void
    {
        if ($restaurant !== $this->get()) {
            throw new NotFoundHttpException();
        }
    }
}

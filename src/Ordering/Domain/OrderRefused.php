<?php

namespace App\Ordering\Domain;

use App\Shared\Domain\Money;

/**
 * Une règle métier empêche de passer la commande. Le message est montré au client.
 */
final class OrderRefused extends \DomainException
{
    public static function emptyCart(): self
    {
        return new self('Votre panier est vide.');
    }

    public static function restaurantClosed(string $restaurant): self
    {
        return new self(sprintf('%s est fermé pour le moment : la commande ne peut pas être passée.', $restaurant));
    }

    public static function dishUnavailable(string $dish): self
    {
        return new self(sprintf("« %s » n'est plus disponible. Retirez-le de votre panier.", $dish));
    }

    public static function dishFromAnotherRestaurant(string $dish): self
    {
        return new self(sprintf("« %s » n'appartient pas à ce restaurant : un panier ne contient qu'un seul restaurant.", $dish));
    }

    public static function invalidQuantity(string $dish): self
    {
        return new self(sprintf('La quantité de « %s » doit être d\'au moins 1.', $dish));
    }

    public static function belowMinimum(Money $minimum, Money $dishesAmount): self
    {
        return new self(sprintf(
            'Le minimum de commande de ce restaurant est de %s (votre panier : %s).',
            $minimum->format(),
            $dishesAmount->format(),
        ));
    }

    public static function notACustomer(): self
    {
        return new self('Seul un compte client peut passer commande.');
    }
}

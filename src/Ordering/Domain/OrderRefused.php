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

    public static function productUnavailable(string $product): self
    {
        return new self(sprintf("« %s » n'est plus disponible. Retirez-le de votre panier.", $product));
    }

    public static function productFromAnotherRestaurant(string $product): self
    {
        return new self(sprintf("« %s » n'appartient pas à ce restaurant : un panier ne contient qu'un seul restaurant.", $product));
    }

    public static function invalidQuantity(string $product): self
    {
        return new self(sprintf('La quantité de « %s » doit être d\'au moins 1.', $product));
    }

    public static function belowMinimum(int $minimum, int $productsAmount): self
    {
        return new self(sprintf(
            'Le minimum de commande de ce restaurant est de %s (votre panier : %s).',
            Money::format($minimum),
            Money::format($productsAmount),
        ));
    }

    public static function notACustomer(): self
    {
        return new self('Seul un compte client peut passer commande.');
    }
}

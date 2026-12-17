<?php

namespace App\Tests\Unit;

use App\Ordering\Domain\Cart;
use App\Ordering\Domain\CartBelongsToAnotherRestaurant;
use PHPUnit\Framework\TestCase;

final class CartTest extends TestCase
{
    public function testAddingTheSameProductTwiceAddsTheQuantities(): void
    {
        $cart = new Cart();
        $cart->add(1, 10, 2);
        $cart->add(1, 10, 1);

        self::assertSame([10 => 3], $cart->getQuantities());
    }

    public function testACartOnlyHoldsOneRestaurant(): void
    {
        $cart = new Cart();
        $cart->add(1, 10);

        $this->expectException(CartBelongsToAnotherRestaurant::class);
        $cart->add(2, 20);
    }

    public function testSettingTheQuantityToZeroRemovesTheProduct(): void
    {
        $cart = new Cart();
        $cart->add(1, 10, 2);
        $cart->add(1, 11, 3);

        $cart->changeQuantity(11, 0);

        self::assertSame([10 => 2], $cart->getQuantities());
    }

    public function testAnEmptiedCartCanBeFilledFromAnotherRestaurant(): void
    {
        $cart = new Cart();
        $cart->add(1, 10);
        $cart->changeQuantity(10, 0);
        $cart->add(2, 20);

        self::assertSame(2, $cart->getRestaurantId());
    }

    public function testTheQuantityOfAProductIsCapped(): void
    {
        $cart = new Cart();
        $cart->add(1, 10, 40);
        $cart->add(1, 10, 40);
        $cart->add(1, 11);
        $cart->changeQuantity(11, \PHP_INT_MAX);

        self::assertSame([10 => Cart::MAX_QUANTITY, 11 => Cart::MAX_QUANTITY], $cart->getQuantities());
    }

    public function testTheCartSurvivesTheSession(): void
    {
        $cart = new Cart();
        $cart->add(1, 10, 2);

        $copy = Cart::fromArray($cart->toArray());

        self::assertSame(1, $copy->getRestaurantId());
        self::assertSame(2, $copy->countItems());
    }
}

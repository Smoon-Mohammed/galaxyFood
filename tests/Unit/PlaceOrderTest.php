<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\MenuSection;
use App\Ordering\Domain\Order;
use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Domain\OrderRefused;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

/**
 * Les règles de commande du mois 1 (annexes A à F).
 */
final class PlaceOrderTest extends TestCase
{
    private User $customer;
    private Restaurant $pizzeria;
    private Dish $margherita;
    private Dish $tiramisu;

    protected function setUp(): void
    {
        $this->customer = User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin');
        $this->pizzeria = new Restaurant('Pizzeria Bellecour', '1 place Bellecour, Lyon', 'Pizzeria', Money::fromCents(1500));
        $this->pizzeria->open();
        $this->margherita = new Dish($this->pizzeria, 'Margherita', Money::fromCents(1050), MenuSection::Main);
        $this->tiramisu = new Dish($this->pizzeria, 'Tiramisu', Money::fromCents(590), MenuSection::Dessert);
    }

    public function testTheDishesAmountIsTheSumOfQuantityTimesUnitPriceToTheCent(): void
    {
        $order = Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2], [$this->tiramisu, 1]]);

        self::assertSame(2 * 1050 + 590, $order->getDishesAmount()->cents());
        self::assertCount(2, $order->getLines());
    }

    public function testAClosedRestaurantCannotReceiveAnOrder(): void
    {
        $this->pizzeria->close();

        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2]]);
    }

    public function testAHiddenDishCannotBeOrdered(): void
    {
        $this->tiramisu->hide();

        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2], [$this->tiramisu, 1]]);
    }

    public function testAnOrderBelowTheRestaurantMinimumIsRefused(): void
    {
        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 1]]); // 10,50 € < 15 €
    }

    public function testAnOrderExactlyAtTheMinimumIsAccepted(): void
    {
        $sushi = new Restaurant('Sushi Saxe', '2 avenue de Saxe, Lyon', 'Japonais', Money::fromCents(1000));
        $sushi->open();
        $plateau = new Dish($sushi, 'Plateau', Money::fromCents(1000));

        self::assertSame(1000, Order::place($this->customer, $sushi, [[$plateau, 1]])->getDishesAmount()->cents());
    }

    public function testEachRestaurantHasItsOwnMinimum(): void
    {
        $sushi = new Restaurant('Sushi Saxe', '2 avenue de Saxe, Lyon', 'Japonais', Money::fromCents(1000));
        $sushi->open();
        $maki = new Dish($sushi, 'Maki', Money::fromCents(1050));

        // 10,50 € passe chez le japonais (10 €) mais pas à la pizzeria (15 €).
        self::assertSame(1050, Order::place($this->customer, $sushi, [[$maki, 1]])->getDishesAmount()->cents());
        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 1]]);
    }

    public function testAnOrderOnlyContainsDishesOfItsRestaurant(): void
    {
        $sushi = new Restaurant('Sushi Saxe', '2 avenue de Saxe, Lyon', 'Japonais', Money::fromCents(1000));
        $sushi->open();
        $maki = new Dish($sushi, 'Maki', Money::fromCents(800));

        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2], [$maki, 1]]);
    }

    public function testThePriceIsFrozenAtTheOrderDate(): void
    {
        $order = Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2]]);

        $this->margherita->changePrice(Money::fromCents(1200));

        self::assertSame(1050, $order->getLines()->first()->getUnitPrice()->cents());
        self::assertSame(2100, $order->getDishesAmount()->cents());
    }

    public function testALineWithZeroQuantityDoesNotExist(): void
    {
        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2], [$this->tiramisu, 0]]);
    }

    public function testAnEmptyCartCannotBeOrdered(): void
    {
        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, []);
    }

    public function testOnlyACustomerAccountCanOrder(): void
    {
        $restaurateur = User::restaurateur(Email::fromString('chef@example.com'), 'Marco', 'Rossi');

        $this->expectException(OrderRefused::class);
        Order::place($restaurateur, $this->pizzeria, [[$this->margherita, 2]]);
    }

    public function testACustomerOnlyOwnsTheirOrders(): void
    {
        $order = Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2]]);

        self::assertTrue($order->belongsTo($this->customer));
        self::assertFalse($order->belongsTo(User::customer(Email::fromString('tom@example.com'), 'Tom', 'Durand')));
    }
}

<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\MenuSection;
use App\Ordering\Domain\Order;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\OrderRefused;
use PHPUnit\Framework\TestCase;

/**
 * Les règles de commande du mois 1 (annexes A à F).
 */
final class PlaceOrderTest extends TestCase
{
    private User $customer;
    private Restaurant $pizzeria;
    private Product $margherita;
    private Product $tiramisu;

    protected function setUp(): void
    {
        $this->customer = User::customer('lea@example.com', 'Léa', 'Martin');
        $this->pizzeria = new Restaurant('Pizzeria Bellecour', '1 place Bellecour, Lyon', 'Pizzeria', 1500);
        $this->pizzeria->open();
        $this->margherita = new Product($this->pizzeria, 'Margherita', 1050, MenuSection::Main);
        $this->tiramisu = new Product($this->pizzeria, 'Tiramisu', 590, MenuSection::Dessert);
    }

    public function testTheTotalIsTheSumOfQuantityTimesUnitPriceToTheCent(): void
    {
        $order = Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2], [$this->tiramisu, 1]]);

        self::assertSame(2 * 1050 + 590, $order->getTotal());
        self::assertCount(2, $order->getLines());
    }

    public function testAClosedRestaurantCannotReceiveAnOrder(): void
    {
        $this->pizzeria->close();

        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2]]);
    }

    public function testAHiddenProductCannotBeOrdered(): void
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
        $sushi = new Restaurant('Sushi Saxe', '2 avenue de Saxe, Lyon', 'Japonais', 1000);
        $sushi->open();
        $plateau = new Product($sushi, 'Plateau', 1000);

        self::assertSame(1000, Order::place($this->customer, $sushi, [[$plateau, 1]])->getTotal());
    }

    public function testEachRestaurantHasItsOwnMinimum(): void
    {
        $sushi = new Restaurant('Sushi Saxe', '2 avenue de Saxe, Lyon', 'Japonais', 1000);
        $sushi->open();
        $maki = new Product($sushi, 'Maki', 1050);

        // 10,50 € passe chez le japonais (10 €) mais pas à la pizzeria (15 €).
        self::assertSame(1050, Order::place($this->customer, $sushi, [[$maki, 1]])->getTotal());
        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 1]]);
    }

    public function testAnOrderOnlyContainsProductsOfItsRestaurant(): void
    {
        $sushi = new Restaurant('Sushi Saxe', '2 avenue de Saxe, Lyon', 'Japonais', 1000);
        $sushi->open();
        $maki = new Product($sushi, 'Maki', 800);

        $this->expectException(OrderRefused::class);
        Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2], [$maki, 1]]);
    }

    public function testThePriceIsFrozenAtTheOrderDate(): void
    {
        $order = Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2]]);

        $this->margherita->changePrice(1200);

        self::assertSame(1050, $order->getLines()->first()->getUnitPrice());
        self::assertSame(2100, $order->getTotal());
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
        $restaurateur = User::restaurateur('chef@example.com', 'Marco', 'Rossi');

        $this->expectException(OrderRefused::class);
        Order::place($restaurateur, $this->pizzeria, [[$this->margherita, 2]]);
    }

    public function testACustomerOnlyOwnsTheirOrders(): void
    {
        $order = Order::place($this->customer, $this->pizzeria, [[$this->margherita, 2]]);

        self::assertTrue($order->belongsTo($this->customer));
        self::assertFalse($order->belongsTo(User::customer('tom@example.com', 'Tom', 'Durand')));
    }
}

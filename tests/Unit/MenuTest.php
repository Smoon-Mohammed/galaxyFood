<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use PHPUnit\Framework\TestCase;

final class MenuTest extends TestCase
{
    public function testAPriceMustBeGreaterThanZero(): void
    {
        $this->expectException(\DomainException::class);
        new Product(new Restaurant('Resto'), 'Eau', 0, MenuSection::Drink);
    }

    public function testANegativePriceChangeIsRefused(): void
    {
        $product = new Product(new Restaurant('Resto'), 'Eau', 200, MenuSection::Drink);

        $this->expectException(\DomainException::class);
        $product->changePrice(-100);
    }

    public function testThereAreExactlyFourSections(): void
    {
        self::assertSame(['Entrées', 'Plats', 'Desserts', 'Boissons'], array_map(fn (MenuSection $s) => $s->label(), MenuSection::cases()));
    }

    public function testAHiddenProductIsNotOnTheCustomerMenu(): void
    {
        $restaurant = new Restaurant('Resto');
        $salade = new Product($restaurant, 'Salade', 700, MenuSection::Starter);
        $tarte = new Product($restaurant, 'Tarte', 500, MenuSection::Dessert);
        $tarte->hide();

        $menu = $restaurant->getAvailableMenu();

        self::assertSame(['entree'], array_keys($menu));
        self::assertSame([$salade], $menu['entree']['products']);
    }

    public function testTheFullMenuShowsHiddenProductsInTheSectionOrder(): void
    {
        $restaurant = new Restaurant('Resto');
        new Product($restaurant, 'Coca', 300, MenuSection::Drink);
        $salade = new Product($restaurant, 'Salade', 700, MenuSection::Starter);
        $salade->hide();

        self::assertSame(['entree', 'boisson'], array_keys($restaurant->getFullMenu()));
    }

    public function testTheMenuFollowsTheSectionOrder(): void
    {
        $restaurant = new Restaurant('Resto');
        new Product($restaurant, 'Coca', 300, MenuSection::Drink);
        new Product($restaurant, 'Lasagnes', 1300, MenuSection::Main);
        new Product($restaurant, 'Bruschetta', 600, MenuSection::Starter);

        self::assertSame(['entree', 'plat', 'boisson'], array_keys($restaurant->getAvailableMenu()));
    }

    public function testARestaurantIsCreatedClosed(): void
    {
        self::assertFalse((new Restaurant('Resto'))->isOpen());
    }

    public function testOneRestaurateurManagesOneRestaurant(): void
    {
        $chef = User::restaurateur('chef@example.com', 'Marco', 'Rossi');
        $first = new Restaurant('Premier');
        $first->assignOwner($chef);

        self::assertTrue($first->isManagedBy($chef));
        $this->expectException(\DomainException::class);
        (new Restaurant('Second'))->assignOwner($chef);
    }

    public function testACustomerCannotManageARestaurant(): void
    {
        $this->expectException(\DomainException::class);
        (new Restaurant('Resto'))->assignOwner(User::customer('lea@example.com', 'Léa', 'Martin'));
    }

    public function testARestaurateurDoesNotManageAnotherRestaurant(): void
    {
        $marco = User::restaurateur('marco@example.com', 'Marco', 'Rossi');
        $yuki = User::restaurateur('yuki@example.com', 'Yuki', 'Tanaka');
        $pizzeria = new Restaurant('Pizzeria');
        $pizzeria->assignOwner($marco);

        self::assertFalse($pizzeria->isManagedBy($yuki));
    }
}

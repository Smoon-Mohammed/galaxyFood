<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\AccessToken;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Application\AddToCart;
use App\Ordering\Domain\CartBelongsToAnotherRestaurant;
use App\Ordering\Infrastructure\Session\CartRepositoryByChannel;
use App\Ordering\Infrastructure\Session\SessionCartRepository;
use App\Shared\Domain\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/** Mois 3 : l'application mobile suit exactement les règles du site (R15). */
final class MobileAppTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function channels(): iterable
    {
        yield 'site' => ['app_cart_add'];
        yield 'mobile' => ['api_order_place'];
    }

    #[DataProvider('channels')]
    public function testACartHoldsOneRestaurantOnEveryChannel(string $route): void
    {
        $carts = $this->carts($route);
        $addToCart = new AddToCart($carts);
        $addToCart($this->dish(1), 2);
        self::assertSame(2, $carts->get()->countItems());

        $this->expectException(CartBelongsToAnotherRestaurant::class);
        $addToCart($this->dish(2), 1);
    }

    public function testTheMobileCartDoesNotOutliveItsRequest(): void
    {
        (new AddToCart($this->carts('api_order_place')))($this->dish(1), 2);

        self::assertTrue($this->carts('api_order_place')->get()->isEmpty());
    }

    public function testAMobileSessionEndsAfterThirtyDays(): void
    {
        $now = new \DateTimeImmutable('2026-12-17 12:00');
        $token = new AccessToken(User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin'), 'secret', $now);

        self::assertFalse($token->isExpired($now->modify('+29 days')));
        self::assertTrue($token->isExpired($now->modify('+30 days')));
    }

    public function testTheSecretIsNeverStored(): void
    {
        $token = new AccessToken(User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin'), 'secret', new \DateTimeImmutable());

        self::assertStringNotContainsString('secret', $token->getHash());
    }

    public function testOnlyACustomerUsesTheMobileApp(): void
    {
        $this->expectException(\DomainException::class);
        new AccessToken(User::courier(Email::fromString('samir@example.com'), 'Samir', 'Diallo'), 'secret', new \DateTimeImmutable());
    }

    private function carts(string $route): CartRepositoryByChannel
    {
        $request = new Request(attributes: ['_route' => $route]);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);

        return new CartRepositoryByChannel($stack, new SessionCartRepository($stack));
    }

    private function dish(int $id): Dish
    {
        $restaurant = new Restaurant('Restaurant '.$id);
        $restaurant->open();
        (new \ReflectionProperty(Restaurant::class, 'id'))->setValue($restaurant, $id);
        $dish = new Dish($restaurant, 'Plat '.$id, Money::fromCents(1000));
        (new \ReflectionProperty(Dish::class, 'id'))->setValue($dish, $id);

        return $dish;
    }
}

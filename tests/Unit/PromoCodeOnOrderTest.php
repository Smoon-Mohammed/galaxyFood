<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Application\ApplyPromoCode;
use App\Ordering\Domain\Cart;
use App\Ordering\Domain\CartRepository;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRefused;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\PromoCodeRefused;
use App\Promotion\Domain\PromoCodeUse;
use App\Promotion\Domain\PromoCodeUseRepository;
use App\Promotion\Domain\Promotion;
use App\Promotion\Domain\PromotionRepository;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

/** Les règles du mois 2 : frais de livraison (R13), codes promo (R14a à R14d) et minimum précisé (R8). */
final class PromoCodeOnOrderTest extends TestCase
{
    public function testTheDeliveryFeeIsAddedToEveryOrder(): void
    {
        $order = $this->order(3000);

        self::assertSame(3000, $order->getDishesAmount()->cents());
        self::assertSame(3299, $order->getAmounts()->amountPaid()->cents());
    }

    public function testThePromoCodeReducesTheDishesButNotTheDelivery(): void
    {
        $order = $this->order(3000, $this->pizza5());

        self::assertSame(500, $order->getAmounts()->discount->cents());
        self::assertSame(299, $order->getAmounts()->deliveryFee->cents());
        self::assertSame(2799, $order->getAmounts()->amountPaid()->cents());
        self::assertSame('PIZZA5', (string) $order->getPromoCode());
    }

    public function testTheRestaurantStillGetsTheNormalPriceOfItsDishes(): void
    {
        self::assertSame(3000, $this->order(3000, $this->pizza5())->getDishesAmount()->cents());
    }

    public function testAtWorstTheDishesAreFreeAndTheDeliveryIsStillPaid(): void
    {
        $order = $this->order(400, $this->pizza5());

        self::assertSame(400, $order->getAmounts()->discount->cents());
        self::assertSame(299, $order->getAmounts()->amountPaid()->cents());
    }

    public function testTheMinimumIsCheckedBeforeTheDiscount(): void
    {
        self::assertSame(1299, $this->order(1500, $this->pizza5(), minimum: 1500)->getAmounts()->amountPaid()->cents());
    }

    public function testTheDeliveryFeeDoesNotCountTowardsTheMinimum(): void
    {
        $this->expectException(OrderRefused::class);
        $this->order(1300, minimum: 1500);
    }

    public function testAnUnknownCodeIsRefused(): void
    {
        $this->expectException(PromoCodeRefused::class);
        $this->applyPromoCode(new Cart(), [])('INCONNU', null);
    }

    public function testACodeAlreadyUsedByTheCustomerIsRefused(): void
    {
        $cart = new Cart();
        $cart->add(1, 10);
        $lea = $this->customer();
        (new \ReflectionProperty(User::class, 'id'))->setValue($lea, 7);

        $this->expectException(PromoCodeRefused::class);
        $this->applyPromoCode($cart, [7])('PIZZA5', $lea);
    }

    public function testACodeIsAcceptedHoweverItIsTyped(): void
    {
        $cart = new Cart();
        $cart->add(1, 10);

        $this->applyPromoCode($cart, [])(' pizza5 ', null);

        self::assertSame('PIZZA5', (string) $cart->getPromoCode());
    }

    public function testAPromotionAlwaysRemovesSomething(): void
    {
        $this->expectException(\DomainException::class);
        new Promotion(PromoCode::fromString('RIEN'), Money::zero());
    }

    private function pizza5(): Promotion
    {
        return new Promotion(PromoCode::fromString('PIZZA5'), Money::fromCents(500));
    }

    private function customer(): User
    {
        return User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin');
    }

    private function order(int $price, ?Promotion $promotion = null, int $minimum = 0): Order
    {
        $restaurant = new Restaurant('Pizzeria', minimumOrderAmount: Money::fromCents($minimum));
        $restaurant->open();

        return Order::place($this->customer(), $restaurant, [[new Dish($restaurant, 'Plat', Money::fromCents($price)), 1]], $promotion);
    }

    /** @param list<int> $customersWhoUsedIt */
    private function applyPromoCode(Cart $cart, array $customersWhoUsedIt): ApplyPromoCode
    {
        $carts = new class($cart) implements CartRepository {
            public function __construct(private readonly Cart $cart)
            {
            }

            public function get(): Cart
            {
                return $this->cart;
            }

            public function save(Cart $cart): void
            {
            }
        };
        $promotions = new class($this->pizza5()) implements PromotionRepository {
            public function __construct(private readonly Promotion $promotion)
            {
            }

            public function save(Promotion $promotion): void
            {
            }

            public function ofCode(PromoCode $code): ?Promotion
            {
                return $this->promotion->getCode()->equals($code) ? $this->promotion : null;
            }
        };
        $uses = new class($customersWhoUsedIt) implements PromoCodeUseRepository {
            /** @param list<int> $customers */
            public function __construct(private readonly array $customers)
            {
            }

            public function save(PromoCodeUse $use): void
            {
            }

            public function forgetOrder(int $orderId): void
            {
            }

            public function hasUsed(int $customerId, PromoCode $code): bool
            {
                return \in_array($customerId, $this->customers, true);
            }
        };

        return new ApplyPromoCode($carts, $promotions, $uses);
    }
}

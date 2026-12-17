<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Domain\CancellationCause;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderCancelled;
use App\Ordering\Domain\OrderStatus;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\Promotion;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

/** Les règles du mois 4 : le restaurant accepte chaque commande dans les 3 minutes (R16a à R16c). */
final class AcceptOrderTest extends TestCase
{
    private const PLACED_AT = '2026-12-12 19:30:00';

    public function testANewOrderWaitsForTheRestaurant(): void
    {
        self::assertSame(OrderStatus::Placed, $this->order()->getStatus());
    }

    public function testTheRestaurantCanAcceptInTime(): void
    {
        $order = $this->order();

        $order->accept($this->after('2 minutes 59 seconds'));

        self::assertSame(OrderStatus::Accepted, $order->getStatus());
    }

    public function testTheRestaurantCannotAcceptAfterThreeMinutes(): void
    {
        $this->expectException(OrderActionRefused::class);
        $this->order()->accept($this->after('3 minutes'));
    }

    public function testAnOrderIsAcceptedOnlyOnce(): void
    {
        $order = $this->order();
        $order->accept($this->after('1 minute'));

        $this->expectException(OrderActionRefused::class);
        $order->accept($this->after('2 minutes'));
    }

    public function testWithoutAnswerTheOrderIsCancelledAndTheCustomerFullyRefunded(): void
    {
        $order = $this->order();

        $order->expire($this->after('3 minutes'));

        self::assertTrue($order->isCancelled());
        self::assertSame(CancellationCause::Expired, $order->getCancellationCause());
        self::assertSame(2799, $order->getRefundedAmount()->cents());
    }

    public function testAnOrderDoesNotExpireBeforeThreeMinutes(): void
    {
        $this->expectException(OrderActionRefused::class);
        $this->order()->expire($this->after('2 minutes 59 seconds'));
    }

    public function testAnAcceptedOrderNeverExpires(): void
    {
        $order = $this->order();
        $order->accept($this->after('1 minute'));

        self::assertFalse($order->isExpired($this->after('1 hour')));
        $this->expectException(OrderActionRefused::class);
        $order->expire($this->after('1 hour'));
    }

    public function testACancelledOrderCannotBeAccepted(): void
    {
        $order = $this->order();
        $order->expire($this->after('3 minutes'));

        $this->expectException(OrderActionRefused::class);
        $order->accept($this->after('1 minute'));
    }

    public function testTheCancellationIsAnnouncedOnce(): void
    {
        $order = $this->order();
        $order->expire($this->after('3 minutes'));

        self::assertCount(1, $events = $order->releaseEvents());
        self::assertInstanceOf(OrderCancelled::class, $events[0]);
        self::assertSame([], $order->releaseEvents());
    }

    private function after(string $delay): \DateTimeImmutable
    {
        return (new \DateTimeImmutable(self::PLACED_AT))->modify('+'.$delay);
    }

    private function order(): Order
    {
        $restaurant = new Restaurant('Sakura');
        $restaurant->open();
        $customer = User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin');
        $promotion = new Promotion(PromoCode::fromString('PIZZA5'), Money::fromCents(500));

        return Order::place($customer, $restaurant, [[new Dish($restaurant, 'Sushis', Money::fromCents(3000)), 1]], $promotion, new \DateTimeImmutable(self::PLACED_AT));
    }
}

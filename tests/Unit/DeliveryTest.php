<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Delivery\Domain\Courier;
use App\Delivery\Domain\CourierStatus;
use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRefused;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderAccepted;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderStatus;
use App\Shared\Domain\Money;
use PHPUnit\Framework\TestCase;

/** Les règles des mois 5 et 6 : livreurs, courses, et ce qui n'aurait jamais dû arriver le samedi soir. */
final class DeliveryTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-12 19:30:00');
    }

    public function testACourierIsOnlyRequestedOnceTheOrderIsAccepted(): void
    {
        $order = $this->order();
        self::assertSame([], $order->releaseEvents());

        $order->accept($this->now);

        self::assertInstanceOf(OrderAccepted::class, $order->releaseEvents()[0]);
    }

    public function testAnOrderIsDeliveredAfterItsMealIsPickedUp(): void
    {
        $order = $this->order();
        $order->accept($this->now);
        $order->pickUp($this->now);
        $order->deliver($this->now);

        self::assertSame(OrderStatus::Delivered, $order->getStatus());
    }

    public function testAnUnacceptedOrderCannotBePickedUp(): void
    {
        $this->expectException(OrderActionRefused::class);
        $this->order()->pickUp($this->now);
    }

    public function testACancelledOrderCannotBePickedUp(): void
    {
        $this->expectException(OrderActionRefused::class);
        $this->cancelledOrder()->pickUp($this->now);
    }

    public function testACancelledOrderCannotBeDelivered(): void
    {
        $this->expectException(OrderActionRefused::class);
        $this->cancelledOrder()->deliver($this->now);
    }

    public function testAnOrderCannotBeDeliveredBeforeItsMealIsPickedUp(): void
    {
        $order = $this->order();
        $order->accept($this->now);

        $this->expectException(OrderActionRefused::class);
        $order->deliver($this->now);
    }

    public function testAPickedUpOrderNeverExpires(): void
    {
        $order = $this->order();
        $order->accept($this->now);
        $order->pickUp($this->now);

        $this->expectException(OrderActionRefused::class);
        $order->expire($this->now->modify('+1 hour'));
    }

    public function testACourierDoesOneDeliveryAtATime(): void
    {
        $courier = $this->courier();
        $this->assigned($courier);

        $this->expectException(DeliveryRefused::class);
        Delivery::request(2, $this->now)->assignTo($courier, $this->now);
    }

    public function testAnOffDutyCourierReceivesNoDelivery(): void
    {
        $this->expectException(DeliveryRefused::class);
        Delivery::request(1, $this->now)->assignTo(new Courier($this->account()), $this->now);
    }

    public function testADeliveryHasOnlyOneCourier(): void
    {
        $delivery = $this->assigned($this->courier());

        $this->expectException(DeliveryRefused::class);
        $delivery->assignTo($this->courier(), $this->now);
    }

    public function testACourierIsAvailableAgainAfterTheDelivery(): void
    {
        $courier = $this->courier();
        $delivery = $this->assigned($courier);
        self::assertSame(CourierStatus::OnDelivery, $courier->getStatus());

        $delivery->pickUpMeal($courier);
        $delivery->complete($courier, $this->now);

        self::assertTrue($courier->isAvailable());
    }

    public function testACourierCannotDeclareTheDeliveryBeforePickingUpTheMeal(): void
    {
        $courier = $this->courier();

        $this->expectException(DeliveryRefused::class);
        $this->assigned($courier)->complete($courier, $this->now);
    }

    public function testAnotherCourierCannotPickUpTheMeal(): void
    {
        $this->expectException(DeliveryRefused::class);
        $this->assigned($this->courier())->pickUpMeal($this->courier());
    }

    public function testACourierCannotLeaveDutyDuringADelivery(): void
    {
        $courier = $this->courier();
        $this->assigned($courier);

        $this->expectException(DeliveryRefused::class);
        $courier->goOffDuty();
    }

    public function testACancelledOrderStopsTheDeliveryAndFreesTheCourier(): void
    {
        $courier = $this->courier();
        $delivery = $this->assigned($courier);

        $delivery->stop($this->now);

        self::assertTrue($delivery->isStopped());
        self::assertTrue($courier->isAvailable());
        $this->expectException(DeliveryRefused::class);
        $delivery->pickUpMeal($courier);
    }

    private function assigned(Courier $courier): Delivery
    {
        $delivery = Delivery::request(1, $this->now);
        $delivery->assignTo($courier, $this->now);

        return $delivery;
    }

    private function courier(): Courier
    {
        $courier = new Courier($this->account());
        $courier->goOnDuty($this->now);

        return $courier;
    }

    private function account(): User
    {
        return User::courier(Email::fromString('samir@example.com'), 'Samir', 'Diallo');
    }

    private function cancelledOrder(): Order
    {
        $order = $this->order();
        $order->expire($this->now->modify('+3 minutes'));

        return $order;
    }

    private function order(): Order
    {
        $restaurant = new Restaurant('Sakura');
        $restaurant->open();
        $customer = User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin');

        return Order::place($customer, $restaurant, [[new Dish($restaurant, 'Sushis', Money::fromCents(3000)), 1]], placedAt: $this->now);
    }
}

<?php

namespace App\Tests\Unit;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Delivery\Domain\Courier;
use App\Delivery\Domain\Delivery;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Domain\CancellationCause;
use App\Ordering\Domain\CancellationReason;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderCancelled;
use App\Promotion\Application\GivePromoCodeBack;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\PromoCodeUse;
use App\Promotion\Domain\PromoCodeUseRepository;
use App\Promotion\Domain\Promotion;
use App\Promotion\Infrastructure\Event\WhenOrderCancelled;
use App\Shared\Domain\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Les règles du mois 7 : le client annule sa commande. */
final class CancelOrderTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-17 19:30:00');
    }

    public function testBeforeAcceptanceTheCustomerIsFullyRefunded(): void
    {
        $order = $this->order();
        $this->cancel($order);

        self::assertTrue($order->isCancelled());
        self::assertSame(CancellationCause::ByCustomer, $order->getCancellationCause());
        self::assertSame(CancellationReason::WaitTooLong, $order->getCancellationReason());
        self::assertSame(2799, $order->getRefundedAmount()->cents());
        self::assertFalse($order->isDueToRestaurant());
    }

    public function testAfterAcceptanceOnlyTheDeliveryFeeIsRefundedAndTheRestaurantIsPaid(): void
    {
        $order = $this->order();
        $order->accept($this->now);
        $this->cancel($order);

        self::assertSame(299, $order->getRefundedAmount()->cents());
        self::assertTrue($order->isDueToRestaurant());
    }

    public function testAnOrderCannotBeCancelledOnceItsMealIsPickedUp(): void
    {
        $order = $this->order();
        $order->accept($this->now);
        $order->pickUp($this->now);

        self::assertNull($order->getRefundIfCancelled());
        $this->expectException(OrderActionRefused::class);
        $order->cancelByCustomer(CancellationReason::Other, Money::fromCents(299), $this->now);
    }

    public function testAnOrderIsCancelledOnlyOnce(): void
    {
        $order = $this->order();
        $this->cancel($order);

        $this->expectException(OrderActionRefused::class);
        $order->cancelByCustomer(CancellationReason::Other, Money::fromCents(2799), $this->now);
    }

    public function testTheCustomerConfirmsAgainIfTheRestaurantAcceptedMeanwhile(): void
    {
        $order = $this->order();
        $seenByTheCustomer = $order->getRefundIfCancelled();
        $order->accept($this->now);

        try {
            $order->cancelByCustomer(CancellationReason::Other, $seenByTheCustomer, $this->now);
            self::fail('Le remboursement a changé : la commande ne doit pas être annulée.');
        } catch (OrderActionRefused) {
            self::assertFalse($order->isCancelled());
        }
    }

    public function testTheRestaurantCannotAcceptAnOrderCancelledByTheCustomer(): void
    {
        $order = $this->order();
        $this->cancel($order);

        $this->expectExceptionObject(OrderActionRefused::cancelledByCustomer());
        $order->accept($this->now);
    }

    public function testThereAreExactlyThreeReasons(): void
    {
        self::assertSame(
            ['Attente trop longue', 'Erreur dans ma commande', 'Autre raison'],
            array_map(fn (CancellationReason $reason) => $reason->label(), CancellationReason::cases()),
        );
    }

    /** @return iterable<string, array{bool, list<int>}> */
    public static function promoCodeCases(): iterable
    {
        yield 'before acceptance' => [false, [12]];
        yield 'after acceptance' => [true, []];
    }

    /** @param list<int> $expected */
    #[DataProvider('promoCodeCases')]
    public function testThePromoCodeIsOnlyGivenBackBeforeAcceptance(bool $afterAcceptance, array $expected): void
    {
        $uses = new class implements PromoCodeUseRepository {
            /** @var list<int> */
            public array $forgotten = [];

            public function save(PromoCodeUse $use): void
            {
            }

            public function forgetOrder(int $orderId): void
            {
                $this->forgotten[] = $orderId;
            }

            public function hasUsed(int $customerId, PromoCode $code): bool
            {
                return true;
            }
        };

        (new WhenOrderCancelled(new GivePromoCodeBack($uses)))(new OrderCancelled(12, CancellationCause::ByCustomer, $afterAcceptance));

        self::assertSame($expected, $uses->forgotten);
    }

    public function testTheAssignedCourierReceivesTwoEuros(): void
    {
        $courier = new Courier(User::courier(Email::fromString('samir@example.com'), 'Samir', 'Diallo'));
        $courier->goOnDuty($this->now);
        $delivery = Delivery::request(1, $this->now);
        $delivery->assignTo($courier, $this->now);

        $delivery->stop($this->now);
        $delivery->stop($this->now);

        self::assertSame(200, $delivery->getCourierCompensation()->cents());
        self::assertTrue($courier->isAvailable());
    }

    public function testWithoutCourierThereIsNoCompensation(): void
    {
        $delivery = Delivery::request(1, $this->now);
        $delivery->stop($this->now);

        self::assertTrue($delivery->getCourierCompensation()->isZero());
    }

    private function cancel(Order $order): void
    {
        $order->cancelByCustomer(CancellationReason::WaitTooLong, $order->getRefundIfCancelled(), $this->now);
    }

    /** 30 € de plats, 5 € de réduction, 2,99 € de livraison. */
    private function order(): Order
    {
        $restaurant = new Restaurant('Sakura');
        $restaurant->open();
        $customer = User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin');
        $promotion = new Promotion(PromoCode::fromString('PIZZA5'), Money::fromCents(500));

        return Order::place($customer, $restaurant, [[new Dish($restaurant, 'Sushis', Money::fromCents(3000)), 1]], $promotion, $this->now);
    }
}

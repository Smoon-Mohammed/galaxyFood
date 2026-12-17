<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\Promotion;
use App\Shared\Domain\Money;
use App\Shared\Domain\RecordsEvents;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Commande : une date et une liste de lignes (annexe D).
 * Son contenu ne se modifie plus une fois passée (annexe E) ; seul son statut avance, et elle seule en décide.
 * C'est la racine de l'agrégat : on ne crée une ligne qu'à travers Order::place().
 * Mapping Doctrine : Ordering/Infrastructure/Persistence/Mapping/Order.orm.xml.
 */
class Order
{
    use RecordsEvents;

    /** Délai d'acceptation : 3 minutes (R16b). */
    private const ACCEPTANCE_DELAY = 'PT3M';

    private ?int $id = null;

    private User $customer;

    private Restaurant $restaurant;

    private \DateTimeImmutable $placedAt;

    /** @var Collection<int, OrderLine> */
    private Collection $lines;

    /** Montant des plats, figé au moment de la commande. */
    private Money $dishesAmount;

    /** Réduction du code promo, figée elle aussi. Payée par FoodGalaxy, pas par le restaurant. */
    private Money $discount;

    private Money $deliveryFee;

    private ?PromoCode $promoCode;

    private OrderStatus $status = OrderStatus::Placed;

    private ?\DateTimeImmutable $acceptedAt = null;

    private ?\DateTimeImmutable $pickedUpAt = null;

    private ?\DateTimeImmutable $deliveredAt = null;

    private ?\DateTimeImmutable $cancelledAt = null;

    private ?CancellationCause $cancellationCause = null;

    /** Le motif choisi par le client, s'il a annulé lui-même. */
    private ?CancellationReason $cancellationReason = null;

    /** Le remboursement est considéré comme fait : on garde son montant (décision officielle). */
    private Money $refundedAmount;

    private function __construct(User $customer, Restaurant $restaurant, ?PromoCode $promoCode, \DateTimeImmutable $placedAt)
    {
        $this->customer = $customer;
        $this->restaurant = $restaurant;
        $this->promoCode = $promoCode;
        $this->placedAt = $placedAt;
        $this->lines = new ArrayCollection();
        $this->refundedAmount = Money::zero();
        $this->freeze(OrderAmounts::calculate(Money::zero(), null));
    }

    private function freeze(OrderAmounts $amounts): void
    {
        $this->dishesAmount = $amounts->dishesAmount;
        $this->discount = $amounts->discount;
        $this->deliveryFee = $amounts->deliveryFee;
    }

    /**
     * Passer commande. Toutes les règles des mois 1 et 2 sont vérifiées ici.
     * Le paiement est considéré comme fait (annexe A : « faites comme si c'était payé »).
     *
     * @param list<array{0: Dish, 1: int}> $items plat et quantité
     *
     * @throws OrderRefused
     */
    public static function place(User $customer, Restaurant $restaurant, array $items, ?Promotion $promotion = null, ?\DateTimeImmutable $placedAt = null): self
    {
        if (!$customer->isCustomer()) {
            throw OrderRefused::notACustomer();
        }
        if (!$restaurant->isOpen()) {
            throw OrderRefused::restaurantClosed($restaurant->getName());
        }
        if ([] === $items) {
            throw OrderRefused::emptyCart();
        }

        $order = new self($customer, $restaurant, $promotion?->getCode(), $placedAt ?? new \DateTimeImmutable());
        $dishesAmount = Money::zero();
        foreach ($items as [$dish, $quantity]) {
            if ($dish->getRestaurant() !== $restaurant) {
                throw OrderRefused::dishFromAnotherRestaurant($dish->getName());
            }
            if (!$dish->isAvailable()) {
                throw OrderRefused::dishUnavailable($dish->getName());
            }
            if ($quantity < 1) {
                throw OrderRefused::invalidQuantity($dish->getName());
            }
            // Le prix unitaire est celui du jour de la commande (C 3.2, annexe D).
            $line = new OrderLine($order, $dish, $quantity, $dish->getPrice());
            $order->lines->add($line);
            $dishesAmount = $dishesAmount->add($line->getAmount());
        }

        // Le minimum porte sur les plats, avant la réduction et sans la livraison (R8).
        if ($dishesAmount->isLessThan($restaurant->getMinimumOrderAmount())) {
            throw OrderRefused::belowMinimum($restaurant->getMinimumOrderAmount(), $dishesAmount);
        }
        $order->freeze(OrderAmounts::calculate($dishesAmount, $promotion));

        return $order;
    }

    /** Le restaurant s'engage à préparer la commande, s'il répond à temps (R16a, R16b). */
    public function accept(\DateTimeImmutable $now): void
    {
        // Le délai compte même si l'annulation automatique n'est pas encore passée.
        if (CancellationCause::ByCustomer === $this->cancellationCause) {
            throw OrderActionRefused::cancelledByCustomer();
        }
        if ($this->isCancelled() || $this->isExpired($now)) {
            throw OrderActionRefused::tooLateToAccept();
        }
        if (!$this->isAwaitingAcceptance()) {
            throw OrderActionRefused::alreadyAccepted();
        }

        $this->status = OrderStatus::Accepted;
        $this->acceptedAt = $now;
        $this->record(new OrderAccepted((int) $this->id));
    }

    /** Le livreur a pris le repas au restaurant. À partir de là, la commande n'est plus annulée toute seule (E9). */
    public function pickUp(\DateTimeImmutable $now): void
    {
        match ($this->status) {
            OrderStatus::Accepted => null,
            OrderStatus::Placed => throw OrderActionRefused::notAcceptedYet(),
            OrderStatus::PickedUp => throw OrderActionRefused::alreadyPickedUp(),
            OrderStatus::Delivered => throw OrderActionRefused::alreadyDelivered(),
            OrderStatus::Cancelled => throw OrderActionRefused::cancelled(),
        };

        $this->status = OrderStatus::PickedUp;
        $this->pickedUpAt = $now;
    }

    /** Une commande n'est livrée que si son repas a été récupéré (E10), donc jamais si elle est annulée (E3). */
    public function deliver(\DateTimeImmutable $now): void
    {
        match ($this->status) {
            OrderStatus::PickedUp => null,
            OrderStatus::Placed, OrderStatus::Accepted => throw OrderActionRefused::notPickedUpYet(),
            OrderStatus::Delivered => throw OrderActionRefused::alreadyDelivered(),
            OrderStatus::Cancelled => throw OrderActionRefused::cancelled(),
        };

        $this->status = OrderStatus::Delivered;
        $this->deliveredAt = $now;
    }

    /** Sans réponse du restaurant, la commande est annulée et le client remboursé de tout (R16b). */
    public function expire(\DateTimeImmutable $now): void
    {
        if (!$this->isExpired($now)) {
            throw OrderActionRefused::notExpiredYet();
        }

        $this->cancel(CancellationCause::Expired, $this->getAmounts()->amountPaid(), $now);
    }

    /**
     * Le client annule, tant que le livreur n'a pas récupéré le repas (mois 7).
     *
     * @param Money $announcedRefund le remboursement affiché au client : si le restaurant vient d'accepter,
     *                               il n'est plus le même, et le client doit confirmer à nouveau
     *
     * @throws OrderActionRefused
     */
    public function cancelByCustomer(CancellationReason $reason, Money $announcedRefund, \DateTimeImmutable $now): void
    {
        if ($this->isCancelled()) {
            throw OrderActionRefused::alreadyCancelled();
        }
        $refund = $this->getRefundIfCancelled() ?? throw OrderActionRefused::tooLateToCancel();
        if (!$refund->equals($announcedRefund)) {
            throw OrderActionRefused::refundHasChanged();
        }

        $this->cancellationReason = $reason;
        $this->cancel(CancellationCause::ByCustomer, $refund, $now);
    }

    /**
     * Ce que le client récupère s'il annule maintenant : tout avant l'acceptation, les frais de livraison après.
     * Null s'il ne peut plus annuler.
     */
    public function getRefundIfCancelled(): ?Money
    {
        return match ($this->status) {
            OrderStatus::Placed => $this->getAmounts()->amountPaid(),
            OrderStatus::Accepted => $this->deliveryFee,
            default => null,
        };
    }

    /** Le restaurant est payé pour une commande livrée, ou annulée par le client après son acceptation (mois 7). */
    public function isDueToRestaurant(): bool
    {
        return $this->isDelivered() || ($this->isCancelled() && $this->wasAccepted());
    }

    public function wasAccepted(): bool
    {
        return null !== $this->acceptedAt;
    }

    /** Le seul endroit où une commande devient annulée. */
    private function cancel(CancellationCause $cause, Money $refund, \DateTimeImmutable $now): void
    {
        $this->status = OrderStatus::Cancelled;
        $this->cancelledAt = $now;
        $this->cancellationCause = $cause;
        $this->refundedAmount = $refund;
        $this->record(new OrderCancelled((int) $this->id, $cause, $this->wasAccepted()));
    }

    /** Une commande passée à cet instant ou avant n'a plus le temps d'être acceptée. */
    public static function acceptanceLimit(\DateTimeImmutable $now): \DateTimeImmutable
    {
        return $now->sub(new \DateInterval(self::ACCEPTANCE_DELAY));
    }

    public function getAcceptanceDeadline(): \DateTimeImmutable
    {
        return $this->placedAt->add(new \DateInterval(self::ACCEPTANCE_DELAY));
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $this->isAwaitingAcceptance() && $now >= $this->getAcceptanceDeadline();
    }

    public function isAwaitingAcceptance(): bool
    {
        return OrderStatus::Placed === $this->status;
    }

    public function isCancelled(): bool
    {
        return OrderStatus::Cancelled === $this->status;
    }

    public function isAccepted(): bool
    {
        return OrderStatus::Accepted === $this->status;
    }

    public function isPickedUp(): bool
    {
        return OrderStatus::PickedUp === $this->status;
    }

    public function isDelivered(): bool
    {
        return OrderStatus::Delivered === $this->status;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function getAcceptedAt(): ?\DateTimeImmutable
    {
        return $this->acceptedAt;
    }

    public function getPickedUpAt(): ?\DateTimeImmutable
    {
        return $this->pickedUpAt;
    }

    public function getDeliveredAt(): ?\DateTimeImmutable
    {
        return $this->deliveredAt;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function getCancellationCause(): ?CancellationCause
    {
        return $this->cancellationCause;
    }

    public function getCancellationReason(): ?CancellationReason
    {
        return $this->cancellationReason;
    }

    public function getRefundedAmount(): Money
    {
        return $this->refundedAmount;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomer(): User
    {
        return $this->customer;
    }

    public function getRestaurant(): Restaurant
    {
        return $this->restaurant;
    }

    public function getPlacedAt(): \DateTimeImmutable
    {
        return $this->placedAt;
    }

    /** @return Collection<int, OrderLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    /** Ce que vaut la commande pour le restaurant : somme des lignes, quantité × prix unitaire (annexe D). */
    public function getDishesAmount(): Money
    {
        return $this->dishesAmount;
    }

    /** Les montants figés le jour de la commande, dont ce que le client a payé. */
    public function getAmounts(): OrderAmounts
    {
        return OrderAmounts::frozen($this->dishesAmount, $this->discount, $this->deliveryFee);
    }

    public function getPromoCode(): ?PromoCode
    {
        return $this->promoCode;
    }

    public function belongsTo(?User $customer): bool
    {
        return null !== $customer && $this->customer === $customer;
    }
}

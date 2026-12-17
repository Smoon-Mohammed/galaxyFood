<?php

namespace App\Delivery\Domain;

use App\Shared\Domain\Money;

/**
 * Course : le trajet d'un livreur pour une commande, du restaurant au client.
 * Elle ne connaît de la commande que son numéro.
 * Mapping Doctrine : Delivery/Infrastructure/Persistence/Mapping/Delivery.orm.xml.
 */
class Delivery
{
    /** Dédommagement du livreur déjà attribué quand le client annule : 2 € (mois 7). */
    private const COURIER_COMPENSATION = 200;

    private ?int $id = null;

    private int $orderId;

    private ?Courier $courier = null;

    private DeliveryStatus $status = DeliveryStatus::WaitingForCourier;

    private \DateTimeImmutable $requestedAt;

    private ?\DateTimeImmutable $assignedAt = null;

    /** Quand la course s'est terminée ou arrêtée. */
    private ?\DateTimeImmutable $endedAt = null;

    /** À ne pas confondre avec la rémunération d'une course livrée (CourierEarning dans le glossaire). */
    private Money $courierCompensation;

    private function __construct(int $orderId, \DateTimeImmutable $requestedAt)
    {
        $this->orderId = $orderId;
        $this->requestedAt = $requestedAt;
        $this->courierCompensation = Money::zero();
    }

    /** Une course n'existe que pour une commande acceptée (E1) : elle est demandée par l'événement OrderAccepted. */
    public static function request(int $orderId, \DateTimeImmutable $now): self
    {
        return new self($orderId, $now);
    }

    /** @throws DeliveryRefused */
    public function assignTo(Courier $courier, \DateTimeImmutable $now): void
    {
        if (!$this->isWaitingForCourier()) {
            throw DeliveryRefused::alreadyAssigned();
        }
        $courier->startDelivery();
        $this->courier = $courier;
        $this->status = DeliveryStatus::Assigned;
        $this->assignedAt = $now;
    }

    /** @throws DeliveryRefused */
    public function pickUpMeal(Courier $courier): void
    {
        $this->denyUnlessAssignedTo($courier);
        if (DeliveryStatus::Assigned !== $this->status) {
            throw DeliveryRefused::notToPickUp();
        }
        $this->status = DeliveryStatus::MealPickedUp;
    }

    /** @throws DeliveryRefused */
    public function complete(Courier $courier, \DateTimeImmutable $now): void
    {
        $this->denyUnlessAssignedTo($courier);
        if (DeliveryStatus::MealPickedUp !== $this->status) {
            throw DeliveryRefused::mealNotPickedUp();
        }
        $this->end(DeliveryStatus::Completed, $now);
    }

    /**
     * La commande est annulée : la course s'arrête et le livreur redevient disponible (E4).
     * Une course n'existe qu'après l'acceptation, et seul le client peut annuler à ce moment-là :
     * le livreur déjà attribué est donc toujours dédommagé.
     */
    public function stop(\DateTimeImmutable $now): void
    {
        if (\in_array($this->status, [DeliveryStatus::Completed, DeliveryStatus::Stopped], true)) {
            return;
        }
        if (null !== $this->courier) {
            $this->courierCompensation = Money::fromCents(self::COURIER_COMPENSATION);
        }
        $this->end(DeliveryStatus::Stopped, $now);
    }

    private function end(DeliveryStatus $status, \DateTimeImmutable $now): void
    {
        $this->status = $status;
        $this->endedAt = $now;
        $this->courier?->endDelivery($now);
    }

    private function denyUnlessAssignedTo(Courier $courier): void
    {
        if ($this->courier !== $courier) {
            throw DeliveryRefused::notYourDelivery();
        }
    }

    public function isWaitingForCourier(): bool
    {
        return DeliveryStatus::WaitingForCourier === $this->status;
    }

    public function isInProgress(): bool
    {
        return \in_array($this->status, [DeliveryStatus::Assigned, DeliveryStatus::MealPickedUp], true);
    }

    public function isMealPickedUp(): bool
    {
        return DeliveryStatus::MealPickedUp === $this->status;
    }

    public function isStopped(): bool
    {
        return DeliveryStatus::Stopped === $this->status;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getOrderId(): int
    {
        return $this->orderId;
    }

    public function getCourier(): ?Courier
    {
        return $this->courier;
    }

    public function getStatus(): DeliveryStatus
    {
        return $this->status;
    }

    public function getCourierCompensation(): Money
    {
        return $this->courierCompensation;
    }

    public function getRequestedAt(): \DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function getAssignedAt(): ?\DateTimeImmutable
    {
        return $this->assignedAt;
    }

    public function getEndedAt(): ?\DateTimeImmutable
    {
        return $this->endedAt;
    }
}

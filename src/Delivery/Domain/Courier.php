<?php

namespace App\Delivery\Domain;

use App\Identity\Domain\User;

/**
 * Livreur recruté par FoodGalaxy. Il fait une seule course à la fois : c'est lui qui garantit cette règle.
 * Mapping Doctrine : Delivery/Infrastructure/Persistence/Mapping/Courier.orm.xml.
 */
class Courier
{
    private ?int $id = null;

    private User $account;

    private CourierStatus $status = CourierStatus::OffDuty;

    /** Depuis quand il attend une course : le premier arrivé est le premier servi. */
    private ?\DateTimeImmutable $availableSince = null;

    public function __construct(User $account)
    {
        if (!$account->isCourier()) {
            throw new \DomainException('Il faut un compte livreur.');
        }
        $this->account = $account;
    }

    public function goOnDuty(\DateTimeImmutable $now): void
    {
        if (CourierStatus::OffDuty === $this->status) {
            $this->becomeAvailable($now);
        }
    }

    /** @throws DeliveryRefused */
    public function goOffDuty(): void
    {
        if (CourierStatus::OnDelivery === $this->status) {
            throw DeliveryRefused::courierStillOnDelivery();
        }
        $this->status = CourierStatus::OffDuty;
        $this->availableSince = null;
    }

    /** @internal appelé par Delivery::assignTo() */
    public function startDelivery(): void
    {
        if (!$this->isAvailable()) {
            throw DeliveryRefused::courierNotAvailable();
        }
        $this->status = CourierStatus::OnDelivery;
        $this->availableSince = null;
    }

    /** @internal appelé par Delivery quand la course se termine ou s'arrête */
    public function endDelivery(\DateTimeImmutable $now): void
    {
        $this->becomeAvailable($now);
    }

    private function becomeAvailable(\DateTimeImmutable $now): void
    {
        $this->status = CourierStatus::Available;
        $this->availableSince = $now;
    }

    public function isAvailable(): bool
    {
        return CourierStatus::Available === $this->status;
    }

    public function isOnDuty(): bool
    {
        return CourierStatus::OffDuty !== $this->status;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): CourierStatus
    {
        return $this->status;
    }

    public function getAccount(): User
    {
        return $this->account;
    }

    public function getFirstName(): string
    {
        return $this->account->getFirstName();
    }

    public function getFullName(): string
    {
        return $this->account->getFullName();
    }
}

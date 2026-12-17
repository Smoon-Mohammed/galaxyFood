<?php

namespace App\Promotion\Domain;

/**
 * Racine d'agrégat : un client a utilisé un code pour une commande.
 * Séparée de Promotion (atelier 3 : « dans le doute, séparez ») : deux clients qui utilisent PIZZA5 en même temps
 * ne se gênent pas. Le client et la commande appartiennent à d'autres contextes : on ne garde que leur identifiant.
 * Mapping Doctrine : Promotion/Infrastructure/Persistence/Mapping/PromoCodeUse.orm.xml.
 */
class PromoCodeUse
{
    private ?int $id = null;

    public function __construct(
        private PromoCode $code,
        private int $customerId,
        private int $orderId,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): PromoCode
    {
        return $this->code;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function getOrderId(): int
    {
        return $this->orderId;
    }
}

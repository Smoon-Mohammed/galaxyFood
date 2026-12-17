<?php

namespace App\Delivery\Domain;

/** « Disponible » veut dire : en service et sans course en cours. */
enum CourierStatus: string
{
    case OffDuty = 'hors_service';
    case Available = 'disponible';
    case OnDelivery = 'en_course';

    public function label(): string
    {
        return match ($this) {
            self::OffDuty => 'hors service',
            self::Available => 'disponible',
            self::OnDelivery => 'en course',
        };
    }
}

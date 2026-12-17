<?php

namespace App\Delivery\Domain;

use App\Identity\Domain\User;

/** Port : retrouver et enregistrer les livreurs. */
interface CourierRepository
{
    public function save(Courier $courier): void;

    /** Relit le livreur et le réserve jusqu'à la fin de la transaction. */
    public function lock(int $courierId): Courier;

    public function ofAccount(User $account): ?Courier;

    /** Celui qui attend depuis le plus longtemps en premier. @return list<int> identifiants */
    public function available(): array;

    /** @return list<Courier> */
    public function all(): array;
}

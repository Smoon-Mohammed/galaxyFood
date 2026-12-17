<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\Courier;
use App\Delivery\Domain\CourierRepository;
use App\Identity\Application\AccountData;
use App\Identity\Application\PasswordHasher;
use App\Identity\Domain\Email;
use App\Identity\Domain\EmailAlreadyUsed;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;

/** Cas d'usage « Créer le compte d'un livreur » : les opérations recrutent les livreurs. */
final class CreateCourierAccount
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly CourierRepository $couriers,
        private readonly PasswordHasher $hasher,
    ) {
    }

    /** @throws EmailAlreadyUsed|\DomainException */
    public function __invoke(AccountData $data): Courier
    {
        $email = Email::fromString((string) $data->email);
        if (null !== $this->users->ofEmail($email)) {
            throw new EmailAlreadyUsed();
        }

        $account = User::courier($email, (string) $data->firstName, (string) $data->lastName);
        $account->changePassword($this->hasher->hash($account, (string) $data->plainPassword));
        $courier = new Courier($account);
        $this->couriers->save($courier);

        return $courier;
    }
}

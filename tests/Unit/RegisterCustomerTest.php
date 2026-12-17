<?php

namespace App\Tests\Unit;

use App\Identity\Application\AccountData;
use App\Identity\Application\PasswordHasher;
use App\Identity\Application\RegisterCustomer;
use App\Identity\Domain\Email;
use App\Identity\Domain\EmailAlreadyUsed;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use PHPUnit\Framework\TestCase;

/**
 * Un cas d'usage testé sans base de données ni Symfony : les ports (UserRepository,
 * PasswordHasher) sont remplacés par de faux adaptateurs en mémoire.
 */
final class RegisterCustomerTest extends TestCase
{
    private InMemoryUsers $users;
    private RegisterCustomer $registerCustomer;

    protected function setUp(): void
    {
        $this->users = new InMemoryUsers();
        $this->registerCustomer = new RegisterCustomer($this->users, new class implements PasswordHasher {
            public function hash(User $user, string $plainPassword): string
            {
                return 'haché:'.$plainPassword;
            }
        });
    }

    public function testANewCustomerIsSavedWithAHashedPassword(): void
    {
        $customer = ($this->registerCustomer)($this->data('Lea@Example.com'));

        self::assertTrue($customer->isCustomer());
        self::assertSame('lea@example.com', (string) $customer->getEmail());
        self::assertSame('haché:motdepasse1', $customer->getPassword());
        self::assertSame($customer, $this->users->ofEmail(Email::fromString('lea@example.com')));
    }

    public function testAnEmailServesOnlyOneAccountWhateverItsCase(): void
    {
        ($this->registerCustomer)($this->data('lea@example.com'));

        $this->expectException(EmailAlreadyUsed::class);
        ($this->registerCustomer)($this->data(' LEA@example.com '));
    }

    private function data(string $email): AccountData
    {
        $data = new AccountData();
        $data->lastName = 'Martin';
        $data->firstName = 'Léa';
        $data->email = $email;
        $data->plainPassword = 'motdepasse1';

        return $data;
    }
}

final class InMemoryUsers implements UserRepository
{
    /** @var array<string, User> */
    private array $users = [];

    public function save(User $user): void
    {
        $this->users[(string) $user->getEmail()] = $user;
    }

    public function ofEmail(Email $email): ?User
    {
        return $this->users[(string) $email] ?? null;
    }
}

<?php

namespace App\Tests\Unit;

use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Promotion\Domain\PromoCode;
use App\Shared\Domain\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Ce qu'une valeur a le droit de valoir (atelier 3, exercice 2). */
final class ValueObjectsTest extends TestCase
{
    public function testAnAmountIsNeverNegative(): void
    {
        $this->expectException(\DomainException::class);
        Money::fromCents(-1);
    }

    public function testTwoEqualAmountsAreInterchangeable(): void
    {
        self::assertTrue(Money::fromCents(1050)->equals(Money::fromCents(1050)));
        self::assertFalse(Money::fromCents(1050)->equals(Money::fromCents(1051)));
    }

    public function testACalculationLeavesTheOriginalAmountUntouched(): void
    {
        $price = Money::fromCents(1050);

        self::assertSame(2690, $price->times(2)->add(Money::fromCents(590))->cents());
        self::assertSame(1050, $price->cents());
    }

    public function testRemovingMoreThanTheAmountLeavesZero(): void
    {
        self::assertTrue(Money::fromCents(400)->minusDownToZero(Money::fromCents(500))->isZero());
    }

    public function testAnAmountIsDisplayedInEuros(): void
    {
        self::assertSame('1 050,50 €', Money::fromCents(105050)->format());
    }

    public function testAnEmailIsTidiedUp(): void
    {
        self::assertTrue(Email::fromString(' Lea@Example.COM ')->equals(Email::fromString('lea@example.com')));
    }

    #[DataProvider('wrongEmails')]
    public function testAWrongEmailIsRefused(string $email): void
    {
        $this->expectException(\DomainException::class);
        Email::fromString($email);
    }

    /** @return iterable<array{string}> */
    public static function wrongEmails(): iterable
    {
        yield 'vide' => [''];
        yield 'sans arobase' => ['lea.example.com'];
        yield 'deux points qui se suivent' => ['a..b@example.com'];
        yield 'trop long' => [str_repeat('a', 60).'@'.str_repeat(str_repeat('b', 60).'.', 3).'fr'];
    }

    public function testAPromoCodeIsTidiedUp(): void
    {
        self::assertSame('PIZZA5', (string) PromoCode::fromString(' pizza 5 '));
    }

    #[DataProvider('wrongPromoCodes')]
    public function testAWrongPromoCodeIsRefused(string $code): void
    {
        $this->expectException(\DomainException::class);
        PromoCode::fromString($code);
    }

    /** @return iterable<array{string}> */
    public static function wrongPromoCodes(): iterable
    {
        yield 'vide' => ['   '];
        yield 'trop court' => ['P5'];
        yield 'trop long' => [str_repeat('A', 21)];
        yield 'caractère interdit' => ['PIZZA-5'];
    }

    public function testASessionKeepsTheAccountRecognisable(): void
    {
        $customer = User::customer(Email::fromString('lea@example.com'), 'Léa', 'Martin');

        $copy = unserialize(serialize($customer));

        self::assertSame('lea@example.com', $copy->getUserIdentifier());
        self::assertTrue($copy->isCustomer());
    }
}

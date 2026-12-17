<?php

declare(strict_types=1);

namespace App\Tests\Form;

use App\Form\RegisterForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/* Walidacja rejestracji po stronie serwera (Laboratorium 6, limity Security Bingo D2 z Laboratorium 12). */
final class RegisterFormTest extends TestCase
{
    private const VALID_INPUT = [
        'firstName' => 'Anna',
        'lastName' => 'Kowalska',
        'email' => 'Anna.Kowalska@Example.com',
        'password' => 'Demo1234',
        'passwordConfirmation' => 'Demo1234',
        'terms' => '1',
    ];

    public function testValidInputPassesAndEmailIsLowercased(): void
    {
        $form = new RegisterForm(self::VALID_INPUT);

        self::assertTrue($form->isValid());
        self::assertSame([], $form->errors());
        self::assertSame('anna.kowalska@example.com', $form->email);
    }

    /** @return iterable<string, array{array<string, mixed>, string, string}> */
    public static function invalidInputProvider(): iterable
    {
        yield 'pusty e-mail' => [['email' => ''], 'email', 'Podaj poprawny adres e-mail.'];
        yield 'e-mail bez domeny' => [['email' => 'anna@'], 'email', 'Podaj poprawny adres e-mail.'];
        yield 'e-mail jako tablica' => [['email' => ['anna@example.com']], 'email', 'Podaj poprawny adres e-mail.'];
        yield 'za krótkie hasło' => [
            ['password' => 'Demo12', 'passwordConfirmation' => 'Demo12'],
            'password',
            'Hasło musi mieć co najmniej 8 znaków.',
        ];
        yield 'hasło 73 bajty' => [
            ['password' => str_repeat('a', 73), 'passwordConfirmation' => str_repeat('a', 73)],
            'password',
            'Hasło może mieć najwyżej 72 bajty (polska litera zajmuje 2).',
        ];
        yield 'różne hasła' => [['passwordConfirmation' => 'Inne1234'], 'passwordConfirmation', 'Hasła nie są takie same.'];
        yield 'bez zgody na regulamin' => [['terms' => ''], 'terms', 'Zaakceptuj regulamin, aby założyć konto.'];
        yield 'znak sterujący w imieniu' => [['firstName' => "An\0na"], 'firstName', 'Imię zawiera niedozwolone znaki.'];
    }

    /** @param array<string, mixed> $override */
    #[DataProvider('invalidInputProvider')]
    public function testInvalidInputIsRejectedWithMessage(array $override, string $field, string $message): void
    {
        $form = new RegisterForm(array_replace(self::VALID_INPUT, $override));

        self::assertFalse($form->isValid());
        self::assertSame($message, $form->errors()[$field] ?? null);
    }

    public function testPolishLettersCountAsTwoBytesInPasswordLimit(): void
    {
        // 36 × „ą” = 72 bajty – jeszcze dozwolone; jedna litera więcej przekracza limit bcrypt.
        $atLimit = new RegisterForm(array_replace(self::VALID_INPUT, ['password' => str_repeat('ą', 36), 'passwordConfirmation' => str_repeat('ą', 36)]));
        $overLimit = new RegisterForm(array_replace(self::VALID_INPUT, ['password' => str_repeat('ą', 37), 'passwordConfirmation' => str_repeat('ą', 37)]));

        self::assertTrue($atLimit->isValid());
        self::assertFalse($overLimit->isValid());
    }

    public function testForgetPasswordsClearsPasswordBeforeRendering(): void
    {
        $form = new RegisterForm(self::VALID_INPUT);
        $form->forgetPasswords();

        self::assertSame('', $form->password());
    }
}

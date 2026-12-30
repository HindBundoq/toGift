<?php

namespace App\Support;

// Application amounts use JOD: 1 JOD = 1000 fils.
class Money
{
    // Fixed conversion for the USD sandbox demonstration, not a live FX quote.
    public const DEMO_USD_CENTS_PER_JOD = 141;

    public static function stripeMinorAmount(string|int|float $amount, string $currency): int
    {
        return match ($currency) {
            'jod' => self::toFils($amount),
            'usd' => (int) round(self::toFils($amount) * self::DEMO_USD_CENTS_PER_JOD / 1000),
            default => throw new \InvalidArgumentException('Unsupported Stripe checkout currency.'),
        };
    }

    public static function toFils(string|int|float|null $amount): int
    {
        return (int) round(((float) $amount) * 1000);
    }

    public static function fromFils(int $fils): string
    {
        return number_format($fils / 1000, 3, '.', '');
    }

    public static function format(string|int|float|null $amount): string
    {
        return number_format((float) $amount, 3).' '.config('wishly.currency');
    }

    public static function isValidStep(string|int|float $amount): bool
    {
        return self::toFils($amount) % self::toFils(config('wishly.amount_step')) === 0;
    }
}

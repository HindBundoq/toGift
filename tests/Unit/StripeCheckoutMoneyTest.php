<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class StripeCheckoutMoneyTest extends TestCase
{
    public function test_usd_checkout_converts_jod_fils_to_cents_at_the_fixed_demo_rate(): void
    {
        $this->assertSame(13395, Money::stripeMinorAmount('95.000', 'usd'));
        $this->assertSame(1410, Money::stripeMinorAmount('10.000', 'usd'));
        $this->assertSame(1445, Money::stripeMinorAmount('10.250', 'usd'));
        $this->assertSame(142, Money::stripeMinorAmount('1.005', 'usd'));
        $this->assertSame('95.000', Money::fromFils(Money::toFils('95.000')));
    }

    public function test_jod_checkout_preserves_fils(): void
    {
        $this->assertSame(95000, Money::stripeMinorAmount('95.000', 'jod'));
    }

    public function test_unsupported_currency_cannot_silently_use_jod_minor_units(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::stripeMinorAmount('95.000', 'eur');
    }
}

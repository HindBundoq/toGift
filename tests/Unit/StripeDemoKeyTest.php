<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Services\StripeGateway;
use Tests\TestCase;

class StripeDemoKeyTest extends TestCase
{
    public function test_fixed_usd_demo_rate_cannot_be_used_with_a_live_key(): void
    {
        config(['services.stripe.currency' => 'usd', 'services.stripe.secret' => 'sk_live_placeholder']);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('USD demo checkout requires a Stripe test key.');

        (new StripeGateway)->createCheckoutSession(new Payment(['amount' => '95.000']), 'Gift', 'https://example.test/success', 'https://example.test/cancel');
    }
}

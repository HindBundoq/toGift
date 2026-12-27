<?php

namespace Tests\Feature;

use App\Mail\FeedbackMail;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

// No database access: feedback is only mailed.
class FeedbackTest extends TestCase
{
    public function test_feedback_goes_to_the_support_address_with_the_visitor_as_reply_to(): void
    {
        Mail::fake();

        $this->postJson(route('feedback.store'), ['name' => 'Lina', 'email' => 'lina@example.com', 'message' => 'Great gifts'])
            ->assertOk();

        Mail::assertSent(FeedbackMail::class, fn (FeedbackMail $mail) => $mail->hasTo(config('wishly.support_email'))
            && $mail->hasReplyTo('lina@example.com')
            && $mail->envelope()->from === null);
    }

    public function test_name_and_email_are_optional(): void
    {
        Mail::fake();

        $this->postJson(route('feedback.store'), ['message' => str_repeat('a', 2000)])->assertOk();

        Mail::assertSent(FeedbackMail::class, 1);
    }

    public function test_invalid_input_is_rejected_without_sending(): void
    {
        Mail::fake();

        $this->postJson(route('feedback.store'), ['email' => 'nope', 'message' => str_repeat('a', 2001), 'name' => str_repeat('n', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'message']);

        Mail::assertNothingSent();
    }

    public function test_success_is_not_reported_when_sending_fails(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP down'));

        $this->postJson(route('feedback.store'), ['message' => 'Hello'])->assertServiceUnavailable();
    }

    public function test_success_is_not_reported_for_the_log_mailer(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();

        $this->postJson(route('feedback.store'), ['message' => 'Hello'])->assertServiceUnavailable();

        Mail::assertNothingSent();
    }

    public function test_a_guest_is_limited_to_five_submissions_per_ten_minutes(): void
    {
        Mail::fake();
        $this->freezeTime();

        foreach (range(1, 5) as $attempt) {
            $this->postJson(route('feedback.store'), ['message' => 'Hello'])->assertOk();
        }

        $this->travel(9)->minutes();
        $this->postJson(route('feedback.store'), ['message' => 'Hello'])->assertTooManyRequests();

        // The limit is per IP, so signing in does not reset it.
        $this->actingAs($this->visitor())->postJson(route('feedback.store'), ['message' => 'Hello'])->assertTooManyRequests();

        $this->travel(2)->minutes();
        $this->postJson(route('feedback.store'), ['message' => 'Hello'])->assertOk();

        Mail::assertSent(FeedbackMail::class, 6);
    }

    public function test_a_signed_in_user_can_send_feedback(): void
    {
        Mail::fake();

        $this->actingAs($this->visitor())
            ->postJson(route('feedback.store'), ['name' => 'Lina', 'email' => 'lina@example.com', 'message' => 'Great gifts'])
            ->assertOk();

        Mail::assertSent(FeedbackMail::class, fn (FeedbackMail $mail) => $mail->hasTo(config('wishly.support_email')));
    }

    public function test_the_message_is_trimmed_before_its_length_is_checked(): void
    {
        Mail::fake();

        $this->postJson(route('feedback.store'), ['message' => '   abcd   '])->assertJsonValidationErrors('message');
        $this->postJson(route('feedback.store'), ['message' => '   abcde   '])->assertOk();

        Mail::assertSent(FeedbackMail::class, fn (FeedbackMail $mail) => $mail->feedback['message'] === 'abcde');
    }

    public function test_a_filled_honeypot_sends_nothing(): void
    {
        Mail::fake();

        $this->postJson(route('feedback.store'), ['message' => 'Buy now', 'contact_reference' => 'spam'])
            ->assertServiceUnavailable();

        Mail::assertNothingSent();
    }

    public function test_the_route_has_csrf_protection_and_rate_limiting(): void
    {
        app(Kernel::class); // Registers the web group on the router.
        $middleware = app('router')->gatherRouteMiddleware(app('router')->getRoutes()->getByName('feedback.store'));

        $this->assertContains(ValidateCsrfToken::class, $middleware);
        $this->assertContains(ThrottleRequests::class.':feedback', $middleware);
    }

    public function test_user_provided_values_are_escaped_in_the_modal(): void
    {
        $this->actingAs($this->visitor('"><script>alert(1)</script>'));

        $this->assertStringNotContainsString('<script>', Blade::render('<x-feedback-modal />'));
    }

    public function test_the_modal_prefills_signed_in_users_and_the_text_mail_renders(): void
    {
        $this->actingAs($this->visitor());

        $html = Blade::render('<x-feedback-modal />');

        $this->assertStringContainsString('value="Lina"', $html);
        $this->assertStringContainsString('value="lina@example.com"', $html);
        (new FeedbackMail(['message' => "Tom's idea"]))->assertSeeInText("Tom's idea");
    }

    private function visitor(string $name = 'Lina'): User
    {
        return (new User)->forceFill(['id' => 1, 'name' => $name, 'email' => 'lina@example.com', 'is_active' => true]);
    }
}

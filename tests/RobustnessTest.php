<?php

namespace KareliaLabs\Conversions\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use KareliaLabs\Conversions\Conversion;
use KareliaLabs\Conversions\EventLog;
use KareliaLabs\Conversions\Listeners\TrackCargoOrders;
use KareliaLabs\Conversions\UserData;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Form;

class RobustnessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->makeContactForm();
        $this->fakePlatforms();
    }

    #[Test]
    public function a_broken_queue_never_breaks_the_visitors_form()
    {
        config(['statamic.conversions.queue' => 'no-such-connection']);

        $this->submitContactForm(['karelia_conversions_consent' => '1'])->assertRedirect();

        $this->assertSame(1, Form::find('contact')->submissions()->count());
    }

    #[Test]
    public function broken_characters_in_cookies_and_headers_do_not_lose_the_conversion()
    {
        config(['statamic.conversions.queue' => 'sync']);

        $this->withHeaders(['User-Agent' => "Mozilla/5.0 \xB1 (Test)"])
            ->submitContactForm(['karelia_conversions_consent' => '1', '_fbp' => "fb.1.17\xB1", '_ga' => "GA1.1.1\xE9"])
            ->assertRedirect();

        Http::assertSentCount(3);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'graph.facebook.com')
            && mb_check_encoding((string) $r['data'][0]['user_data']['client_user_agent'], 'UTF-8'));

        $this->assertCount(1, $this->logLines());
        $this->assertSame('lead', $this->logLines()[0]['event']);
    }

    #[Test]
    public function the_log_keeps_a_line_with_broken_characters()
    {
        $conversion = Conversion::make('lead')->source('form', 'contact', '1', "Kontakt \xF6");
        $conversion->attribution = ['utm_source' => "nyhetsbrev \xF6", 'utm_campaign' => "h\xF6st"];

        app(EventLog::class)->record($conversion, ['meta' => ['status' => 'sent']]);

        $this->assertCount(1, $this->logLines());
        $this->assertStringStartsWith('h', $this->logLines()[0]['campaign']);
        $this->assertTrue(mb_check_encoding($this->logLines()[0]['campaign'], 'UTF-8'));
    }

    #[Test]
    public function an_opt_in_checkbox_named_like_email_does_not_hide_the_address()
    {
        $user = UserData::fromFormData(
            ['email_opt_in' => '1', 'phone_consent' => 'yes', 'email' => 'jane@example.com', 'phone' => '+46 70 123 45 67'],
            ['email_opt_in' => 'toggle', 'phone_consent' => 'toggle', 'email' => 'text', 'phone' => 'text'],
        );

        $this->assertSame('jane@example.com', $user['email'] ?? null);
        $this->assertSame('+46 70 123 45 67', $user['phone'] ?? null);
    }

    #[Test]
    public function an_email_field_still_counts_when_its_handle_says_nothing()
    {
        $user = UserData::fromFormData(['contact' => 'jane@example.com'], ['contact' => 'email']);

        $this->assertSame('jane@example.com', $user['email'] ?? null);
    }

    #[Test]
    public function a_failing_cargo_listener_never_breaks_the_payment_webhook()
    {
        config(['statamic.conversions.queue' => 'no-such-connection', 'statamic.conversions.consent.mode' => 'always']);
        $this->app->instance('request', HttpRequest::create('https://shop.test/!/cargo/payments/stripe/webhook', 'POST'));

        (new TrackCargoOrders)->paid((object) ['order' => new FakeCargoOrderForRobustness]);

        $this->assertTrue(true, 'No exception reached the payment webhook.');
    }

    #[Test]
    public function config_wins_over_the_settings_page_defaults_until_it_is_saved()
    {
        // The settings blueprint says "on" by default; config says off.
        config(['statamic.conversions.registrations' => false, 'statamic.conversions.currency' => 'SEK']);

        $this->assertFalse(\KareliaLabs\Conversions\Settings::trackRegistrations());
        $this->assertSame('SEK', (new Conversion('lead'))->currency());
    }

    #[Test]
    public function a_sync_queue_that_fails_after_sending_does_not_send_twice()
    {
        config(['statamic.conversions.queue' => 'sync']);
        $this->app->instance(EventLog::class, new class extends EventLog
        {
            public function record(Conversion $conversion, array $results): array
            {
                throw new \RuntimeException('Disk full');
            }
        });

        $this->submitContactForm(['karelia_conversions_consent' => '1'])->assertRedirect();
        app()->terminate();

        Http::assertSentCount(3);
    }

    #[Test]
    public function a_conversion_is_still_sent_when_the_queue_is_down()
    {
        config(['statamic.conversions.queue' => 'no-such-connection']);

        $this->submitContactForm(['karelia_conversions_consent' => '1'])->assertRedirect();
        app()->terminate();

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'graph.facebook.com'));
    }
}

class FakeCargoOrderForRobustness
{
    public function id() { return 'order-robust'; }

    public function orderNumber() { return 7; }

    public function grandTotal() { return 1500; }

    public function site() { return null; }

    public function customer() { return null; }

    public function lineItems() { return []; }

    public function get($key) { return null; }
}

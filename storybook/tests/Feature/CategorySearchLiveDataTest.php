<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The Livewire component behind Community/Form/CategorySearch "Live Data
 * (Estonian registers)": what reaches the registers, and the rate limit.
 */
class CategorySearchLiveDataTest extends TestCase
{
    private const COMPONENT = 'category-search-live-data';

    private function fakeAriregister(): void
    {
        Http::fake(['https://ariregister.rik.ee/*' => Http::response(['status' => 'OK', 'data' => [
            ['reg_code' => 10234957, 'name' => 'Telia Eesti AS', 'status' => 'R', 'legal_address' => 'Mustamäe tee 3', 'url' => 'https://ariregister.rik.ee/est/company/10234957/Telia-Eesti-AS'],
        ]])]);
    }

    public function test_it_renders_both_categories_without_calling_a_register(): void
    {
        Livewire::test(self::COMPONENT)
            ->assertSeeHtml('data-category-search-category="address"')
            ->assertSeeHtml('data-category-search-category="company"')
            ->assertSee('Search In-ADS, e.g. Narva mnt 5')
            ->assertSee('Nothing selected yet.');

        Http::assertNothingSent();
    }

    public function test_search_answers_with_live_results(): void
    {
        $this->fakeAriregister();

        Livewire::test(self::COMPONENT)
            ->call('search', 'company', 'telia')
            ->assertReturned(fn (array $answer) => $answer['source'] === 'live'
                && array_column($answer['items'], 'title') === ['Telia Eesti AS']);
    }

    public function test_short_queries_and_unknown_categories_reach_no_register(): void
    {
        Http::fake();

        Livewire::test(self::COMPONENT)
            ->call('search', 'company', ' te ')
            ->assertReturned(['items' => [], 'source' => 'live', 'notice' => null])
            ->call('search', 'people', 'telia')
            ->assertReturned(['items' => [], 'source' => 'live', 'notice' => null])
            ->call('search', 'company', str_repeat('a', 101))
            ->assertReturned(['items' => [], 'source' => 'live', 'notice' => null]);

        Http::assertNothingSent();
    }

    public function test_the_session_limit_falls_back_to_samples(): void
    {
        config(['live-data.rate_limits.session' => 2]);
        $this->fakeAriregister();

        $component = Livewire::test(self::COMPONENT)
            ->call('search', 'company', 'telia')
            ->call('search', 'company', 'elron')
            ->call('search', 'company', 'energia')
            ->assertReturned(fn (array $answer) => $answer['source'] === 'sample'
                && str_starts_with($answer['notice'], 'Too many searches')
                && array_column($answer['items'], 'title') === ['Eesti Energia AS']);

        // Cached answers count too: the limit protects the app, not only the registers.
        $component->call('search', 'company', 'telia')
            ->assertReturned(fn (array $answer) => $answer['source'] === 'sample');

        Http::assertSentCount(2);
    }

    public function test_the_ip_and_global_limits_apply_across_sessions(): void
    {
        $this->fakeAriregister();

        config(['live-data.rate_limits.ip' => 1]);
        Livewire::test(self::COMPONENT)->call('search', 'company', 'telia');

        // A new session from the same IP is still limited.
        $this->app['session']->driver()->regenerate();
        Livewire::test(self::COMPONENT)
            ->call('search', 'company', 'telia')
            ->assertReturned(fn (array $answer) => $answer['source'] === 'sample');

        RateLimiter::clear('live-data:ip:'.hash_hmac('sha256', '127.0.0.1', config('app.key')));
        config(['live-data.rate_limits.ip' => 100, 'live-data.rate_limits.global' => 1]);
        Livewire::test(self::COMPONENT)
            ->call('search', 'company', 'telia')
            ->assertReturned(fn (array $answer) => $answer['source'] === 'sample');

        Http::assertSentCount(1);
    }
}

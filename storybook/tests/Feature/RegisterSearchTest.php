<?php

namespace Tests\Feature;

use App\LiveData\RegisterSearch;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * App\LiveData\RegisterSearch: the result mapping, the request it sends, the
 * cache and the fallback to committed samples. Every request is faked.
 */
class RegisterSearchTest extends TestCase
{
    private const INADS = 'https://inaadress.maaamet.ee/inaadress/gazetteer*';

    private const ARIREGISTER = 'https://ariregister.rik.ee/est/api/autocomplete*';

    private function inadsAnswer(): array
    {
        return ['addresses' => [
            [
                'pikkaadress' => 'Harju maakond, Tallinn, Kesklinna linnaosa, Narva mnt 5',
                'ipikkaadress' => 'Narva mnt 5, Kesklinna linnaosa, Tallinn, Harju maakond',
                'liikVal' => 'EHITISHOONE',
                'ads_oid' => 'EE01172149',
                'adr_id' => '2113055',
                'sihtnumber' => '10117',
            ],
            [
                'pikkaadress' => 'Ida-Viru maakond, Jõhvi vald, Jõhvi linn, Narva mnt 5a/1',
                'ipikkaadress' => '',
                'liikVal' => 'KATASTRIYKSUS',
                'ads_oid' => 'CU00106483',
                'sihtnumber' => '',
            ],
            ['liikVal' => 'EHITISHOONE'],
        ], 'host' => 'x'];
    }

    private function ariregisterAnswer(): array
    {
        return ['status' => 'OK', 'data' => [
            ['company_id' => 1, 'reg_code' => 10234957, 'name' => 'Telia Eesti AS', 'status' => 'R', 'legal_address' => 'Harju maakond, Tallinn, Kristiine linnaosa, Mustamäe tee 3', 'url' => 'https://ariregister.rik.ee/est/company/10234957/Telia-Eesti-AS'],
            ['company_id' => 2, 'reg_code' => 80075957, 'name' => 'EESTI ENERGIA AMETIÜHING', 'status' => 'L', 'legal_address' => 'Harju maakond, Tallinn, Kesklinna linnaosa, Estonia pst 1', 'url' => 'https://example.com/elsewhere'],
        ]];
    }

    public function test_maps_in_ads_addresses_and_sends_the_picker_parameters(): void
    {
        Http::fake([self::INADS => Http::response($this->inadsAnswer())]);

        $answer = RegisterSearch::make()->search('address', '  Narva   MNT 5 ');

        $this->assertSame('live', $answer['source']);
        $this->assertNull($answer['notice']);
        $this->assertSame([
            [
                'id' => 'EE01172149',
                'title' => 'Narva mnt 5, Kesklinna linnaosa, Tallinn, Harju maakond',
                'meta' => ['Building', 'ADS EE01172149', '10117'],
                'url' => null,
                'sample' => false,
            ],
            [
                'id' => 'CU00106483',
                'title' => 'Ida-Viru maakond, Jõhvi vald, Jõhvi linn, Narva mnt 5a/1',
                'meta' => ['Cadastral unit', 'ADS CU00106483'],
                'url' => null,
                'sample' => false,
            ],
        ], $answer['items']);

        Http::assertSent(function (Request $request) {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $query === [
                'address' => 'narva mnt 5',
                'results' => '8',
                'ihist' => '0',
                'unik' => '1',
                'appartment' => '0',
                'tech' => '0',
                'iTappAsendus' => '1',
            ]
                && $request->header('User-Agent') === ['TEDI-Livewire-Storybook-Demo/1.0']
                && ! $request->hasHeader('Cookie')
                && ! $request->hasHeader('X-Forwarded-For')
                && ! $request->hasHeader('Referer');
        });
    }

    public function test_in_ads_without_matches_is_an_empty_live_answer(): void
    {
        Http::fake([self::INADS => Http::response(['host' => 'x'])]);

        $this->assertSame(
            ['items' => [], 'source' => 'live', 'notice' => null],
            RegisterSearch::make()->search('address', 'zzqqxx'),
        );
    }

    public function test_maps_ariregister_companies(): void
    {
        Http::fake([self::ARIREGISTER => Http::response($this->ariregisterAnswer())]);

        $answer = RegisterSearch::make()->search('company', 'telia');

        $this->assertSame('live', $answer['source']);
        $this->assertSame([
            [
                'id' => '10234957',
                'title' => 'Telia Eesti AS',
                'meta' => ['Reg. code 10234957', 'Harju maakond, Tallinn, Kristiine linnaosa, Mustamäe tee 3'],
                'url' => 'https://ariregister.rik.ee/est/company/10234957/Telia-Eesti-AS',
                'sample' => false,
            ],
            [
                'id' => '80075957',
                'title' => 'EESTI ENERGIA AMETIÜHING',
                'meta' => ['Reg. code 80075957', 'Harju maakond, Tallinn, Kesklinna linnaosa, Estonia pst 1', 'In liquidation'],
                // Only the register's own pages are linked.
                'url' => null,
                'sample' => false,
            ],
        ], $answer['items']);

        Http::assertSent(fn (Request $request) => $request['q'] === 'telia');
    }

    public function test_identical_queries_are_answered_from_the_cache(): void
    {
        Http::fake([
            self::ARIREGISTER => Http::response($this->ariregisterAnswer()),
            self::INADS => Http::response($this->inadsAnswer()),
        ]);

        $search = RegisterSearch::make();
        $first = $search->search('company', 'Telia');
        $second = $search->search('company', ' telia ');

        $this->assertSame($first, $second);
        Http::assertSentCount(1);

        // Another category is another key.
        $search->search('address', 'telia');
        Http::assertSentCount(2);
    }

    public function test_the_cache_expires(): void
    {
        Http::fake([self::ARIREGISTER => Http::response($this->ariregisterAnswer())]);

        RegisterSearch::make()->search('company', 'telia');
        $this->travel(config('live-data.cache_ttl') + 1)->seconds();
        RegisterSearch::make()->search('company', 'telia');

        Http::assertSentCount(2);
    }

    public function test_a_server_error_falls_back_to_samples_and_is_not_cached(): void
    {
        Http::fake([self::ARIREGISTER => Http::response('Bad gateway', 502)]);

        $search = RegisterSearch::make();
        $answer = $search->search('company', 'telia');

        $this->assertSame('sample', $answer['source']);
        $this->assertStringContainsString('Äriregister could not be reached', $answer['notice']);
        $this->assertStringContainsString('sample results', $answer['notice']);
        $this->assertSame(['Telia Eesti AS', 'Telia Spordiklubi'], array_column($answer['items'], 'title'));
        $this->assertSame([true, true], array_column($answer['items'], 'sample'));

        $search->search('company', 'telia');
        Http::assertSentCount(2);
    }

    public function test_a_timeout_falls_back_to_samples(): void
    {
        Http::fake([self::INADS => Http::failedConnection('cURL error 28: Operation timed out')]);

        $answer = RegisterSearch::make()->search('address', 'narva mnt 5');

        $this->assertSame('sample', $answer['source']);
        $this->assertStringContainsString('In-ADS could not be reached', $answer['notice']);
        $this->assertSame([
            'Narva mnt 5, Kesklinna linnaosa, Tallinn, Harju maakond',
            'Narva mnt 5, Jõhvi linn, Jõhvi vald, Ida-Viru maakond',
        ], array_column($answer['items'], 'title'));
        Http::assertSentCount(1);
    }

    public function test_an_unexpected_body_falls_back_to_samples(): void
    {
        Http::fake([
            self::ARIREGISTER => Http::response(['status' => 'ERROR']),
            self::INADS => Http::response('<html>maintenance</html>'),
        ]);

        $this->assertSame('sample', RegisterSearch::make()->search('company', 'telia')['source']);
        $this->assertSame('sample', RegisterSearch::make()->search('address', 'narva')['source']);
        Http::assertSentCount(2);
    }

    public function test_the_fallback_shows_every_sample_when_none_match(): void
    {
        $answer = RegisterSearch::make()->fallback('company', 'no such company', 'Reason.');

        $this->assertCount(3, $answer['items']);
        $this->assertSame('Reason. Showing committed sample results instead, not live data.', $answer['notice']);
        Http::assertNothingSent();
    }
}

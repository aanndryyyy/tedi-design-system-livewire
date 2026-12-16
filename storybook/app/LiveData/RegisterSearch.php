<?php

namespace App\LiveData;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Searches the two public Estonian registers behind the Community/Form/
 * CategorySearch "Live Data (Estonian registers)" story, server-side.
 *
 *   address  Maa- ja Ruumiamet's In-ADS gazetteer
 *   company  Äriregister's autocomplete
 *
 * Every answer has one shape, which the story's results slot renders:
 *
 *   items   list of { id, title, meta: list of strings, url, sample }
 *   source  'live', or 'sample' when the register could not be used
 *   notice  a message to show above the items, or null
 *
 * Successful answers are cached per normalised query. A failure (timeout,
 * connection error, non-2xx, unexpected body) is not cached and falls back to
 * the committed samples in {@see Samples}, flagged `sample` and explained by
 * the notice, so the story keeps working without the network.
 */
class RegisterSearch
{
    public const CATEGORIES = ['address', 'company'];

    /** In-ADS `liikVal` object types, for the result meta. */
    private const ADDRESS_TYPES = [
        'EHITISHOONE' => 'Building',
        'KATASTRIYKSUS' => 'Cadastral unit',
        'TANAV' => 'Street',
        'LIIKLUSPIND' => 'Street',
        'VAIKEKOHT' => 'Small place',
        'EHAK' => 'Administrative unit',
        'HOONEOSA' => 'Part of a building',
    ];

    /** Äriregister `status` codes. Registered (R) is the common case and is not shown. */
    private const COMPANY_STATUSES = [
        'L' => 'In liquidation',
        'N' => 'Bankrupt',
        'K' => 'Deleted',
    ];

    private const SOURCES = [
        'address' => 'In-ADS',
        'company' => 'Äriregister',
    ];

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly array $config,
    ) {}

    /** The instance the story uses: the app's HTTP client, default cache store and config/live-data.php. */
    public static function make(): self
    {
        return new self(app(Http::class), app(Cache::class), config('live-data'));
    }

    /** Lower-cased, whitespace collapsed: the cache key and the text sent. */
    public static function normalise(string $query): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $query)));
    }

    /**
     * @return array{items: list<array{id: string, title: string, meta: list<string>, url: ?string, sample: bool}>, source: string, notice: ?string}
     */
    public function search(string $category, string $query): array
    {
        $query = self::normalise($query);
        $key = 'live-data:'.$category.':'.sha1($query);

        $items = $this->cache->get($key);

        if (is_array($items)) {
            return ['items' => $items, 'source' => 'live', 'notice' => null];
        }

        try {
            $items = $category === 'address' ? $this->addresses($query) : $this->companies($query);
        } catch (Throwable $e) {
            Log::warning('Live data story: '.self::SOURCES[$category].' failed', ['exception' => $e::class]);

            return $this->fallback(
                $category,
                $query,
                self::SOURCES[$category].' could not be reached (it failed or timed out).',
            );
        }

        $this->cache->put($key, $items, $this->config['cache_ttl']);

        return ['items' => $items, 'source' => 'live', 'notice' => null];
    }

    /**
     * The committed samples matching the query, or all of them when none
     * match, with a notice saying why they are shown.
     */
    public function fallback(string $category, string $query, string $reason): array
    {
        $samples = Samples::for($category);
        $words = array_filter(explode(' ', self::normalise($query)));

        $matching = array_values(array_filter($samples, function (array $item) use ($words) {
            $haystack = self::normalise($item['title'].' '.implode(' ', $item['meta']));

            foreach ($words as $word) {
                if (! str_contains($haystack, $word)) {
                    return false;
                }
            }

            return true;
        }));

        return [
            'items' => $matching ?: $samples,
            'source' => 'sample',
            'notice' => $reason.' Showing committed sample results instead, not live data.',
        ];
    }

    /** @return list<array{id: string, title: string, meta: list<string>, url: ?string, sample: bool}> */
    private function addresses(string $query): array
    {
        // address-based search over every object type (no `features`), current
        // addresses only (ihist=0), buildings that need a unique address
        // (unik=1), no apartments (appartment=0: a picker of addresses, not
        // dwellings), no technical addresses (tech=0), and diacritics optional
        // (iTappAsendus=1, so "parnu" finds "Pärnu").
        $body = $this->request($this->config['inads']['url'], [
            'address' => $query,
            'results' => $this->config['inads']['results'],
            'ihist' => 0,
            'unik' => 1,
            'appartment' => 0,
            'tech' => 0,
            'iTappAsendus' => 1,
        ]);

        // No match answers without an `addresses` key at all.
        $rows = $body['addresses'] ?? [];

        if (! is_array($rows)) {
            throw new \UnexpectedValueException('In-ADS: `addresses` is not a list.');
        }

        return array_values(array_filter(array_map([$this, 'mapAddress'], $rows)));
    }

    /** @return list<array{id: string, title: string, meta: list<string>, url: ?string, sample: bool}> */
    private function companies(string $query): array
    {
        $body = $this->request($this->config['ariregister']['url'], ['q' => $query]);

        if (($body['status'] ?? null) !== 'OK' || ! is_array($body['data'] ?? null)) {
            throw new \UnexpectedValueException('Äriregister: unexpected answer.');
        }

        $rows = array_slice($body['data'], 0, $this->config['ariregister']['results']);

        return array_values(array_filter(array_map([$this, 'mapCompany'], $rows)));
    }

    private function request(string $url, array $query): array
    {
        // Only these headers are sent: nothing from the visitor's request is
        // forwarded, and the User-Agent names the demo.
        $body = $this->http
            ->withHeaders(['User-Agent' => $this->config['user_agent']])
            ->acceptJson()
            ->timeout($this->config['timeout'])
            ->connectTimeout($this->config['connect_timeout'])
            ->get($url, $query)
            ->throw()
            ->json();

        if (! is_array($body)) {
            throw new \UnexpectedValueException('Not a JSON object.');
        }

        return $body;
    }

    /** One In-ADS address: `ipikkaadress` (street first), or `pikkaadress`, with its type and ADS id. */
    public function mapAddress(mixed $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $title = trim((string) ($row['ipikkaadress'] ?? '')) ?: trim((string) ($row['pikkaadress'] ?? ''));

        if ($title === '') {
            return null;
        }

        $type = (string) ($row['liikVal'] ?? '');
        $adsId = (string) ($row['ads_oid'] ?? '');
        $postcode = (string) ($row['sihtnumber'] ?? '');

        return [
            'id' => $adsId ?: (string) ($row['adr_id'] ?? $title),
            'title' => $title,
            'meta' => array_values(array_filter([
                $type !== '' ? (self::ADDRESS_TYPES[$type] ?? $type) : null,
                $adsId !== '' ? 'ADS '.$adsId : null,
                $postcode !== '' ? $postcode : null,
            ])),
            'url' => null,
            'sample' => false,
        ];
    }

    /** One Äriregister company: the name, with the registry code, legal address and a non-registered status. */
    public function mapCompany(mixed $row): ?array
    {
        if (! is_array($row)) {
            return null;
        }

        $name = trim((string) ($row['name'] ?? ''));

        if ($name === '') {
            return null;
        }

        $code = (string) ($row['reg_code'] ?? '');
        $address = trim((string) ($row['legal_address'] ?? ''));
        $status = self::COMPANY_STATUSES[(string) ($row['status'] ?? '')] ?? null;
        $url = (string) ($row['url'] ?? '');

        return [
            'id' => $code ?: $name,
            'title' => $name,
            'meta' => array_values(array_filter([
                $code !== '' ? 'Reg. code '.$code : null,
                $address !== '' ? $address : null,
                $status,
            ])),
            // Only the register's own pages are linked.
            'url' => str_starts_with($url, 'https://ariregister.rik.ee/') ? $url : null,
            'sample' => false,
        ];
    }
}

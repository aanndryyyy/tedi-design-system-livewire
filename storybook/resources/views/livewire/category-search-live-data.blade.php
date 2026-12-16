<?php

/*
 * Backs Community/Form/CategorySearch "Live Data (Estonian registers)", a
 * package-specific example rather than a port: tedi:category-search fed by two
 * public Estonian registers, queried server-side.
 *
 * Each text category's `tedi:search` listener answers with `$wire.search()`,
 * which goes through the category-search contract unchanged:
 * `detail.respond()` takes the promise Livewire returns. The listener waits
 * 350ms before calling the server and gives up if the component aborts the
 * search meanwhile, so typing a query is one request rather than one per key.
 *
 * search() refuses short queries and unknown categories, applies the per-
 * session, per-IP and app-wide rate limits from config/live-data.php, and
 * leaves the registers, caching and fallback to App\LiveData\RegisterSearch.
 * It is #[Renderless]: an answer must not morph the component it answers.
 */

use App\LiveData\RegisterSearch;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Renderless;
use Livewire\Component;

new class extends Component
{
    public string $size = 'default';

    public ?bool $mobile = null;

    public function mount(string $size = 'default', ?bool $mobile = null): void
    {
        $this->size = in_array($size, ['small', 'default', 'large'], true) ? $size : 'default';
        $this->mobile = $mobile;
    }

    /**
     * @return array{items: list<array<string, mixed>>, source: string, notice: ?string}
     */
    #[Renderless]
    public function search(string $category, string $query): array
    {
        $config = config('live-data');
        $length = mb_strlen(RegisterSearch::normalise($query));

        if (! in_array($category, RegisterSearch::CATEGORIES, true)
            || $length < $config['min_query_length']
            || $length > $config['max_query_length']) {
            return ['items' => [], 'source' => 'live', 'notice' => null];
        }

        $service = RegisterSearch::make();

        // The IP is keyed-hashed so the cache store never holds it, nor a
        // plain hash that a brute force over the IPv4 space would reverse.
        $limits = [
            'live-data:session:'.session()->getId() => $config['rate_limits']['session'],
            'live-data:ip:'.hash_hmac('sha256', (string) request()->ip(), (string) config('app.key')) => $config['rate_limits']['ip'],
            'live-data:global' => $config['rate_limits']['global'],
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return $service->fallback(
                    $category,
                    $query,
                    'Too many searches: the demo allows a few per minute. Try again in '.RateLimiter::availableIn($key).' s.',
                );
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, 60);
        }

        return $service->search($category, $query);
    }
};
?>

@php
    $minQueryLength = config('live-data.min_query_length');
    $categories = [
        ['id' => 'address', 'label' => 'Address', 'mode' => 'search', 'placeholder' => 'Search In-ADS, e.g. Narva mnt 5', 'minQueryLength' => $minQueryLength],
        ['id' => 'company', 'label' => 'Company', 'mode' => 'search', 'placeholder' => 'Search Äriregister, e.g. Telia', 'minQueryLength' => $minQueryLength],
    ];
@endphp

<div x-data="{
    liveSelection: null,
    liveEvents: [],
    liveLookup(category, query, signal) {
        return new Promise((resolve, reject) => {
            const timer = setTimeout(() => this.$wire.search(category, query).then(resolve, reject), 350);
            signal.addEventListener('abort', () => { clearTimeout(timer); resolve(null); });
        });
    },
    liveLog(text) {
        {{-- Upstream reports every open request, also while already open: repeats are counted, not listed. --}}
        const [last, ...rest] = this.liveEvents;
        this.liveEvents = last && last.text === text
            ? [{ text, count: last.count + 1 }, ...rest]
            : [{ text, count: 1 }, ...this.liveEvents].slice(0, 6);
    },
    liveSelect(category, item) {
        this.liveSelection = { category, ...item };
        this.liveLog('select: ' + category + ' ' + item.id);
    },
}">
    <tedi:category-search
        id="live-data"
        :size="$size"
        :mobile="$mobile"
        search-bar-width="100%"
        text-results-panel-width="100%"
        :categories="$categories"
        x-on:tedi:category-change="liveLog('tedi:category-change: ' + $event.detail.categoryId)"
        x-on:tedi:open-change="liveLog('tedi:open-change: ' + $event.detail.open)"
    >
        @foreach ($categories as $category)
            <tedi:category-search-category
                :category="$category['id']"
                x-on:tedi:search="$event.detail.respond(liveLookup({{ \Illuminate\Support\Js::from($category['id']) }}, $event.detail.value, $event.detail.signal), (answer) => answer ? answer.items.length : 0)"
            >
                <x-slot:results>
                    <div>
                        <template x-if="result && result.notice">
                            <tedi:alert type="warning" role="status" style="margin-block-end: 0.75rem"><span x-text="result.notice"></span></tedi:alert>
                        </template>
                        <ul style="list-style: none; margin: 0; padding: 0; display: grid; gap: 0.75rem">
                            <template x-for="item in (result ? result.items : [])" :key="item.id">
                                <li>
                                    <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap">
                                        <tedi:link :underline="false" x-on:click="liveSelect({{ \Illuminate\Support\Js::from($category['id']) }}, item); selectResult(item.title)"><span x-text="item.title"></span></tedi:link>
                                        <template x-if="item.sample"><tedi:status-badge color="warning" variant="bordered" text="Sample" /></template>
                                    </div>
                                    <tedi:text as="div" color="secondary" modifiers="small" x-text="item.meta.join(' · ')" />
                                </li>
                            </template>
                        </ul>
                    </div>
                </x-slot:results>
            </tedi:category-search-category>
        @endforeach
    </tedi:category-search>

    <div style="margin-block-start: 1.5rem; display: grid; gap: 0.5rem">
        <tedi:text as="p" modifiers="bold">Selected</tedi:text>
        <tedi:text as="p" x-show="! liveSelection">Nothing selected yet.</tedi:text>
        <template x-if="liveSelection">
            <div data-live-selection>
                <div x-text="liveSelection.title"></div>
                <tedi:text as="div" color="secondary" modifiers="small" x-text="liveSelection.category + ' · ' + liveSelection.meta.join(' · ') + (liveSelection.sample ? ' · sample, not live data' : '')" />
                <template x-if="liveSelection.url">
                    <tedi:link href="#" x-bind:href="liveSelection.url" target="_blank" rel="noopener" icon-end="open_in_new">Open in Äriregister</tedi:link>
                </template>
            </div>
        </template>
        <tedi:text as="p" modifiers="bold">Events</tedi:text>
        <ol data-live-events style="margin: 0; padding-inline-start: 1.25rem">
            <template x-for="(entry, index) in liveEvents" :key="index + entry.text">
                <li><code x-text="entry.text + (entry.count > 1 ? ' (×' + entry.count + ')' : '')"></code></li>
            </template>
        </ol>
    </div>
</div>

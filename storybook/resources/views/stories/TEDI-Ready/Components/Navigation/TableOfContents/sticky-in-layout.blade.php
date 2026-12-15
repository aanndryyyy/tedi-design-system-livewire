{{--
    Both layouts are in the DOM here (`tedi:show-at` / `tedi:hide-at` toggle
    `display`, where Angular's structural directives remove one), so the
    mobile copy's section and item ids carry an `m-` prefix to stay unique.

    Upstream's TocStickyDemoComponent: `activeId` comes from `scrollSpy`, here
    `tediScrollSpy` — one scope per layout, around its scroll region and TOC.
    The TOC reaches the spy's `activeId` through `x-model.parent` (the TOC root
    has an `activeId` of its own, which plain `x-model` would bind), and an
    item click calls `scrollToSection`. The hidden layout's sections never
    intersect, so its spy idles.
--}}
@storybook([
    'name' => 'Sticky In Layout',
    'order' => 10,
    'status' => 'stable',
])

@php
    $lorem = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor '
        .'incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud '
        .'exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.';
    $chapters = [];
    for ($i = 1; $i <= 30; $i++) {
        $chapter = ['id' => 'chapter-'.$i, 'label' => 'Peatükk '.$i, 'children' => []];
        if ($i === 3) {
            $chapter['children'] = [
                ['id' => 'chapter-3-1', 'label' => 'Peatükk 3.1'],
                ['id' => 'chapter-3-2', 'label' => 'Peatükk 3.2'],
            ];
        }
        $chapters[] = $chapter;
    }
    $ids = collect($chapters)->flatMap(fn ($c) => [$c['id'], ...array_column($c['children'], 'id')])->all();
    $mobileIds = array_map(fn ($id) => 'm-'.$id, $ids);
@endphp

<style>
    .scroll-page {
        height: 30rem;
        overflow-y: auto;
        border: var(--tedi-borders-01) solid var(--card-border-primary);
        border-radius: var(--card-radius-rounded);
    }
    .scroll-page__grid {
        display: grid;
        grid-template-columns: 1fr 16rem;
        gap: 2rem;
        padding: 2rem;
    }
    .scroll-page article > h1,
    .mobile-scroll article > h1 {
        margin-bottom: 1rem;
    }
    .scroll-page__section {
        margin-bottom: 2rem;
    }
    .scroll-page__section p {
        margin: 0.25rem 0 0;
    }
    .mobile-shell {
        display: flex;
        flex-direction: column;
        height: 100vh;
    }
    .mobile-scroll {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding: 2rem;
    }
</style>

{{-- Desktop (lg and up): sticky sidebar inside a bounded scroll region. --}}
<tedi:show-at breakpoint="lg">
    {{-- The region's 2rem top padding keeps a clicked section off its top edge. --}}
    <div x-data="tediScrollSpy({ ids: @js($ids), scrollContainer: '#toc-sticky-page', offset: 32 })">
        <div id="toc-sticky-page" class="scroll-page">
            <div class="scroll-page__grid">
                <article>
                    <tedi:text as="h1" modifiers="h1">Pealkiri</tedi:text>
                    @foreach ($chapters as $chapter)
                        <section id="{{ $chapter['id'] }}" class="scroll-page__section">
                            <tedi:text as="h2" modifiers="h3">{{ $chapter['label'] }}</tedi:text>
                            <tedi:text as="p">{{ $lorem }}</tedi:text>
                            <tedi:text as="p">{{ $lorem }}</tedi:text>
                        </section>
                        @foreach ($chapter['children'] as $child)
                            <section id="{{ $child['id'] }}" class="scroll-page__section">
                                <tedi:text as="h3" modifiers="h4">{{ $child['label'] }}</tedi:text>
                                <tedi:text as="p">{{ $lorem }}</tedi:text>
                            </section>
                        @endforeach
                    @endforeach
                </article>
                <tedi:table-of-contents
                    heading="Sisukord"
                    :active-id="$ids[0]"
                    :scroll-active-into-view="true"
                    sticky-max-height="calc(30rem - 3rem)"
                    x-model.parent="activeId"
                >
                    @foreach ($chapters as $chapter)
                        <tedi:table-of-contents-item :item-id="$chapter['id']">
                            <tedi:link :href="'#'.$chapter['id']" :underline="false" x-on:click.prevent="scrollToSection('{{ $chapter['id'] }}')">{{ $chapter['label'] }}</tedi:link>
                            @if ($chapter['children'])
                                <x-slot:sub-items>
                                    @foreach ($chapter['children'] as $child)
                                        <tedi:table-of-contents-item :item-id="$child['id']">
                                            <tedi:link :href="'#'.$child['id']" :underline="false" x-on:click.prevent="scrollToSection('{{ $child['id'] }}')">{{ $child['label'] }}</tedi:link>
                                        </tedi:table-of-contents-item>
                                    @endforeach
                                </x-slot:sub-items>
                            @endif
                        </tedi:table-of-contents-item>
                    @endforeach
                </tedi:table-of-contents>
            </div>
        </div>
    </div>
</tedi:show-at>

{{-- Below lg: the sidebar collapses into a bottom bar + sheet. --}}
<tedi:hide-at breakpoint="lg">
    {{-- The scroll area's 2rem top padding keeps a clicked section off its top edge. --}}
    <div class="mobile-shell" x-data="tediScrollSpy({ ids: @js($mobileIds), scrollContainer: '#toc-sticky-mobile-scroll', offset: 32 })">
        <div id="toc-sticky-mobile-scroll" class="mobile-scroll">
            <article>
                <tedi:text as="h1" modifiers="h1">Pealkiri</tedi:text>
                @foreach ($chapters as $chapter)
                    <section id="m-{{ $chapter['id'] }}" class="scroll-page__section">
                        <tedi:text as="h2" modifiers="h3">{{ $chapter['label'] }}</tedi:text>
                        <tedi:text as="p">{{ $lorem }}</tedi:text>
                        <tedi:text as="p">{{ $lorem }}</tedi:text>
                    </section>
                    @foreach ($chapter['children'] as $child)
                        <section id="m-{{ $child['id'] }}" class="scroll-page__section">
                            <tedi:text as="h3" modifiers="h4">{{ $child['label'] }}</tedi:text>
                            <tedi:text as="p">{{ $lorem }}</tedi:text>
                        </section>
                    @endforeach
                @endforeach
            </article>
        </div>
        <tedi:table-of-contents-collapsible
            heading="Sisukord"
            :active-id="$mobileIds[0]"
            :sticky="false"
            x-model.parent="activeId"
        >
            @foreach ($chapters as $chapter)
                <tedi:table-of-contents-item :item-id="'m-'.$chapter['id']">
                    <tedi:link :href="'#m-'.$chapter['id']" :underline="false" x-on:click.prevent="scrollToSection('m-{{ $chapter['id'] }}')">{{ $chapter['label'] }}</tedi:link>
                    @if ($chapter['children'])
                        <x-slot:sub-items>
                            @foreach ($chapter['children'] as $child)
                                <tedi:table-of-contents-item :item-id="'m-'.$child['id']">
                                    <tedi:link :href="'#m-'.$child['id']" :underline="false" x-on:click.prevent="scrollToSection('m-{{ $child['id'] }}')">{{ $child['label'] }}</tedi:link>
                                </tedi:table-of-contents-item>
                            @endforeach
                        </x-slot:sub-items>
                    @endif
                </tedi:table-of-contents-item>
            @endforeach
        </tedi:table-of-contents-collapsible>
    </div>
</tedi:hide-at>

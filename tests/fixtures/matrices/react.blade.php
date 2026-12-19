{{--
    Variant matrix for the components ported from @tedi-design-system/react
    (CONVENTIONS.md §13).

    Harvested by IntegrityTest::test_rendered_matrix_classes_exist_in_stylesheet,
    which renders this file and asserts every tedi-* class it emits has a rule
    in dist/tedi.css. So the point is COVERAGE of each prop union, not a
    good-looking page: every interpolated class name must appear at least once.
--}}

{{-- Content / Section --}}
@foreach (['section', 'article', 'aside', 'div'] as $as)
    <tedi:section :as="$as">Sisu</tedi:section>
@endforeach

{{-- Helpers / StretchContent --}}
@foreach (['both', 'horizontal', 'vertical'] as $direction)
    <tedi:stretch-content :direction="$direction"><p>Venitatud</p></tedi:stretch-content>
@endforeach

{{-- Helpers / Affix — every offset on the scale, on every side, in both modes --}}
@foreach (['0', '0.5', '1', '1.5', '2', 'unset'] as $offset)
    <tedi:affix position="fixed" :top="$offset">Fikseeritud</tedi:affix>
    <tedi:affix position="fixed" :bottom="$offset">Fikseeritud</tedi:affix>
    <tedi:affix position="fixed" :left="$offset">Fikseeritud</tedi:affix>
    <tedi:affix position="fixed" :right="$offset">Fikseeritud</tedi:affix>
    <tedi:affix :bottom="$offset">Kleepuv</tedi:affix>
@endforeach
<tedi:affix>Kleepuv vaikimisi</tedi:affix>

{{-- Helpers / ScrollVisibility --}}
@foreach (['left', 'right', 'up', 'down', 'center'] as $animationDirection)
    <tedi:scroll-visibility :animation-direction="$animationDirection">Peidetav</tedi:scroll-visibility>
@endforeach

{{-- Navigation / HashTrigger --}}
<tedi:hash-trigger id="ptk-1">Peatükk</tedi:hash-trigger>

{{-- Form / MultiValueField — both directions, both icon shapes --}}
@foreach (['stack', 'row'] as $tagsDirection)
    @foreach (['primary', 'secondary', 'danger'] as $tagColor)
        <tedi:multi-value-field
            name="v"
            label="Väärtused"
            :values="['Harjumaa', 'Tartumaa', 'Pärnumaa']"
            :tags-direction="$tagsDirection"
            :tag-color="$tagColor"
            :visible-count="2"
            icon="expand_more"
        />
    @endforeach
@endforeach
<tedi:multi-value-field name="v" :values="['A']" icon="expand_more" icon-is-button :icon-button-attributes="['aria-expanded' => 'false']" />
<tedi:multi-value-field name="v" :values="[]" />
<tedi:multi-value-field name="v" :values="['A']" disabled />
<tedi:multi-value-field name="v" label="Väärtused" label-modifiers="nowrap" :values="['A']" show-clear-on-interaction />

{{-- Navigation / CardStepper (react/src/tedi/components/navigation/card-stepper) --}}
@php
    $cardSteps = [
        ['title' => 'Isikuandmed', 'state' => 'completed'],
        ['title' => 'Kontakt', 'description' => 'Kirjeldus', 'state' => 'error', 'sub_steps' => [['title' => 'A', 'current' => true]]],
        ['title' => 'Lisa', 'disabled' => true],
        ['title' => 'Ülevaade'],
    ];
@endphp
<tedi:card-stepper :steps="$cardSteps" :active-step="1" show-status-icon />
<tedi:card-stepper :steps="$cardSteps" :active-step="0" show-navigation counter-position="top" description-position="top" />
<tedi:card-stepper :steps="$cardSteps" :active-step="3" :show-step-number="false" :show-progress="false" :show-step-list="false">
    <x-slot:bottom>Lisa</x-slot:bottom>
</tedi:card-stepper>

{{-- Community / VerticalProgress (react/src/community/components/vertical-progress).
     Every state × isToggable, with and without content. The status circle's
     `tag*` classes are unprefixed, so the harvest skips them;
     VerticalProgressComponentsTest checks them against the stylesheet. --}}
<tedi:vertical-progress>
    @foreach ([null, 'active', 'completed', 'error', 'disabled'] as $i => $state)
        @foreach ([true, false] as $isToggable)
            <tedi:vertical-progress-item :index="$i" :state="$state" :is-toggable="$isToggable" title="Samm">
                @if ($isToggable)<p>Sisu</p>@endif
            </tedi:vertical-progress-item>
        @endforeach
    @endforeach
</tedi:vertical-progress>

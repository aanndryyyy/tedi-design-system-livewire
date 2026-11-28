@storybook([
    'name' => 'Content navigation',
    'order' => 13,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-READY-2.102.102?node-id=65376-125297&m=dev',
    'args' => [],
])

@php
    $senders = ['SK ID Solutions AS', 'Politsei- ja Piirivalveamet', 'Sihtasutus Kutsekoda', 'Siseministeerium', 'Riigi Infosüsteemide Amet'];
@endphp

{{-- Upstream keeps `step` and the selection in component state and resets the
     step on `(openChange)`; here they are a nested Alpine scope, which still
     reaches the sheet's `open`. The title is the header's `title` slot, so it
     can follow `step`. --}}
<style>
    /* A dropdown-style row that spans the sheet, past the body's padding, as in Figma. */
    .tedi-sheet-story__nav-row {
        display: flex;
        gap: var(--layout-grid-gutters-08);
        align-items: center;
        justify-content: space-between;
        width: calc(100% + 2 * var(--tedi-sheet-body-padding));
        margin-inline: calc(-1 * var(--tedi-sheet-body-padding));
        padding: var(--dropdown-item-padding-y) var(--tedi-sheet-body-padding);
        font: inherit;
        color: var(--dropdown-item-default-text);
        text-align: left;
        cursor: pointer;
        background: none;
        border: none;
    }

    .tedi-sheet-story__nav-row:hover {
        color: var(--dropdown-item-hover-text);
        background: var(--dropdown-item-hover-background);
    }

    /* Upstream's if-block leaves the start column `:empty`; Alpine's `x-if` leaves its `<template>`. */
    .tedi-sheet-header__start:has(> template:only-child) {
        display: none;
    }
</style>

<tedi:sheet>
    <tedi:sheet-trigger><tedi:button variant="neutral" icon-start="tune">Filtreeri</tedi:button></tedi:sheet-trigger>
    <div x-data="{ step: 'filters', selected: @js(array_slice($senders, 0, 2)) }" x-effect="if (open) step = 'filters'">
    <tedi:sheet-content>
        <tedi:sheet-header close-button variant="default">
            <x-slot:title><span x-text="step === 'filters' ? 'Filtreerimine' : 'Saatja'">Filtreerimine</span></x-slot:title>
            <x-slot:start><template x-if="step === 'senders'"><tedi:button variant="neutral" size="small" icon-start="arrow_back" icon-only aria-label="Tagasi" title="Tagasi" x-on:click="step = 'filters'" /></template></x-slot:start>
        </tedi:sheet-header>
        <tedi:sheet-body>
            <div x-bind:hidden="step !== 'filters'">
                <button type="button" class="tedi-sheet-story__nav-row" x-on:click="step = 'senders'">
                    <tedi:text as="span">Saatja</tedi:text>
                    <span class="flex align-items-center gap-2">
                        <span x-show="selected.length"><tedi:tag><span x-text="selected.length">2</span></tedi:tag></span>
                        <tedi:icon name="arrow_forward" color="brand" />
                    </span>
                </button>
                <tedi:separator :spacing="1" size="calc(100% + 2 * var(--tedi-sheet-body-padding))" style="margin-inline: calc(-1 * var(--tedi-sheet-body-padding))" />
                <tedi:radio-group name="sheet-filter-status" direction="vertical" aria-label="Kirjade olek">
                    <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-filter-status-all" name="sheet-filter-status" value="option-1" checked /> Kõik</tedi:form.label>
                    <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-filter-status-unread" name="sheet-filter-status" value="option-2" /> Ainult lugemata</tedi:form.label>
                </tedi:radio-group>
                <tedi:separator :spacing="1" size="calc(100% + 2 * var(--tedi-sheet-body-padding))" style="margin-inline: calc(-1 * var(--tedi-sheet-body-padding))" />
                <tedi:radio-group name="sheet-filter-sort" direction="vertical" aria-label="Järjestus">
                    <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-filter-sort-unread" name="sheet-filter-sort" value="option-1" checked /> Lugemata kõige üleval</tedi:form.label>
                    <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-filter-sort-date" name="sheet-filter-sort" value="option-2" /> Kuupäeva järgi</tedi:form.label>
                </tedi:radio-group>
            </div>
            <div hidden x-bind:hidden="step !== 'senders'">
                <tedi:checkbox-group direction="vertical">
                    @foreach ($senders as $index => $sender)
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:checkbox id="sheet-filter-sender-{{ $index }}" name="sheet-filter-senders" :value="$sender" :checked="$index < 2" x-model="selected" /> {{ $sender }}</tedi:form.label>
                    @endforeach
                </tedi:checkbox-group>
            </div>
        </tedi:sheet-body>
        <tedi:sheet-footer full-width x-show="step === 'filters'">
            <tedi:sheet-close><tedi:button variant="secondary">Tühista</tedi:button></tedi:sheet-close>
            <tedi:button>Rakenda</tedi:button>
        </tedi:sheet-footer>
        <tedi:sheet-footer full-width x-show="step === 'senders'" x-cloak>
            <tedi:button variant="secondary" x-on:click="step = 'filters'">Tagasi</tedi:button>
            <tedi:button x-on:click="step = 'filters'">Rakenda</tedi:button>
        </tedi:sheet-footer>
    </tedi:sheet-content>
    </div>
</tedi:sheet>

{{--
    TEDI Vertical Progress Item.
    Port of react/src/community/components/vertical-progress/vertical-progress-item.tsx
    (CONVENTIONS.md §13). Goes inside `tedi:vertical-progress`.

    One step of a multi-step form: a card whose header shows a status circle,
    the title and, for a step the user may reopen, an edit button. The slot is
    the step's content and may be given in any state; which content to show is
    the application's decision, as upstream.

    STATE. `state` is active|completed|error|disabled, or null for a step that
    is none of those. The circle follows upstream's getTagColor / getTagType /
    getIcon: active is a solid primary chevron, completed a solid green check,
    error a solid red exclamation mark, and the rest a ghost chevron. The edit
    button shows when `isToggable` is true and the step is neither active nor
    disabled.

    OPENING A STEP. Upstream's edit button calls the parent's
    `onItemOpen(index)`. Here it dispatches a bubbling `tedi:item-open` DOM
    event with `{ index }` in its detail (the same convention as
    `tedi:step-change` on `tedi:card-stepper`), so listen on the
    `tedi:vertical-progress` with `x-on:tedi:item-open`, inside an Alpine scope
    (a Livewire component or an `x-data` ancestor). It needs Alpine, which
    Livewire ships. `edit-attributes` are merged onto the button for a direct
    binding instead (`['wire:click' => 'open(2)']`). Moving between steps is the
    application's state, as upstream: render the items back with new `state`s.

    COMPOSITION. Upstream's community Card / CardContent, Row / Col and Button
    are rendered with this package's `tedi:card` / `tedi:card-content`, flex
    containers carrying core's `justify-content-*` / `align-items-*` /
    `flex-*` / `gap-*` utilities (core has no `.row` / `.col`), and
    `tedi:link` without underline (Angular's button has no link variant). The
    link's icon is a 16px `tedi:icon` in its slot, as upstream's is, because
    `icon-end` would draw it at 18px; the label gets its own `span` so the
    link's icon margin applies. The circle is React's community Tag class
    list, styled by its vendored sheet under this root's
    `data-tedi-vertical-progress-item` attribute (see
    vertical-progress.composition.scss). The edit label is
    `vertical-progress.edit`.

    Known divergence: upstream pads the card 0.75rem, and the content
    1rem 0 0 on top, below the lg breakpoint, and 1.5rem / 2rem 2.5rem 0
    from it, through CardContent's `lg` breakpoint prop. Breakpoint props are
    not ported (CONVENTIONS.md §7.1), so the base values apply at every width.
--}}
@props([
    /** The item's index, passed back in the `tedi:item-open` event. Required. */
    'index',
    /** The title, as a string or a `title` slot. By design a level-4 heading. Required. */
    'title' => null,
    /** active|completed|error|disabled, or null. */
    'state' => null,
    /** Whether the edit button can reopen the step. Never for an active or disabled step. */
    'isToggable' => true,
    /** Extra attributes merged onto the edit button (e.g. wire:click). */
    'editAttributes' => [],
])

@php
    $isToggableItem = $isToggable && ! in_array($state, ['active', 'disabled'], true);

    $tagColor = match ($state) {
        'active' => 'primary',
        'completed' => 'positive',
        'error' => 'important',
        default => 'default',
    };
    $tagType = in_array($state, ['active', 'completed', 'error'], true) ? 'default' : 'ghost';
    $icon = match ($state) {
        'completed' => 'check',
        'error' => 'exclamation',
        default => 'chevron_right',
    };

    // hasActualContent() ignores HTML comments, so the markers Livewire puts
    // round an @if in a consumer's slot do not count as content.
    $hasContent = $slot->hasActualContent();
@endphp

<tedi:card data-tedi-vertical-progress-item {{ $attributes }}>
    <tedi:card-content :padding="0.75">
        <div class="justify-content-between align-items-center flex-wrap" style="display: flex; column-gap: 1.5rem">
            <div class="align-items-center flex-nowrap gap-3" style="display: flex">
                <div class="tag tag--type-{{ $tagType }} tag--color-{{ $tagColor }} tag--rounded tag--icon-only">
                    <tedi:icon :name="$icon" :size="16" color="inherit" />
                </div>
                <div>{{ $title }}</div>
            </div>
            @if ($isToggableItem)
                <tedi:link
                    :underline="false"
                    x-data
                    x-on:click="$dispatch('tedi:item-open', { index: {{ (int) $index }} })"
                    {{ $attributes->only([])->merge($editAttributes) }}
                ><span>{{ __('tedi::tedi.vertical-progress.edit') }}</span><tedi:icon name="edit" :size="16" color="inherit" /></tedi:link>
            @endif
        </div>
        @if ($hasContent)
            <tedi:card-content :padding="['top' => 1, 'right' => 0, 'bottom' => 0, 'left' => 0]">
                {{ $slot }}
            </tedi:card-content>
        @endif
    </tedi:card-content>
</tedi:card>

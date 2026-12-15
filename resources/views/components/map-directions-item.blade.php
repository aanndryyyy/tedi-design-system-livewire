{{--
    TEDI Map Directions item. One stop of a `tedi:map-directions`.
    Port of `DirectionItem` in
    react/src/community/components/map-components/directions/direction-item.tsx,
    plus the `tedi-directions__item-wrapper` div `Directions` wraps each item
    in (upstream's `cloneElement` pass, CONVENTIONS.md §13.5).

    `id` is upstream's: the item's sortable id, reported in `tedi:change`'s
    `ids` and in the screen reader announcements ("Draggable item <id> …").
    It is not written as a DOM id. Every other attribute goes on the wrapper,
    which is the list's child: put `wire:key` there (`wire:key` on the tag).

    MARKUP is upstream's:
      `tedi-directions__item-wrapper` (data-tedi-map-directions-item="<id>")
        `tedi-directions__item` (the sortable node; `--dragging` and the
        drag transform are set by the behaviour)
          `tedi-directions__content`: the slot, then the drag handle — a
          `tedi-directions__drag-icon` div with useSortable's attributes
          (`role="button"`, `tabindex="0"`, `aria-disabled="false"`,
          `aria-roledescription="sortable"`; `aria-describedby` is written in
          by tedi:map-directions, `aria-pressed` while dragging) around the
          `drag_indicator` icon on a `brand-secondary` background
          the remove button: React's `ClosingButton` (small, 18px icon,
          `aria-label` `tedi::tedi.remove`), here Angular's
          `tedi:closing-button` with `class="tedi-directions__remove"` and
          the label as `aria-label` (no `title`), as React renders it.
    The drop indicator (`tedi-directions__drop-indicator`) is inserted into
    the content by the behaviour while an item is dragged over this one.

    The handle's icon is written out as the `<tedi-icon>` element tedi:icon
    renders for `background-color="brand-secondary"`, with an inline size and
    padding giving React's 12px glyph on a 24px disc (`display: flex`, React's
    `--block` wrapper): tedi:icon draws a
    background only at 16 or 24px, and a `style` passed to it would be a
    second attribute.
--}}
@props([
    /** The item's sortable id (upstream's `id`): reported in `tedi:change` and the announcements. */
    'id' => null,
])

<div {{ $attributes->class(['tedi-directions__item-wrapper']) }} data-tedi-map-directions-item="{{ $id }}">
    <div class="tedi-directions__item">
        <div class="tedi-directions__content">
            {{ $slot }}
            <div
                class="tedi-directions__drag-icon"
                role="button"
                tabindex="0"
                aria-disabled="false"
                aria-roledescription="sortable"
                data-tedi-map-directions-handle
            >{{-- tedi:icon's markup for a brand-secondary background, with React's 12px glyph on a 24px block disc (tedi:icon draws a background only at 16 or 24px). --}}<tedi-icon role="img" aria-hidden="true" style="--_tedi-icon-size: var(--icon-01); --_tedi-icon-bg-padding: calc(var(--icon-01) / 2); display: flex" class="notranslate material-symbols material-symbols--outlined tedi-icon tedi-icon--color-primary tedi-icon--bg tedi-icon--bg-brand-secondary">drag_indicator</tedi-icon></div>
        </div>
        <tedi:closing-button
            class="tedi-directions__remove"
            size="small"
            :icon-size="18"
            :aria-label="__('tedi::tedi.remove')"
            :show-title="false"
            data-tedi-map-directions-remove
        />
    </div>
</div>

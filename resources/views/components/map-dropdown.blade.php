{{--
    TEDI Map Dropdown.
    Port of `MapDropdown` in
    react/src/community/components/map-components/map-dropdown/map-dropdown.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-dropdown` as
    upstream; `tedi:dropdown` is the TEDI-Ready one (CONVENTIONS.md §13.8).

    A trigger and a floating list of option buttons, used by the map family
    (`tedi:map-button`'s `dropdown-items`, and upstream's map accordion and
    colour picker). It is a `role="listbox"` the user moves through with DOM
    focus, not TEDI's ARIA menu (`tedi:dropdown`) — the behaviour is
    `tediMapDropdown` (resources/js/src/map-dropdown.js, which lists what
    upstream's floating-ui hooks do and so what this does).

    API, upstream → Blade:
      `MapDropdown.Trigger` child      the `trigger` slot: ONE element
      `MapDropdown.Content items`      `:items`, upstream's MapDropdownItem
                                       keys: `children` (string or
                                       Htmlable), `isActive`, `isDisabled`;
                                       plus `attributes` for the item button
                                       (`wire:click`, `x-on:click`, …), which
                                       stands in for `onClick`
      `MapDropdown.Content children`   the default slot, used when there are
                                       no items
      `placement`, `layout`,           same names
      `sameWidth`, `isOpen`            `same-width`; `open` (initial state)
      `closeMenuOnClick`               `close-on-item-click`
      `onItemClick`, `onOpenChange`    DOM events, below
      `className`                      `class` (on the panel, as upstream)
      `focusManager`                   not ported: the panel is never modal

    MARKUP. Upstream returns a fragment: the trigger, cloned with the
    reference props, and the panel in a FloatingPortal. Here:
      - a `display: contents` `<span>` root holds the Alpine scope and the
        trigger's listeners (click, ArrowDown / ArrowUp), so it adds no box.
        Every attribute but `class` lands on it (event listeners);
      - the trigger slot's first element gets the reference props written
        into its opening tag server-side: `x-ref="trigger"`, `tabindex="0"`,
        `role="combobox"`, `aria-haspopup="listbox"`, `aria-expanded`
        (live) and, while open, `aria-controls`. They are written first, so
        they win over the same attributes on the element, as floating-ui's
        merged reference props do — except `tabindex`, which is only added
        when the element has none. The trigger must not be an Alpine root
        (`x-data`): its `x-ref` would register in its own scope;
      - the panel (`tedi:map-dropdown-panel`) in a `<template x-teleport="body">`,
        upstream's portal.
    Because of the wrapper and the template sibling, the trigger is not a
    plain child of the surrounding markup: structural selectors
    (`:first-child`, `:last-child`) see the wrapper. `tedi:map-button`
    renders its own dropdown without either, which is why it is not built on
    this component.

    EVENTS, bubbling from the root:
      `tedi:item-click`    detail `{ index }` — after the item's own
                           handlers. upstream's onItemClick (minus the item
                           object and the event)
      `tedi:open-change`   detail `{ open }` — on every open or close.
                           Upstream does not call onOpenChange when an item
                           click closes the list; here it fires then too.

    DIVERGENCES (README): Enter / Space on an item activate it once, as a
    native button, and close the list (upstream runs the item's handler from
    both its keydown and its click and leaves the list open). Escape does not
    close the list, as upstream (`useDismiss({ escapeKey: false })`).
--}}
@props([
    /** Upstream's MapDropdownItem[]: ['children' => …, 'isActive' => bool, 'isDisabled' => bool, 'attributes' => array]. Without items the default slot is the content. */
    'items' => null,
    /** floating-ui placement: top|bottom|left|right, each with -start|-end. */
    'placement' => 'bottom-start',
    /** column|row — how the items are laid out. */
    'layout' => 'column',
    /** Close the list when an item is clicked. Upstream's `closeMenuOnClick`. */
    'closeOnItemClick' => true,
    /** Make the list as wide as the trigger. */
    'sameWidth' => false,
    /** Render open (initial state only; the list is client state). Upstream's controlled `isOpen`. */
    'open' => false,
])

@php
    $listId = \Tedi\Livewire\Tedi::id('tedi-map-dropdown');
    $trigger = $trigger ?? null;

    // The reference props, written into the trigger's opening tag.
    $triggerHtml = $trigger ? trim((string) $trigger) : '';
    // floating-ui's default tabIndex 0 yields to the trigger's own.
    $hasTabindex = (bool) preg_match('/^<[a-zA-Z][\w:-]*(?:[^>"\']|"[^"]*"|\'[^\']*\')*?\stabindex\s*=/i', $triggerHtml);
    $referenceProps = 'x-ref="trigger" '.($hasTabindex ? '' : 'tabindex="0" ').'role="combobox" aria-haspopup="listbox" '
        .'aria-expanded="'.($open ? 'true' : 'false').'" x-bind:aria-expanded="open ? \'true\' : \'false\'" '
        .'x-bind:aria-controls="open ? '.e(\Illuminate\Support\Js::from($listId)).' : null"';
    $triggerHtml = preg_replace('/^<([a-zA-Z][a-zA-Z0-9:-]*)/', '<$1 '.$referenceProps, $triggerHtml, 1);

    $config = [
        'placement' => $placement,
        'closeOnItemClick' => (bool) $closeOnItemClick,
        'sameWidth' => (bool) $sameWidth,
        'open' => (bool) $open,
    ];
@endphp

<span
    {{ $attributes->except('class') }}
    style="display: contents"
    x-data="tediMapDropdown(@js($config))"
    x-on:click="if ($refs.trigger && $refs.trigger.contains($event.target)) triggerClick()"
    x-on:keydown="if ($refs.trigger && $refs.trigger.contains($event.target)) triggerKeydown($event)"
>{!! $triggerHtml !!}<template x-teleport="body"><tedi:map-dropdown-panel
    :items="$items"
    :layout="$layout"
    :placement="$placement"
    :id="$listId"
    :class="$attributes->get('class')"
>{{ $slot }}</tedi:map-dropdown-panel></template></span>

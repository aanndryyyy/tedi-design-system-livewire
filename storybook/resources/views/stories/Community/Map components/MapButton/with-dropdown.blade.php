@storybook([
    'name' => 'With Dropdown',
    'order' => 6,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=2-214&m=dev',
    'args' => [
        'children' => 'Text',
        'size' => 'default',
        'icon' => 'straighten',
        'iconSize' => '',
        'selected' => false,
        'hideLabel' => false,
        'tooltipContent' => '',
        'showDropdownIndicator' => false,
        'isActive' => false,
        'isHovered' => false,
        'underline' => false,
        'isLoading' => false,
        'disabled' => false,
        'tooltipContentSet' => false,
    ],
    'argTypes' => [
        'children' => ['control' => 'text', 'description' => 'The label: shown under the icon, or only to assistive technology with `hideLabel`. Required (the default slot).'],
        'size' => ['control' => 'inline-radio', 'options' => ['default', 'small'], 'description' => 'Size of the button: `default` – standard size, `small` – smaller button for compact UIs.', 'table' => ['defaultValue' => ['summary' => 'default'], 'type' => ['summary' => 'default | small']]],
        'icon' => ['control' => 'text', 'description' => 'Name of the icon to display above the label (e.g., Material Symbols name). Replaced by a spinner while `isLoading` is `true`.'],
        'iconSize' => ['control' => 'select', 'options' => ['', 8, 12, 16, 18, 24, 36, 48], 'description' => 'Size of the icon displayed on the button.'],
        'selected' => ['control' => 'boolean', 'description' => 'Whether the button is in a selected state. Useful for toggles or filter-style buttons.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'hideLabel' => ['control' => 'boolean', 'description' => 'If `true`, hides the label visually (icon-only button). The label stays in the accessible name, so `children` is required for the button to be named.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'tooltipContent' => ['control' => 'text', 'description' => 'Content to show in a tooltip on hover or focus (with `hideLabel`). Defaults to the label; an empty string turns the tooltip off.'],
        'showDropdownIndicator' => ['control' => 'boolean', 'description' => 'Renders the dropdown indicator arrow in the bottom-right corner without wiring up a dropdown.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'isActive' => ['control' => 'boolean', 'description' => 'Forces the active (pressed) look.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'isHovered' => ['control' => 'boolean', 'description' => 'Forces the hover look.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'underline' => ['control' => 'boolean', 'description' => 'Underlines the label.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'isLoading' => ['control' => 'boolean', 'description' => 'Shows a spinner in place of the icon; the button is aria-busy and ignores clicks.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'disabled' => ['control' => 'boolean', 'description' => 'Disables the button.', 'table' => ['defaultValue' => ['summary' => 'false']]],
        'tooltipContentSet' => ['table' => ['disable' => true]],
    ],
])

{{-- Upstream's items log to the console from onClick; here each item's
     `attributes` carry the same handler. Item children are `tedi:text` with
     an inline icon, as upstream's Text + Icon. --}}
@php
    $item = fn (string $icon, string $text) => new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render(
        '<tedi:text as="p" color="inherit"><tedi:icon :name="$icon" :size="16" /> {{ $text }}</tedi:text>',
        ['icon' => $icon, 'text' => $text],
    ));
    $dropdownItems = [
        ['children' => $item('radio_button_unchecked', 'Mõõda ringina'), 'isActive' => true, 'attributes' => ['x-on:click' => "console.log('Item 1 clicked')"]],
        ['children' => $item('polyline', 'Mõõda joonena'), 'attributes' => ['x-on:click' => "console.log('Item 2 clicked')"]],
        ['children' => $item('check_box_outline_blank', 'Mõõda ala'), 'attributes' => ['x-on:click' => "console.log('Item 3 clicked')"]],
    ];
@endphp

<tedi:map-button
    :size="$size"
    :icon="$icon ?: null"
    :icon-size="$iconSize === '' ? null : (int) $iconSize"
    :selected="(bool) $selected"
    :hide-label="(bool) $hideLabel"
    :tooltip-content="$tooltipContentSet ? $tooltipContent : null"
    :show-dropdown-indicator="(bool) $showDropdownIndicator"
    :is-active="(bool) $isActive"
    :is-hovered="(bool) $isHovered"
    :underline="(bool) $underline"
    :is-loading="(bool) $isLoading"
    :disabled="(bool) $disabled"
    :dropdown-items="$dropdownItems"
>{{ $children }}</tedi:map-button>

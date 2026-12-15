@storybook([
    'name' => 'Dropdown Indicator Only',
    'order' => 7,
    'status' => 'stable',
    'design' => 'https://www.figma.com/design/3DIVbgDcC0R4qgqWhZMfvw/Veera-Map-Design-System?node-id=2-214&m=dev',
    'args' => [
        'children' => 'Text',
        'size' => 'default',
        'icon' => 'map',
        'iconSize' => 24,
        'selected' => false,
        'hideLabel' => true,
        'tooltipContent' => '',
        'showDropdownIndicator' => true,
        'isActive' => false,
        'isHovered' => false,
        'underline' => false,
        'isLoading' => false,
        'disabled' => false,
        'tooltipContentSet' => true,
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

{{-- Upstream sets tooltipContent to '' to drop the tooltip; tooltipContentSet
     tells the template the empty string is meant, not "unset". --}}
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
>{{ $children }}</tedi:map-button>

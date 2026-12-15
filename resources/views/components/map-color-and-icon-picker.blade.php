{{--
    TEDI Map Color and Icon Picker.
    Port of `ColorAndIconPicker` in
    react/src/community/components/map-components/color-and-icon-picker/color-and-icon-picker.tsx
    (CONVENTIONS.md §13; React's community tree). Named
    `map-color-and-icon-picker` per CONVENTIONS.md §13.8.

    A label, a swatch / icon trigger that opens a `tedi:map-dropdown` of the
    options (or, with `show-inline`, the options as a row of buttons), and a
    hidden input carrying the selected value.

    API, upstream → Blade:
      `options`          `:options`, upstream's VisualOption keys: `value`,
                         `label`, `color` (type color), `icon` (type icon)
      `selectedValue`    `selected-value`: the initial selection (default the
                         first option). `x-model` / `wire:model` on the tag
                         make it controlled (`x-modelable="selected"`)
      `onSelect`         the `tedi:select` DOM event, detail `{ value }`
      `type`             same (`color` | `icon`)
      `label`            `label` (the text) and `required` (LabelProps'
                         `children` / `required`)
      `name`             same: the hidden input's name, and the default `id`
      `layout`,          same names (`layout`, `show-labels`, `show-inline`)
      `showLabels`,
      `showInline`
      `className`        upstream declares it and never applies it. Every
                         attribute but the props lands on the root here
                         (`x-model`, `x-on:tedi:select`, …)

    MARKUP. Upstream returns a fragment: `Label` (`for` = name), then the
    dropdown (or the inline listbox), then `<input type="hidden">`. Here a
    `display: contents` div root holds the three and the Alpine scope.
      - label: `tedi:form.label` (Angular's, `tedi-label tedi-label--secondary`),
        `for` = `id`;
      - trigger: React's `<Button noStyle className=…>`: a
        `<button type="button" class="tedi-btn--no-style
        tedi-color-and-icon-picker no-print">` (the `noStyle` reset is
        restated in map-button/no-style.composition.scss), holding the
        `tedi-color-and-icon-picker__visual--selected` div (`--none` for the
        `none` value; the colour as an inline background, or the option's
        icon) and the `arrow_drop_down` icon. tedi:map-dropdown writes the
        combobox props into it;
      - the list: tedi:map-dropdown's panel, `layout` as given, with
        `tedi-color-and-icon-picker__wrapper` unless `show-labels`. Each
        option is a `tedi-map-dropdown__item` button (`--active` when
        selected) holding upstream's `tedi-color-and-icon-picker__dropdown-item`
        div (`role="option"`, `aria-selected`) and either the swatch
        (`tedi-color-and-icon-picker__visual` `--active` / `--none` /
        `--color|icon`) or, with `show-labels`, the icon
        (`tedi-visual-option__icon`) and the label;
      - inline: a `tedi-color-and-icon-picker__wrapper
        tedi-color-and-icon-picker__inline` `role="listbox"` of swatch
        buttons (`role="option"`, `aria-selected`). Upstream's
        `tedi-color-and-icon-picker__layout--<layout>` has no rule, so CSS
        Modules drop it and so does the port.
    Icons carry `data-name="icon"`, which React's Icon renders and the
    vendored module's `[data-name='icon']` colour rules select.

    BEHAVIOUR is tedi:map-dropdown's (`tediMapDropdown`): the active option
    takes focus on open, the arrows move through the options and wrap, Enter
    and Space choose, an outside press or Tab closes, Escape does not. A
    choice updates the trigger, the `--active` classes, `aria-selected` and
    the hidden input, and dispatches `tedi:select` from the root.

    DIVERGENCES (README):
      - the trigger has an `id` (= `name` unless given), so the label's `for`
        names it; upstream's `for` points at no element, leaving the combobox
        unnamed. Inline, the label gets `id="<id>-label"` and the listbox's
        `aria-labelledby` names it (upstream's names the missing `name` id);
      - `aria-expanded` follows the open state. Upstream's trigger hard-codes
        `aria-expanded="false"`, which overrides floating-ui's;
      - the option buttons carry `aria-selected`, and without `show-labels`
        an `aria-label` (the option's `label`, else its `value`): upstream's
        swatch options have no accessible name;
      - Enter chooses and closes, as Space does (tedi:map-dropdown's
        divergence; upstream's Enter leaves the list open).
--}}
@props([
    /** Upstream's VisualOption[]: ['value' => string, 'label' => ?string, 'color' => ?string, 'icon' => ?string]. */
    'options' => [],
    /** The initially selected value; falls back to the first option. `x-model` / `wire:model` on the tag make it controlled. */
    'selectedValue' => null,
    /** color|icon — swatches or icons. */
    'type' => 'color',
    /** The label text (LabelProps `children`). */
    'label' => null,
    /** Show the label's required asterisk (LabelProps `required`). */
    'required' => false,
    /** The hidden input's name; also the default id. */
    'name' => null,
    /** The trigger's id, which the label's `for` names. Defaults to `name`. */
    'id' => null,
    /** row|column — how the options are laid out. */
    'layout' => 'row',
    /** List the options with their icon and label instead of swatches. */
    'showLabels' => false,
    /** Render the options inline as a row of buttons, without a dropdown. */
    'showInline' => false,
])

@php
    $options = array_values(array_filter(is_array($options) ? $options : [], 'is_array'));
    $id = $id ?? $name;
    $isColor = $type === 'color';
    $isIcon = $type === 'icon';

    // `options.find(...) || options[0]`.
    $selectedOption = collect($options)->firstWhere('value', $selectedValue) ?? ($options[0] ?? null);
    $initial = $selectedValue ?? ($selectedOption['value'] ?? null);
    $selectedIsNone = ($selectedOption['value'] ?? null) === 'none';

    // What the trigger needs to redraw itself for any value.
    $visuals = [];
    foreach ($options as $option) {
        $visuals[(string) $option['value']] = ['color' => $option['color'] ?? null, 'icon' => $option['icon'] ?? null];
    }

    $state = [
        'selected' => $initial,
        'visuals' => (object) $visuals,
        'first' => $options[0]['value'] ?? null,
    ];

    // The swatch class list shared by the dropdown and inline options.
    $swatchClasses = fn (array $option, bool $active) => [
        'tedi-color-and-icon-picker__visual',
        'tedi-color-and-icon-picker__visual--active' => $active,
        'tedi-color-and-icon-picker__visual--none' => ($option['value'] ?? null) === 'none',
        'tedi-color-and-icon-picker__visual--color' => $isColor,
        'tedi-color-and-icon-picker__visual--icon' => $isIcon,
    ];
    $swatchStyle = fn (array $option) => (($option['value'] ?? null) !== 'none' && $isColor && ! empty($option['color']))
        ? 'background-color: '.$option['color']
        : null;
@endphp

<div
    {{ $attributes }}
    style="display: contents"
    x-data="{
        ...@js($state),
        _pickerRoot: null,
        init() { this._pickerRoot = this.$el },
        selectedVisual() { return this.visuals[this.selected] || this.visuals[this.first] || {} },
        choose(value) {
            this.selected = value;
            this._pickerRoot.dispatchEvent(new CustomEvent('tedi:select', { detail: { value: value }, bubbles: true }));
        },
    }"
    x-modelable="selected"
>
    <tedi:form.label
        :for="$id"
        :required="(bool) $required"
        :id="$showInline && $id ? $id.'-label' : null"
    >{{ $label }}</tedi:form.label>
    @if ($showInline)
        <div
            class="tedi-color-and-icon-picker__wrapper tedi-color-and-icon-picker__inline"
            role="listbox"
            @if ($id) aria-labelledby="{{ $id }}-label" @endif
        >
            @foreach ($options as $option)
                @php $active = ($option['value'] ?? null) === $initial; @endphp
                <button
                    type="button"
                    @class($swatchClasses($option, $active))
                    @if ($style = $swatchStyle($option)) style="{{ $style }}" @endif
                    aria-label="{{ $option['label'] ?? $option['value'] }}"
                    aria-selected="{{ $active ? 'true' : 'false' }}"
                    role="option"
                    x-on:click="choose(@js($option['value']))"
                    x-bind:class="{ 'tedi-color-and-icon-picker__visual--active': selected === @js($option['value']) }"
                    x-bind:aria-selected="selected === @js($option['value']) ? 'true' : 'false'"
                >
                    @if ($isIcon && ! empty($option['icon']))
                        <tedi:icon :name="$option['icon']" class="tedi-visual-option__icon" data-name="icon" />
                    @endif
                </button>
            @endforeach
        </div>
    @else
        <tedi:map-dropdown :layout="$layout" :class="$showLabels ? null : 'tedi-color-and-icon-picker__wrapper'">
            <x-slot:trigger><button
                type="button"
                @if ($id) id="{{ $id }}" @endif
                class="tedi-btn--no-style tedi-color-and-icon-picker no-print"
            ><div
                @class([
                    'tedi-color-and-icon-picker__visual--selected',
                    'tedi-color-and-icon-picker__visual--none' => $selectedIsNone,
                ])
                @if ($isColor && ! empty($selectedOption['color'])) style="background-color: {{ $selectedOption['color'] }}" @endif
                x-bind:class="{ 'tedi-color-and-icon-picker__visual--none': (visuals[selected] ? selected : first) === 'none' }"
                @if ($isColor) x-bind:style="{ backgroundColor: selectedVisual().color || '' }" @endif
            >@if ($isIcon)<tedi:icon :name="$selectedOption['icon'] ?? ''" data-name="icon" x-text="selectedVisual().icon || ''" />@endif</div><tedi:icon name="arrow_drop_down" data-name="icon" /></button></x-slot:trigger>
            @foreach ($options as $option)
                @php $active = ($option['value'] ?? null) === $initial; @endphp
                <button
                    type="button"
                    tabindex="-1"
                    role="option"
                    @class([
                        'tedi-map-dropdown__item',
                        'tedi-map-dropdown__item--active' => $active,
                    ])
                    @if ($active) data-active @endif
                    data-tedi-map-dropdown-item
                    @unless ($showLabels) aria-label="{{ $option['label'] ?? $option['value'] }}" @endunless
                    aria-selected="{{ $active ? 'true' : 'false' }}"
                    x-on:mousemove="itemHover($el)"
                    x-on:click="choose(@js($option['value']))"
                    x-bind:class="{ 'tedi-map-dropdown__item--active': selected === @js($option['value']) }"
                    x-bind:data-active="selected === @js($option['value']) ? '' : null"
                    x-bind:aria-selected="selected === @js($option['value']) ? 'true' : 'false'"
                ><div
                    class="tedi-color-and-icon-picker__dropdown-item"
                    role="option"
                    aria-selected="{{ $active ? 'true' : 'false' }}"
                    x-bind:aria-selected="selected === @js($option['value']) ? 'true' : 'false'"
                >
                    @if ($showLabels)
                        <div class="tedi-color-and-icon-picker__dropdown-item">
                            @if ($isIcon && ! empty($option['icon']))
                                <tedi:icon :name="$option['icon']" class="tedi-visual-option__icon" data-name="icon" />
                            @endif
                            {{ $option['label'] ?? $option['value'] }}
                        </div>
                    @else
                        <div
                            @class($swatchClasses($option, $active))
                            @if ($style = $swatchStyle($option)) style="{{ $style }}" @endif
                            x-bind:class="{ 'tedi-color-and-icon-picker__visual--active': selected === @js($option['value']) }"
                        >
                            @if ($isIcon && ! empty($option['icon']))
                                <tedi:icon :name="$option['icon']" color="secondary" data-name="icon" />
                            @endif
                        </div>
                    @endif
                </div></button>
            @endforeach
        </tedi:map-dropdown>
    @endif
    @if ($name)
        <input type="hidden" name="{{ $name }}" value="{{ $initial }}" x-bind:value="selected">
    @endif
</div>

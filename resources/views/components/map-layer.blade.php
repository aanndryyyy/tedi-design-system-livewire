{{--
    TEDI Map Layer.
    Port of `MapLayer` in
    react/src/community/components/map-components/map-layer/map-layer.tsx
    (CONVENTIONS.md §13; React's community tree). Named `map-layer`, as
    upstream.

    A tree of map layer toggles under a "select all" checkbox: checkbox
    layers (with per-row hover actions), select layers (`tedi:map-select`)
    and plain group labels, nested through `children`.

    API, upstream → Blade:
      `items`            `:items`, upstream's LayerOption[]: each
                         `['id', 'label', 'type' => checkbox|select|label,
                         'children' => […]]`, plus for checkboxes
                         `defaultChecked`, and for selects `options`
                         (`[['label', 'value'], …]`), `placeholder` and
                         `defaultValue` (`['label', 'value']` or the value)
      `selectAllLabel`   `select-all-label` (default "Kõik kihid", as
                         upstream: untranslated)
    Upstream has no change callback; this port dispatches
    `tedi:layers-change` (detail `{ checked, selects }`) from the root.

    MARKUP is upstream's:
      - `<div class="tedi-map-layer">` >
        `tedi-map-layer__select-all` (the "select all" checkbox, id
        `select-all`, value `all`; or, when no item anywhere is a checkbox,
        the label as bold primary text) and a second
        `<div class="tedi-map-layer">` (plus `tedi-map-layer--no-checkboxes`)
        holding the items. The vendored rules draw the tree lines on
        `.tedi-map-layer > .tedi-map-layer__item`.
      - each item (`tedi:map-layer-item`): `tedi-map-layer__item` >
        `tedi-map-layer__row` holding the checkbox (id and name the item id,
        `value=""`) or the select, and for a checkbox
        `tedi-map-layer__actions`: four icon-only buttons (download, edit,
        info, more_horiz), shown on hover, with no handlers, as upstream.
        Then the children, one level deeper. Upstream's
        `tedi-map-layer__level-<n>` has no rule and is dropped by CSS Modules.
      - a `label` item holds `tedi-map-layer__item` > `tedi-map-layer__label`
        and its children. Upstream then renders the same children a second
        time after it (duplicate ids); they are rendered once here.

    React's `Checkbox` (input, indicator and label in a grid row) is this
    package's `tedi:checkbox` in a `tedi:form.label`, as the checkbox
    stories compose it; "select all"'s indeterminate state is set on the
    input (`el.indeterminate`). React's link-style icon buttons
    (`<Button visualType="link" icon=…>`) have no Angular button variant;
    they are `tedi:link` buttons with only the 18px icon and no underline,
    named by `aria-label` (upstream: hidden text "Download", "Edit", "Info",
    "Show more actions").

    STATE (`tediMapLayer`, resources/js/src/map-layer.js, which lists
    upstream's check rules) is client state seeded from the items.
--}}
@props([
    /** Upstream's LayerOption[] (see above). */
    'items' => [],
    /** Label of the "select all" checkbox (or of the bold heading without checkboxes). */
    'selectAllLabel' => 'Kõik kihid',
])

@php
    $items = array_values((array) $items);
    $checks = [];
    $selects = [];
    $toTree = function (array $nodes) use (&$toTree, &$checks, &$selects): array {
        $tree = [];
        foreach ($nodes as $node) {
            $type = $node['type'] ?? 'checkbox';
            if ($type === 'checkbox') {
                $checks[$node['id']] = (bool) ($node['defaultChecked'] ?? false);
            }
            if ($type === 'select' && isset($node['defaultValue'])) {
                $default = $node['defaultValue'];
                $selects[$node['id']] = (string) (is_array($default) ? ($default['value'] ?? '') : $default);
            } elseif ($type === 'select') {
                $selects[$node['id']] = '';
            }
            $tree[] = ['id' => $node['id'], 'type' => $type, 'children' => $toTree(array_values($node['children'] ?? []))];
        }
        return $tree;
    };
    $tree = $toTree($items);
    $hasCheckboxes = $checks !== [];
    $allChecked = ! in_array(false, $checks, true);
    $someChecked = in_array(true, $checks, true) && ! $allChecked;
    $config = ['tree' => $tree, 'checks' => (object) $checks, 'selects' => (object) $selects];
@endphp

<div {{ $attributes->class(['tedi-map-layer']) }} x-data="tediMapLayer(@js($config))">
    <div class="tedi-map-layer__select-all">
        @if ($hasCheckboxes)
            <tedi:form.label color="primary" class="flex align-items-center gap-2">
                <tedi:checkbox
                    id="select-all"
                    name="select-all"
                    value="all"
                    :checked="$allChecked"
                    x-bind:checked="allChecked()"
                    x-effect="$el.indeterminate = someChecked()"
                    x-on:change="selectAll($event.target.checked)"
                />
                {{ $selectAllLabel }}
            </tedi:form.label>
        @else
            <tedi:text color="primary" modifiers="bold">{{ $selectAllLabel }}</tedi:text>
        @endif
    </div>
    <div @class(['tedi-map-layer', 'tedi-map-layer--no-checkboxes' => ! $hasCheckboxes])>
        @foreach ($items as $item)
            <tedi:map-layer-item :item="$item" />
        @endforeach
    </div>
</div>

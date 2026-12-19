{{--
    TEDI SideNav Dropdown Item.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-dropdown-item/sidenav-dropdown-item.component.{ts,html}
    (Angular 11.0.0).

    Angular 11's selector is `li[tedi-sidenav-dropdown-item]`, so the root is a
    literal `<li tedi-sidenav-dropdown-item>` carrying the class list. (Before
    11 it was a `<tedi-sidenav-dropdown-item>` host around an inner `<li>`.)

    A 2nd-level item. Given a `children` slot holding a
    `tedi:sidenav.dropdown-list`, it is also the parent of a 3rd level (this
    replaces the removed `tedi:sidenav.dropdown-group`):

      - on the expanded desktop nav its children open in a secondary sidenav
        beside the nav (a link parent stays a link with a separate toggle
        button, a non-link parent's whole row is the toggle);
      - on the collapsed rail (where it already sits in its item's secondary
        sidenav) they expand inline;
      - on mobile every parent drills into its own view from its whole row; a
        link parent's page opens from that view.

    Blade cannot select the nested list out of the default slot, hence the
    named `children` slot. Upstream's `contentChildren` reads become:

    | Angular                                         | Blade                                 |
    |-------------------------------------------------|---------------------------------------|
    | `contentChild(SideNavDropdownListComponent)`    | the `children` slot                   |
    | `children().showTitle()`                        | reported by `tedi:sidenav.dropdown-list` (View\SidenavMarkers) |
    | `nestedItems().some(item => item.selected())`   | a selected dropdown item in `children` |
    | `textContent()` (read off the DOM)              | the slot's text                       |

    The 3rd level's open state lives on the nav's Alpine scope
    (`openDropdownItem`, or the inline set on the collapsed rail); it starts
    closed, except in a mobile drawer that starts open on the current page
    (`openSelectedLevel()`), or when the port-only `open` prop says so.

    In a collapsible nav the expanded (secondary) and collapsed (inline)
    markup have the same elements, and Alpine switches the classes, the
    toggle's icon and the secondary sidenav's header. In a mobile nav the
    parent renders both its closed row (a button) and its open row, and
    Alpine shows the one that applies.

    `route` is Angular's `[routerLink]`; with no Angular router it renders as an
    ordinary `href` and takes precedence over `href`, as upstream.
--}}
@props([
    /** Is navigation item selected? */
    'selected' => false,
    /** URL of a plain link. */
    'href' => null,
    /** Router link upstream; rendered as a plain href here, taking precedence over `href`. */
    'route' => null,
    /** Where the link opens, e.g. `_blank`. */
    'target' => null,
    /** The link's `rel`; with `target="_blank"` it defaults to `noopener noreferrer`. */
    'rel' => null,
    /** Port-only: whether a parent's children start open. */
    'open' => null,
])
@aware([
    'collapsible' => false,
    'defaultCollapsed' => false,
    'mobile' => false,
    'mobileOpen' => false,
])

@php
    use Illuminate\Support\HtmlString;
    use Illuminate\Support\Js;
    use Tedi\Livewire\Tedi;
    use Tedi\Livewire\View\SidenavMarkers;

    $isLink = (bool) ($route || $href);
    $linkHref = $route ?: $href;
    $linkRel = $rel ?? ($target === '_blank' ? 'noopener noreferrer' : null);

    $childrenHtml = isset($children) ? (string) $children : '';
    $hasChildren = trim($childrenHtml) !== '';
@endphp

@if (! $hasChildren)
    <li
        tedi-sidenav-dropdown-item
        {{ $attributes->class([
            'tedi-sidenav-dropdown-item',
            'tedi-sidenav-dropdown-item--selected' => $selected,
        ]) }}
    >
        @if ($isLink)
            <a
                href="{{ $linkHref }}"
                @if ($target) target="{{ $target }}" @endif
                @if ($linkRel) rel="{{ $linkRel }}" @endif
                class="tedi-sidenav-dropdown-item__trigger"
                @if ($selected) aria-current="page" @endif
            >{{ $slot }}</a>
        @else
            <div class="tedi-sidenav-dropdown-item__trigger">{{ $slot }}</div>
        @endif
    </li>
@else
@php
    $listReport = SidenavMarkers::take('dropdown-list', $childrenHtml) ?? [];
    $showTitle = (bool) ($listReport['showTitle'] ?? true);
    $nestedSelected = SidenavMarkers::hasClass($childrenHtml, 'tedi-sidenav-dropdown-item--selected');

    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $slot), ENT_QUOTES | ENT_HTML5)));
    $panelId = Tedi::id('tedi-sidenav-secondary');

    $isCollapsed = $collapsible && $defaultCollapsed && ! $mobile;
    $isOpen = (bool) ($open ?? ($mobile && $mobileOpen && $nestedSelected));

    // The server's mode; a collapsible nav switches between the two desktop ones in Alpine.
    $isDrillable = $mobile;
    $hasSecondary = ! $mobile && ! $isCollapsed;
    $isInline = ! $mobile && $isCollapsed;
    $dynamic = ! $mobile && $collapsible;

    $holdsCurrentPage = $hasSecondary && ! $selected && $nestedSelected;
    $isSecondaryOpen = $hasSecondary && $isOpen;
    $rowSelected = $selected || $holdsCurrentPage || ($isSecondaryOpen && ! $isLink);
    $toggleLabel = __('tedi::tedi.sidenav.toggleSubmenu', ['value' => $text]);

    $js = [
        'selected' => $selected ? 'true' : 'false',
        'nested' => $nestedSelected ? 'true' : 'false',
        'link' => $isLink ? 'true' : 'false',
    ];
    // holdsCurrentPage() and the row's selected state, in Alpine.
    $holdsJs = "(sidenavDdSecondary && ! {$js['selected']} && {$js['nested']})";
    $rowSelectedJs = "{$js['selected']} || {$holdsJs} || (sidenavDdSecondaryOpen && ! {$js['link']})";
@endphp
    <li
        tedi-sidenav-dropdown-item
        {{ $attributes->class([
            'tedi-sidenav-dropdown-parent',
            'tedi-sidenav-dropdown-parent--plain' => ! $isLink,
            'tedi-sidenav-dropdown-parent--secondary' => $hasSecondary,
            'tedi-sidenav-dropdown-parent--open' => $isOpen,
        ]) }}
        x-data="tediSidenavDropdownItem({
            id: @js($panelId),
            open: @js($isOpen),
            selectedLevel: @js($nestedSelected),
        })"
        x-bind:class="{
            'tedi-sidenav-dropdown-parent--secondary': sidenavDdSecondary,
            'tedi-sidenav-dropdown-parent--open': sidenavDdOpen,
        }"
    >
        @if ($mobile)
            {{-- Closed: the whole row drills into the item's view. --}}
            <button
                type="button"
                @class([
                    'tedi-sidenav-dropdown-item',
                    'tedi-sidenav-dropdown-parent__row',
                    'tedi-sidenav-dropdown-parent__row--trigger',
                    'tedi-sidenav-dropdown-parent__row--drillable',
                    'tedi-sidenav-dropdown-item--selected' => $selected,
                ])
                aria-expanded="false"
                x-show="! sidenavDdOpen"
                @if ($isOpen) style="display: none" @endif
                x-on:click="sidenavDdToggle()"
            >
                <span class="tedi-sidenav-dropdown-item__trigger">{{ $slot }}</span>
                <tedi:icon name="chevron_right" class="tedi-sidenav-item__caret" color="inherit" />
            </button>
            {{-- Open: the row heads the view; a link parent's page opens from it. --}}
            <div
                @class([
                    'tedi-sidenav-dropdown-item',
                    'tedi-sidenav-dropdown-parent__row',
                    'tedi-sidenav-dropdown-parent__row--drillable',
                    'tedi-sidenav-dropdown-item--selected' => $selected,
                ])
                x-show="sidenavDdOpen"
                @unless ($isOpen) style="display: none" @endunless
            >
                @if ($isLink)
                    <a
                        href="{{ $linkHref }}"
                        @if ($target) target="{{ $target }}" @endif
                        @if ($linkRel) rel="{{ $linkRel }}" @endif
                        class="tedi-sidenav-dropdown-item__trigger"
                        @if ($selected) aria-current="page" @endif
                    >{{ $slot }}</a>
                @else
                    <div class="tedi-sidenav-dropdown-item__trigger">{{ $slot }}</div>
                @endif
            </div>
        @elseif (! $isLink)
            {{-- A non-link parent: its whole row is the toggle. --}}
            <button
                type="button"
                @class([
                    'tedi-sidenav-dropdown-item',
                    'tedi-sidenav-dropdown-parent__row',
                    'tedi-sidenav-dropdown-parent__row--trigger',
                    'tedi-sidenav-dropdown-parent__row--secondary' => $hasSecondary,
                    'tedi-sidenav-dropdown-parent__row--inline' => $isInline,
                    'tedi-sidenav-dropdown-item--selected' => $rowSelected,
                ])
                aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                @if ($hasSecondary) aria-controls="{{ $panelId }}" @endif
                @if ($holdsCurrentPage) aria-current="true" @endif
                x-on:click="sidenavDdToggle()"
                x-bind:aria-expanded="sidenavDdOpen ? 'true' : 'false'"
                @if ($dynamic)
                    x-bind:class="{
                        'tedi-sidenav-dropdown-parent__row--secondary': sidenavDdSecondary,
                        'tedi-sidenav-dropdown-parent__row--inline': sidenavDdInline,
                        'tedi-sidenav-dropdown-item--selected': {{ $rowSelectedJs }},
                    }"
                    x-bind:aria-controls="sidenavDdSecondary ? {{ Js::from($panelId) }} : null"
                    x-bind:aria-current="{{ $holdsJs }} ? 'true' : null"
                @else
                    x-bind:class="{ 'tedi-sidenav-dropdown-item--selected': {{ $rowSelectedJs }} }"
                @endif
            >
                <span class="tedi-sidenav-dropdown-item__trigger">{{ $slot }}</span>
                <tedi:icon
                    :name="$isInline ? 'expand_more' : 'chevron_right'"
                    class="tedi-sidenav-item__caret"
                    color="inherit"
                    :data-open="$isInline ? ($isOpen ? 'true' : 'false') : null"
                    x-text="sidenavDdInline ? 'expand_more' : 'chevron_right'"
                    x-bind:data-open="sidenavDdInline ? (sidenavDdOpen ? 'true' : 'false') : null"
                />
            </button>
        @else
            {{-- A link parent stays a link; a separate button opens its children. --}}
            <div
                @class([
                    'tedi-sidenav-dropdown-item',
                    'tedi-sidenav-dropdown-parent__row',
                    'tedi-sidenav-dropdown-parent__row--secondary' => $hasSecondary,
                    'tedi-sidenav-dropdown-parent__row--inline' => $isInline,
                    'tedi-sidenav-dropdown-item--selected' => $rowSelected,
                ])
                @if ($dynamic)
                    x-bind:class="{
                        'tedi-sidenav-dropdown-parent__row--secondary': sidenavDdSecondary,
                        'tedi-sidenav-dropdown-parent__row--inline': sidenavDdInline,
                        'tedi-sidenav-dropdown-item--selected': {{ $rowSelectedJs }},
                    }"
                @endif
            >
                <a
                    href="{{ $linkHref }}"
                    @if ($target) target="{{ $target }}" @endif
                    @if ($linkRel) rel="{{ $linkRel }}" @endif
                    class="tedi-sidenav-dropdown-item__trigger"
                    @if ($selected) aria-current="page" @elseif ($holdsCurrentPage) aria-current="true" @endif
                    @if ($dynamic && ! $selected)
                        x-bind:aria-current="{{ $holdsJs }} ? 'true' : null"
                    @endif
                >{{ $slot }}</a>
                <button
                    type="button"
                    class="tedi-sidenav-dropdown-parent__toggle"
                    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
                    @if ($hasSecondary) aria-controls="{{ $panelId }}" @endif
                    aria-label="{{ $toggleLabel }}"
                    x-on:click="sidenavDdToggle()"
                    x-bind:aria-expanded="sidenavDdOpen ? 'true' : 'false'"
                    @if ($dynamic)
                        x-bind:aria-controls="sidenavDdSecondary ? {{ Js::from($panelId) }} : null"
                    @endif
                >
                    <tedi:icon
                        :name="$isInline ? 'expand_more' : 'chevron_right'"
                        class="tedi-sidenav-item__caret"
                        color="inherit"
                        :data-open="$isInline ? ($isOpen ? 'true' : 'false') : null"
                        x-text="sidenavDdInline ? 'expand_more' : 'chevron_right'"
                        x-bind:data-open="sidenavDdInline ? (sidenavDdOpen ? 'true' : 'false') : null"
                    />
                </button>
            </div>
        @endif
        <div
            @class([
                'tedi-sidenav-dropdown-parent__panel',
                'tedi-sidenav-dropdown-parent__panel--secondary' => $hasSecondary,
                'tedi-sidenav-dropdown-parent__panel--open' => $isSecondaryOpen,
            ])
            @if ($hasSecondary)
                id="{{ $panelId }}"
                role="group"
                aria-labelledby="{{ $panelId }}-title"
            @endif
            @unless ($mobile)
                x-bind:class="{
                    'tedi-sidenav-dropdown-parent__panel--secondary': sidenavDdSecondary,
                    'tedi-sidenav-dropdown-parent__panel--open': sidenavDdSecondaryOpen,
                }"
                x-bind:style="sidenavDdPanelStyle"
            @endunless
            @if ($dynamic)
                x-bind:id="sidenavDdSecondary ? {{ Js::from($panelId) }} : null"
                x-bind:role="sidenavDdSecondary ? 'group' : null"
                x-bind:aria-labelledby="sidenavDdSecondary ? {{ Js::from($panelId.'-title') }} : null"
            @endif
        >
            @unless ($mobile)
                <div
                    class="tedi-sidenav-dropdown-parent__panel-header"
                    @if ($dynamic)
                        x-show="sidenavDdSecondary"
                        @unless ($hasSecondary) style="display: none" @endunless
                    @endif
                >
                    {{-- Hidden, the title still names the panel. --}}
                    <span class="tedi-sidenav-dropdown-parent__panel-title" id="{{ $panelId }}-title" @unless ($showTitle) hidden @endunless>{{ $text }}</span>
                    <tedi:closing-button size="small" x-on:click="sidenavDdClose(true)" />
                </div>
            @endunless
            {{ new HtmlString($childrenHtml) }}
        </div>
    </li>
@endif

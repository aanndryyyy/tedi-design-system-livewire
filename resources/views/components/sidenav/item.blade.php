{{--
    TEDI SideNav Item.
    Port of angular/src/tedi/components/layout/sidenav/sidenav-item/sidenav-item.component.{ts,html}
    (Angular 11.0.0).

    Angular 11's selector is the attribute form `li[tedi-sidenav-item]`, so the
    root is a literal `<li tedi-sidenav-item>` carrying the class list, placed
    in a `tedi:sidenav.list`. (Before 11 it was a `<tedi-sidenav-item>` host
    around an inner `<li>`.)

    The item's dropdown goes in the `dropdown` slot (upstream projects
    `ul[tedi-sidenav-dropdown]` into its wrapper; Blade cannot select from the
    default slot), holding one `tedi:sidenav.dropdown`. Whether the item has a
    dropdown is whether that slot was given.

    What Angular reads at runtime, and where it comes from here:

    | Angular                                    | Blade                                  |
    |--------------------------------------------|----------------------------------------|
    | `contentChild(SideNavDropdownComponent)`   | the `dropdown` slot                    |
    | `dropdown.open()` (seeded from `defaultOpen` / `selected` / a selected dropdown item) | resolved by `tedi:sidenav.dropdown` and reported back (View\SidenavMarkers); `open` overrides it |
    | `dropdown.showTitle()`                     | reported back by `tedi:sidenav.dropdown` |
    | `textContent()` (read off the DOM)         | `label`, else the slot's text          |
    | `SideNavService.isCollapsed()` / `isMobile()` / … | `@aware` of the nav's props, then the nav's Alpine scope |

    COLLAPSIBLE NAVS render both the expanded trigger (`.tedi-sidenav-item__trigger`)
    and the collapsed one (in a `tedi:tooltip`), and Alpine shows the one that
    applies, because a linked item with a dropdown is a link plus a caret
    button when expanded but a single button when collapsed. In a MOBILE nav
    an item with a dropdown renders both its trigger and the heading it turns
    into once drilled open (a group title, or the item's own link).

    `route` is Angular's `[routerLink]`; with no Angular router it renders as an
    ordinary `href` and takes precedence over `href`, as upstream.

    The tooltip on the collapsed rail opens on hover after the nav's
    `tooltip-delay` and stays shut while any item's dropdown is open
    (`tooltipEnabled()`).
--}}
@props([
    /** Is navigation item selected? */
    'selected' => false,
    /** Name of the item icon. */
    'icon' => null,
    /** URL of a plain link. */
    'href' => null,
    /** Router link upstream; rendered as a plain href here, taking precedence over `href`. */
    'route' => null,
    /** Where the link opens, e.g. `_blank`. */
    'target' => null,
    /** The link's `rel`; with `target="_blank"` it defaults to `noopener noreferrer`. */
    'rel' => null,
    /** Whether the dropdown starts expanded on the expanded desktop nav; unset, it follows `selected` (its own or a dropdown item's). */
    'defaultOpen' => null,
    /** Shorter label shown on the collapsed rail. */
    'collapsedLabel' => null,
    /** Plain-text label for the tooltip, the secondary sidenav's title and the back button. Defaults to the slot's text. */
    'label' => null,
    /** Port-only: the dropdown's initial open state in any mode, overriding the seeding above. */
    'open' => null,
])
@aware([
    'collapsible' => false,
    'defaultCollapsed' => false,
    'mobile' => false,
    'mobileOpen' => false,
    'showMobileHeadingIcon' => false,
    'tooltipDelay' => 300,
])

@php
    use Illuminate\Support\HtmlString;
    use Illuminate\Support\Js;
    use Tedi\Livewire\Tedi;
    use Tedi\Livewire\View\SidenavMarkers;

    $isCollapsed = $collapsible && $defaultCollapsed && ! $mobile;
    $isLink = (bool) ($route || $href);
    $linkHref = $route ?: $href;
    $linkRel = $rel ?? ($target === '_blank' ? 'noopener noreferrer' : null);

    $text = $label ?? trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $slot), ENT_QUOTES | ENT_HTML5)));

    $dropdownHtml = isset($dropdown) ? (string) $dropdown : '';
    $hasDropdown = trim($dropdownHtml) !== '';
    $report = $hasDropdown ? (SidenavMarkers::take('dropdown', $dropdownHtml) ?? []) : [];
    $isOpen = $hasDropdown && (bool) ($report['open'] ?? false);
    $showTitle = (bool) ($report['showTitle'] ?? true);
    $hasSelectedChild = (bool) ($report['hasSelected'] ?? false);
    $dropdownHtml = SidenavMarkers::fill('label', $dropdownHtml, e($text));

    $panelId = Tedi::id('tedi-sidenav-item-panel');

    // isCollapsedLabelInText(): the full text already says the short label.
    $collapsedLabelInText = false;
    if ($collapsedLabel !== null && trim($collapsedLabel) !== '') {
        $escaped = preg_quote(trim($collapsedLabel), '/');
        $collapsedLabelInText = (bool) preg_match('/(^|[^\p{L}\p{N}])'.$escaped.'($|[^\p{L}\p{N}])/iu', $text);
    }

    $hasSelected = $selected || $hasSelectedChild;

    // Which branches this item renders (see the header).
    $modes = $mobile ? ['mobile'] : ($collapsible ? ['expanded', 'collapsed'] : ['expanded']);

    $ariaCurrent = $selected ? 'page' : null;
    $openJs = '$data.sidenavItemOpen';

    // The trigger for each branch: upstream's `buttonOrLink` template.
    $buttonOrLink = [];
@endphp
@foreach ($modes as $mode)
@php
    $asButton = ! $isLink || ($hasDropdown && $mode !== 'expanded');
    $controls = $mode === 'collapsed' && $hasDropdown ? $panelId : null;
    ob_start();
@endphp
@if ($asButton)
<button
    type="button"
    class="tedi-sidenav-item__title"
    x-on:click="sidenavItemToggle()"
    @if ($hasDropdown)
        aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
        x-bind:aria-expanded="{{ $openJs }} ? 'true' : 'false'"
    @endif
    @if ($controls) aria-controls="{{ $controls }}" @endif
>
    @if ($icon)<tedi:icon :name="$icon" color="white" class="tedi-sidenav-item__icon" />@endif
    @if ($collapsedLabel)<span class="tedi-sidenav-item__collapsed-label" @if ($collapsedLabelInText) aria-hidden="true" @endif>{{ $collapsedLabel }}</span>@endif
    <span class="tedi-sidenav-item__text">{{ $slot }}</span>
    @if ($hasDropdown)
        <tedi:icon
            name="expand_more"
            class="tedi-sidenav-item__caret"
            color="white"
            :data-open="$isOpen ? 'true' : 'false'"
            x-bind:data-open="$data.sidenavItemOpen ? 'true' : 'false'"
        />
    @endif
</button>
@else
<a
    class="tedi-sidenav-item__title"
    href="{{ $linkHref }}"
    @if ($target) target="{{ $target }}" @endif
    @if ($linkRel) rel="{{ $linkRel }}" @endif
    @if ($ariaCurrent) aria-current="{{ $ariaCurrent }}" @endif
>
    @if ($icon)<tedi:icon :name="$icon" color="white" class="tedi-sidenav-item__icon" />@endif
    @if ($collapsedLabel)<span class="tedi-sidenav-item__collapsed-label" @if ($collapsedLabelInText) aria-hidden="true" @endif>{{ $collapsedLabel }}</span>@endif
    <span class="tedi-sidenav-item__text">{{ $slot }}</span>
</a>
@if ($hasDropdown)
<button
    type="button"
    class="tedi-sidenav-item__caret-button"
    aria-expanded="{{ $isOpen ? 'true' : 'false' }}"
    x-bind:aria-expanded="{{ $openJs }} ? 'true' : 'false'"
    x-on:click="sidenavItemToggle()"
>
    <span class="sr-only">{{ __('tedi::tedi.sidenav.toggleSubmenu', ['value' => $text]) }}</span>
    <div class="tedi-sidenav-item__caret-container">
        <tedi:icon
            name="expand_more"
            class="tedi-sidenav-item__caret"
            color="white"
            :data-open="$isOpen ? 'true' : 'false'"
            x-bind:data-open="$data.sidenavItemOpen ? 'true' : 'false'"
        />
    </div>
</button>
@endif
@endif
@php
    $buttonOrLink[$mode] = new HtmlString(trim(ob_get_clean()));
@endphp
@endforeach

<li
    tedi-sidenav-item
    {{ $attributes->class([
        'tedi-sidenav-item',
        'tedi-sidenav-item--selected' => $selected || ($isCollapsed && $isOpen),
        SidenavMarkers::placeholder('hidden') => $mobile && ! $isOpen,
    ]) }}
    x-data="tediSidenavItem({
        id: @js($panelId),
        hasDropdown: @js($hasDropdown),
        open: @js($isOpen),
        reopen: @js($hasDropdown && $defaultOpen !== false && $hasSelected),
        selectedLevel: @js($hasDropdown && $hasSelectedChild),
        text: @js($text),
    })"
    x-bind:class="{
        'tedi-sidenav-item--selected': @js((bool) $selected) || (sidenavItemCollapsedSecondary && sidenavItemOpen),
        'tedi-sidenav-item--hidden': !! $data.tediSidenavMobileItemOpen && ! sidenavItemOpen,
    }"
>
    @if ($mobile)
        @if ($hasDropdown)
            {{-- The heading the item becomes once drilled open (isMobileItemOpen() && dropdown.open()). --}}
            @if (! $isLink)
                <div
                    class="tedi-sidenav-group-title"
                    x-show="sidenavItemOpen"
                    @unless ($isOpen) style="display: none" @endunless
                >
                    <div class="tedi-sidenav-group-title__text">
                        @if ($showMobileHeadingIcon && $icon)
                            <tedi:icon class="tedi-sidenav-group-title__icon" :name="$icon" :size="16" color="inherit" />
                        @endif
                        @if ($collapsedLabel)<span class="tedi-sidenav-item__collapsed-label" @if ($collapsedLabelInText) aria-hidden="true" @endif>{{ $collapsedLabel }}</span>@endif
                        <span class="tedi-sidenav-item__text">{{ $slot }}</span>
                    </div>
                </div>
            @else
                <a
                    class="tedi-sidenav-item__link"
                    href="{{ $linkHref }}"
                    @if ($target) target="{{ $target }}" @endif
                    @if ($linkRel) rel="{{ $linkRel }}" @endif
                    @if ($ariaCurrent) aria-current="{{ $ariaCurrent }}" @endif
                    x-show="sidenavItemOpen"
                    @unless ($isOpen) style="display: none" @endunless
                >
                    @if ($showMobileHeadingIcon && $icon)<tedi:icon :name="$icon" color="white" class="tedi-sidenav-item__icon" />@endif
                    @if ($collapsedLabel)<span class="tedi-sidenav-item__collapsed-label" @if ($collapsedLabelInText) aria-hidden="true" @endif>{{ $collapsedLabel }}</span>@endif
                    <span class="tedi-sidenav-item__text">{{ $slot }}</span>
                </a>
            @endif
            <div
                class="tedi-sidenav-item__trigger"
                x-show="! sidenavItemOpen"
                @if ($isOpen) style="display: none" @endif
            >{{ $buttonOrLink['mobile'] }}</div>
        @else
            <div class="tedi-sidenav-item__trigger">{{ $buttonOrLink['mobile'] }}</div>
        @endif
    @elseif ($collapsible)
        <div
            class="tedi-sidenav-item__trigger"
            x-show="! $data.tediSidenavCollapsed"
            @if ($isCollapsed) style="display: none" @endif
        >{{ $buttonOrLink['expanded'] }}</div>
        <tedi:tooltip
            position="right"
            :delay="$tooltipDelay"
            open-with="hover"
            x-show="$data.tediSidenavCollapsed"
            x-effect="if (open && ! $data.tediSidenavTooltipEnabled) hide()"
            :style="$isCollapsed ? null : 'display: none'"
        >
            <tedi:tooltip-trigger class="tedi-sidenav-item__tooltip-trigger">
                <div class="tedi-sidenav-item__trigger">{{ $buttonOrLink['collapsed'] }}</div>
            </tedi:tooltip-trigger>
            <tedi:tooltip-content>{{ $text }}</tedi:tooltip-content>
        </tedi:tooltip>
    @else
        <div class="tedi-sidenav-item__trigger">{{ $buttonOrLink['expanded'] }}</div>
    @endif

    @php
        $secondary = $isCollapsed && $hasDropdown;
        $dynamicPanel = ! $mobile && $collapsible && $hasDropdown;
    @endphp
    <div
        @class([
            'tedi-sidenav-dropdown-wrapper',
            'tedi-sidenav-dropdown-wrapper--secondary' => $isCollapsed,
            'tedi-sidenav-dropdown-wrapper--open' => $isCollapsed && $isOpen,
        ])
        @if ($secondary)
            id="{{ $panelId }}"
            role="group"
            aria-labelledby="{{ $panelId }}-title"
        @endif
        @if (! $mobile && $collapsible)
            x-bind:class="{
                'tedi-sidenav-dropdown-wrapper--secondary': sidenavItemCollapsedSecondary,
                'tedi-sidenav-dropdown-wrapper--open': sidenavItemCollapsedSecondary && sidenavItemOpen,
            }"
            x-bind:style="sidenavItemPanelStyle"
        @endif
        @if ($dynamicPanel)
            x-bind:id="sidenavItemCollapsedSecondary ? {{ Js::from($panelId) }} : null"
            x-bind:role="sidenavItemCollapsedSecondary ? 'group' : null"
            x-bind:aria-labelledby="sidenavItemCollapsedSecondary ? {{ Js::from($panelId.'-title') }} : null"
        @endif
    >
        @if ($dynamicPanel)
            <div
                class="tedi-sidenav-item__panel-header"
                x-show="sidenavItemCollapsedSecondary"
                @unless ($isCollapsed) style="display: none" @endunless
            >
                {{-- Hidden, the title still names the panel. --}}
                <span class="tedi-sidenav-item__panel-title" id="{{ $panelId }}-title" @unless ($showTitle) hidden @endunless>{{ $text }}</span>
                <tedi:closing-button size="small" x-on:click="sidenavItemToggle()" />
            </div>
        @endif
        {{ new HtmlString($dropdownHtml) }}
    </div>
    @if ($isOpen && $text !== '')
        {{ SidenavMarkers::report('open-item', ['text' => $text]) }}
    @endif
</li>

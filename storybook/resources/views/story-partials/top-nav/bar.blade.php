{{--
    Upstream's `bar(ariaLabel, items, inputs)`: a navigation that stays a bar at
    any width and is as wide as its items. `$items` (and `$panel`, the
    full-width submenu) are Blade SOURCE, rendered inside the nav so that the
    items' `aware` sees it; `$vars` are their variables. `$fit`, `$textSize`
    and `$submenuTextSize` are the nav's props. The `mousedown.stop` is upstream's `storyTopNavScope`: a press
    inside one example must not reach the others, which would take it for a
    press outside and close their submenu.
--}}
<div class="{{ $class ?? 'story-top-nav-bar' }}" x-data x-on:mousedown.stop>
    <tedi:top-nav
        :aria-label="$ariaLabel"
        :max-width="$maxWidth ?? 'none'"
        :submenu-fit="$fit ?? 'full'"
        :text-size="$textSize ?? 'default'"
        :submenu-text-size="$submenuTextSize ?? 'default'"
    >
        {!! \Illuminate\Support\Facades\Blade::render($items, $vars ?? []) !!}
        <x-slot:submenu>{!! isset($panel) ? \Illuminate\Support\Facades\Blade::render($panel, $vars ?? []) : '' !!}</x-slot:submenu>
    </tedi:top-nav>
</div>

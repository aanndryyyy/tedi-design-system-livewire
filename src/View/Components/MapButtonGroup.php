<?php

namespace Tedi\Livewire\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Illuminate\View\Factory;

/**
 * `tedi:map-button-group` — the third class component (CONVENTIONS.md §5,
 * "Exception: class components"). Its view, the markup and the React port
 * notes, is resources/views/components/map-button-group.blade.php.
 *
 * It is a class for the form field's reason, in React's terms: upstream's
 * ButtonGroup `cloneElement`s every MapButton child to add
 * `tedi-button-group__item` (plus `--active`) and to wrap its
 * click. A Blade parent cannot touch a child's markup, and an anonymous parent
 * cannot tell its children anything either: its template runs after its slot,
 * and `@aware` only sees attributes the consumer wrote. A constructor runs
 * before the slot, so this component puts one marker in its data frame,
 * `mapButtonGroup`, and `tedi:map-button` looks it up with
 * `getConsumableComponentData()` (the lookup `@aware` makes) to render itself
 * as a group item.
 *
 * data() carries only that marker and the attribute bag: every prop below is
 * a constructor parameter and reaches the view through render(), so no prop
 * of the group leaks into a descendant's `@aware`.
 */
class MapButtonGroup extends Component
{
    /** The constructor parameters, which never reach the attribute bag. */
    public const PROPS = ['direction', 'stretch', 'ariaLabel', 'prefix', 'suffix', 'prefixClass', 'suffixClass'];

    /** The marker `tedi:map-button` looks for; see the class comment. */
    public bool $mapButtonGroup = true;

    /** The resolved props, handed to the view in render(). */
    private array $props;

    /** Private, so it never becomes view data. */
    private Factory $viewFactory;

    public function __construct(
        Factory $viewFactory,
        /** horizontal|vertical — the layout direction. */
        mixed $direction = 'horizontal',
        /** Stretch the group to its parent's width, every item equally wide. */
        mixed $stretch = false,
        /** Accessible name of the group (`role="group"`); required when there is no visible label. */
        mixed $ariaLabel = null,
        /** Text shown before the buttons. */
        mixed $prefix = null,
        /** Text shown after the buttons. */
        mixed $suffix = null,
        /** Extra class on the prefix cell (upstream's `prefixClassName`). */
        mixed $prefixClass = null,
        /** Extra class on the suffix cell (upstream's `suffixClassName`). */
        mixed $suffixClass = null,
    ) {
        $this->viewFactory = $viewFactory;

        $this->props = [
            'direction' => $direction === 'vertical' ? 'vertical' : 'horizontal',
            'stretch' => (bool) $stretch,
            'ariaLabel' => $ariaLabel,
            'prefix' => $prefix,
            'suffix' => $suffix,
            'prefixClass' => $prefixClass,
            'suffixClass' => $suffixClass,
        ];
    }

    public function render(): View
    {
        return $this->viewFactory->make('tedi::components.map-button-group', $this->props);
    }
}

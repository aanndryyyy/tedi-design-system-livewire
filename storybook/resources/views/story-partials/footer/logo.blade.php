{{--
    Footer stories: upstream's `story-logo-placeholder` — a grey "Logo" box,
    horizontal while the enclosing footer is in its mobile layout, smaller
    with $compact.
--}}
@php
    $compact = $compact ?? false;
    $box = 'display: flex; align-items: center; justify-content: center; background: var(--general-surface-primary);';
@endphp
<span
    style="{{ $box }} {{ $compact ? 'width: 7rem; height: 2.5rem;' : 'width: 4rem; height: 7rem;' }}"
    @unless ($compact)
        x-bind:style="$data.tediFooterMobile === true ? { width: '9rem', height: '5.1875rem' } : { width: '4rem', height: '7rem' }"
    @endunless
><tedi:text :modifiers="['small', 'italic']" color="tertiary">Logo</tedi:text></span>

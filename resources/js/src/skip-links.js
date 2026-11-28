/**
 * tediSkipLinks — move focus to the element a skip link names.
 *
 * Port of angular/src/tedi/components/layout/skip-links/skip-links.component.ts
 * `handleClick()` (Angular 10.0.0-rc.32, #806), bound to the root's `click`.
 *
 * Upstream focuses the target itself rather than letting the browser follow
 * the fragment, because an app's `<base href="/">` would turn `#id` into a link
 * to the home page. The same holds for a Blade layout with a `<base>` tag.
 * Without the bundle the links still work as plain fragment links, which is
 * the right fallback.
 *
 * - A click that is already handled, or carries a modifier key (new tab or
 *   window), is left alone, as is a link whose `target` is not `_self`.
 * - The id is tried as written, then URI-decoded, as the browser's own
 *   fragment navigation does: `#%C3%B5ige` finds `id="õige"`.
 * - An open mobile sidenav covers the page, so it is closed unless the target
 *   is inside it. Upstream asks `SideNavService.isMobileDrawerOpen()`; here an
 *   open drawer is a sidenav toggle with `aria-expanded="true"`, and closing it
 *   is the `tedi-sidenav:toggle { open: false }` event the sidenav listens to.
 * - A target that is not focusable gets `tabindex="-1"` and the
 *   `tedi-skip-links__target` class (no focus ring) until it loses focus; both
 *   are removed again on blur, the tabindex only if it was added here.
 */
const decodeId = (id) => {
    try {
        return decodeURIComponent(id);
    } catch (e) {
        return id;
    }
};

const hasModifierKey = (event) => event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;

const opensInCurrentTab = (link) => (link.getAttribute('target') || '_self').toLowerCase() === '_self';

export function skipLinks() {
    return {
        handleClick(event) {
            if (event.defaultPrevented || hasModifierKey(event)) return;

            const link = event.target.closest("a[href^='#']");
            const href = link ? link.getAttribute('href') : null;

            if (!link || !href || !opensInCurrentTab(link)) return;

            const id = href.slice(1);
            const target = document.getElementById(id) || document.getElementById(decodeId(id));

            if (!target) return;

            event.preventDefault();

            if (document.querySelector('button[tedi-sidenav-toggle][aria-expanded="true"]') && !target.closest('.tedi-sidenav')) {
                window.dispatchEvent(new CustomEvent('tedi-sidenav:toggle', { detail: { open: false } }));
            }

            if (target.tabIndex < 0) {
                const addedTabIndex = !target.hasAttribute('tabindex');
                if (addedTabIndex) target.setAttribute('tabindex', '-1');
                target.classList.add('tedi-skip-links__target');
                target.addEventListener(
                    'blur',
                    () => {
                        target.classList.remove('tedi-skip-links__target');
                        if (addedTabIndex) target.removeAttribute('tabindex');
                    },
                    { once: true },
                );
            }

            target.focus();
        },
    };
}

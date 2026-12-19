/**
 * TEDI × Livewire — optional behaviour bundle. ENTRY POINT.
 *
 * Most interactive components in this package declare their behaviour inline
 * with Alpine (`x-data` / `x-on`) directly in their Blade template, so they need
 * no registration here. This file exists for behaviours that are too large to
 * inline, and is emitted by the @tediScripts directive.
 *
 * Alpine itself is NOT bundled: Livewire already ships it. If you use these
 * components without Livewire, include Alpine yourself before this file.
 *
 * This file is the entry point only — every behaviour lives in `src/`, and
 * `npm run build:js` bundles them with esbuild into a single classic
 * (non-module) `dist/tedi.js`. Consumers still load one plain <script>; the
 * split is a source-organisation change and nothing more. See CONVENTIONS.md §8.
 *
 *   src/breakpoint.js         tediBreakpoint — matchMedia visibility (hide-at / show-at)
 *   src/position.js           placement maths, no Alpine and no DOM writes
 *   src/overlay.js            tediOverlay — open/close, dismissal, positioning
 *   src/dropdown.js           tediDropdown — tediOverlay + the ARIA menu keyboard layer
 *   src/filter.js             tediFilter — tediOverlay + the filter's listbox layer
 *   src/form-field.js         tediFormField — the clear button's live visibility and reset
 *   src/file-upload.js        tediFileUpload — file-upload's selection pipeline (accept / maxSize / validator, duplicates, rejected files, summary), picker, label naming and announcements
 *   src/announcer.js          root-level screen-reader announcements, no Alpine (file-upload, toast-container)
 *   src/progress-bar.js       tediProgressBar — opt-in throttled value announcements
 *   src/multiselect.js        tediMultiselect — tediOverlay + the multiselect's listbox layer
 *   src/search.js             tediSearch — tediOverlay + the search autocomplete's combobox layer
 *   src/modal.js              tediModal
 *   src/carousel.js           tediCarousel
 *   src/table-of-contents.js  tediTableOfContents, tediTableOfContentsCollapsible
 *   src/scroll-visibility.js  tediScrollVisibility — hide/reveal past a scroll threshold
 *   src/hash-trigger.js       tediHashTrigger — scroll to the element the URL hash names
 *   src/sheet.js              tediSheet, tediSheetGroup — the bottom sheet: open/close, focus, drag and snap points, multi-sheet navigation
 *   src/process-timeline.js   tediProcessTimeline — horizontal process timeline falls back to vertical when it overflows
 *   src/rating.js             tediRating — the rating's hover preview and live selected/caption state
 *   src/footer.js             tediFooter, tediFooterBottom, tediFooterList — the footer's mobile layout below its breakpoint, the bottom strip's and the list's separator dots
 *   src/date-field.js         tediDateField, tediTimeField — resolve a breakpoint-name date-field / time-field `modal` (popover vs modal)
 *   src/field-overlay.js      tediFieldOverlay — CDK connected-position placement (flip, fallback, hideOnScroll), Escape and outside-press dismissal for the date-field / time-field panel
 *   src/picker-events.js      no Alpine: the calendar / date-field / time-picker / time-field controls' DOM events (select, prev / next, view change, open / close, clear), one delegated document listener
 *   src/pagination.js         tediPagination — the compact pager below md and its option-picker modals
 *   src/toast-container.js    tediToastContainer + window.TediToast — ToastService: spawn, time, pause and announce toasts
 *   src/number-field.js       tediNumberField — the step buttons, their live disabled state and the value announcement
 *   src/dock-panel.js         tediDockPanel, tediDockPanelSheet — the community dock panel: collapse, events, mobile sheet presentation, resizable mode
 *   src/resizer.js            tediResizer — the community resizer: mouse drag of a box's width or height between limits
 *   src/split-pane.js         tediSplitPane — the community split pane: divider drag, touch and keyboard, ratio events
 *   src/sidenav.js            tediSidenav, tediSidenavItem, tediSidenavDropdownItem — upstream's SideNavService on the nav's scope: collapse, open items and 3rd levels, mobile drawer (scroll lock, focus trap, drill-down), the secondary sidenav's position and dismissal
 *   src/skip-links.js         tediSkipLinks — focus the element a skip link names, closing an open mobile sidenav
 *   src/file-dropzone.js      tediFileDropzone — the TEDI-Ready dropzone's selection pipeline (duplicates, accept / maxSize / validator, rejected files), drag and drop, label naming, announcements and focus after removal
 *   src/file-selection.js     the pure helpers file-upload and file-dropzone share (accept matching, rejection summary, input files)
 *   src/upload-results.js     no Alpine: file-upload's and file-dropzone's upload-result messages (uploaded / failed) from two looks at the server's list
 *   src/inline-edit.js        tediInlineEdit — enter, commit and cancel an inline edit: keys, focus-out, revert, focus return
 *   src/scroll-spy.js         tediScrollSpy — which section is being read (a TOC's activeId) and scrollToSection(id)
 *   src/text-editor.js        tediTextEditor — the text editor's LOADER only: imports dist/tedi-text-editor.js
 *                             (Quill + the editor, built from resources/js/text-editor.js) on first use
 *   src/category-search.js    tediCategorySearch, tediCategorySearchCategory — the community category search: categories, text and filter searches through DOM events, the panel and the mobile modal
 *   src/tabs-list.js          tediTabsList — the tab list's "More" dropdown and scroll fades
 *   src/slider.js             tediSlider — the slider's live value, progress fill, dragging state and thumb tooltip
 *   src/map-dropdown.js       tediMapDropdown — tediOverlay + the community map dropdown's list navigation (map-dropdown, map-button)
 *   src/map-accordion.js      tediMapAccordion, tediMapAccordionContent — the community map accordion's open list, expander and height animation
 *   src/map-layer.js          tediMapLayer — the community map layer tree's checkbox / select state
 *   src/map-sheet.js          tediMapSheet — the deprecated community map sheet: slide timers, dismissal, peek-mode drag
 *   src/base-map-selection.js tediBaseMapSelection — the community base map selection's trigger breakpoint and transparency state
 *   src/map-comparison.js     tediMapComparison — the community map comparison's divider: pointer drag and the md axis switch
 *   src/map-timeline.js       tediMapTimeline — the community map timeline's needle: track click and head drag
 *   src/map-directions.js     tediMapDirections — the community map directions: pointer and keyboard reordering, remove, swap, announcements
 *   src/top-nav.js            tediTopNav — the top nav's open submenu, dismissal, Tab order through a full-width submenu and the content-width submenu's viewport fit
 */
import { breakpoint } from './src/breakpoint.js';
import { carousel } from './src/carousel.js';
import { categorySearch, categorySearchCategory } from './src/category-search.js';
import { dateField, timeField } from './src/date-field.js';
import { footer, footerBottom, footerList } from './src/footer.js';
import { fieldOverlay } from './src/field-overlay.js';
import { installPickerEvents } from './src/picker-events.js';
import { dockPanel, dockPanelSheet } from './src/dock-panel.js';
import { dropdown } from './src/dropdown.js';
import { fileUpload } from './src/file-upload.js';
import { filter } from './src/filter.js';
import { formField } from './src/form-field.js';
import { hashTrigger } from './src/hash-trigger.js';
import { modal } from './src/modal.js';
import { multiselect } from './src/multiselect.js';
import { numberField } from './src/number-field.js';
import { overlay } from './src/overlay.js';
import { pagination } from './src/pagination.js';
import { processTimeline } from './src/process-timeline.js';
import { progressBar } from './src/progress-bar.js';
import { rating } from './src/rating.js';
import { resizer } from './src/resizer.js';
import { scrollSpy } from './src/scroll-spy.js';
import { scrollVisibility } from './src/scroll-visibility.js';
import { tabsList } from './src/tabs-list.js';
import { sheet, sheetGroup } from './src/sheet.js';
import { sidenav, sidenavItem, sidenavDropdownItem } from './src/sidenav.js';
import { skipLinks } from './src/skip-links.js';
import { slider } from './src/slider.js';
import { search } from './src/search.js';
import { splitPane } from './src/split-pane.js';
import { tableOfContents, tableOfContentsCollapsible } from './src/table-of-contents.js';
import { textEditor } from './src/text-editor.js';
import { toastContainer } from './src/toast-container.js';
import { fileDropzone } from './src/file-dropzone.js';
import { inlineEdit } from './src/inline-edit.js';
import { mapAccordion, mapAccordionContent } from './src/map-accordion.js';
import { mapDropdown } from './src/map-dropdown.js';
import { mapLayer } from './src/map-layer.js';
import { mapSheet } from './src/map-sheet.js';
import { baseMapSelection } from './src/base-map-selection.js';
import { mapComparison } from './src/map-comparison.js';
import { mapTimeline } from './src/map-timeline.js';
import { mapDirections } from './src/map-directions.js';
import { topNav } from './src/top-nav.js';

function register(Alpine) {
    Alpine.data('tediBreakpoint', breakpoint);
    Alpine.data('tediCarousel', carousel);
    Alpine.data('tediCategorySearch', categorySearch);
    Alpine.data('tediCategorySearchCategory', categorySearchCategory);
    Alpine.data('tediOverlay', overlay);
    Alpine.data('tediDropdown', dropdown);
    Alpine.data('tediFilter', filter);
    Alpine.data('tediFormField', formField);
    Alpine.data('tediFileUpload', fileUpload);
    Alpine.data('tediMultiselect', multiselect);
    Alpine.data('tediSearch', search);
    Alpine.data('tediModal', modal);
    Alpine.data('tediTableOfContents', tableOfContents);
    Alpine.data('tediTableOfContentsCollapsible', tableOfContentsCollapsible);
    Alpine.data('tediScrollVisibility', scrollVisibility);
    Alpine.data('tediHashTrigger', hashTrigger);
    Alpine.data('tediSheet', sheet);
    Alpine.data('tediSheetGroup', sheetGroup);
    Alpine.data('tediProgressBar', progressBar);
    Alpine.data('tediProcessTimeline', processTimeline);
    Alpine.data('tediRating', rating);
    Alpine.data('tediDateField', dateField);
    Alpine.data('tediTimeField', timeField);
    Alpine.data('tediFooter', footer);
    Alpine.data('tediFooterBottom', footerBottom);
    Alpine.data('tediFooterList', footerList);
    Alpine.data('tediFieldOverlay', fieldOverlay);
    Alpine.data('tediPagination', pagination);
    Alpine.data('tediToastContainer', toastContainer);
    Alpine.data('tediNumberField', numberField);
    Alpine.data('tediDockPanel', dockPanel);
    Alpine.data('tediDockPanelSheet', dockPanelSheet);
    Alpine.data('tediResizer', resizer);
    Alpine.data('tediSplitPane', splitPane);
    Alpine.data('tediSidenav', sidenav);
    Alpine.data('tediSidenavItem', sidenavItem);
    Alpine.data('tediSidenavDropdownItem', sidenavDropdownItem);
    Alpine.data('tediSkipLinks', skipLinks);
    Alpine.data('tediFileDropzone', fileDropzone);
    Alpine.data('tediInlineEdit', inlineEdit);
    Alpine.data('tediScrollSpy', scrollSpy);
    Alpine.data('tediTextEditor', textEditor);
    Alpine.data('tediTabsList', tabsList);
    Alpine.data('tediSlider', slider);
    Alpine.data('tediMapDropdown', mapDropdown);
    Alpine.data('tediMapAccordion', mapAccordion);
    Alpine.data('tediMapAccordionContent', mapAccordionContent);
    Alpine.data('tediMapLayer', mapLayer);
    Alpine.data('tediMapSheet', mapSheet);
    Alpine.data('tediBaseMapSelection', baseMapSelection);
    Alpine.data('tediMapComparison', mapComparison);
    Alpine.data('tediMapTimeline', mapTimeline);
    Alpine.data('tediMapDirections', mapDirections);
    Alpine.data('tediTopNav', topNav);
}

installPickerEvents();

if (window.Alpine) {
    register(window.Alpine);
} else {
    document.addEventListener('alpine:init', () => register(window.Alpine));
}

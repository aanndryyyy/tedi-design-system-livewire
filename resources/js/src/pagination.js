// `tediPagination` — the compact pager of `tedi:pagination` below `md`, and
// its two `pagination-option-picker-modal`s.
//
// Port of `useCompactPicker`, `openMobilePicker()` / `openPageSizePicker()` in
// `src/tedi/components/navigation/pagination/pagination.component.ts` and of
// `pagination-option-picker-modal.component.ts`.
//
// `compact` is `isBelowBreakpoint('md')`: "`(min-width: BREAKPOINTS.md rem)`
// does not match" (see `breakpoint.js`). The template renders both the page
// list and the compact trigger, and the page-size `<select>` and its trigger,
// and `x-show`s one of each off it.
//
// `picker` names the open modal (`'page'`, `'pageSize'` or null). Each modal's
// `tediModal` follows it with an `x-effect`, and hands a close of its own
// (Escape, backdrop, close button) back through `pickerHidden()`.
//
// The page rows are windowed, as upstream's `cdk-virtual-scroll-viewport`
// (itemSize 48, minBufferPx 240, maxBufferPx 480): only the rows in view and a
// buffer around them are rendered, from `pageRows()`, inside a spacer as tall
// as every row. Their hrefs and accessible names are built here from what the
// server worked out once (see pagination.blade.php), read from the viewport's
// `data-tedi-pagination-picker` on every open, because a Livewire morph (a new
// page size changes the page count) keeps this scope but patches that
// attribute.
//
// On open the selected row is scrolled to the middle of the viewport, and only
// then is the viewport revealed (`pickerReady` → `--ready`), as upstream's
// `ngAfterViewInit` does.
import { BREAKPOINTS } from './breakpoint.js';

var ITEM_SIZE = 48;
var MIN_BUFFER = 240;
var MAX_BUFFER = 480;

/**
 * @param {object} config
 * @param {string} config.pageSizeLabel  the selected page size's label
 *
 * The page picker's rows: { sentinel, page, pageCount, hrefTemplate, hrefs,
 * pageLabel, currentPageLabel }.
 */
export function pagination(config) {
    var cfg = config || {};
    var rows = { page: 1, pageCount: 0 };
    var query = null;
    var onQuery = null;
    var root = null;

    function fill(template, page) {
        return template.split(rows.sentinel).join(String(page));
    }

    return {
        compact: false,
        /** The open picker modal: 'page', 'pageSize' or null. */
        picker: null,
        pickerReady: false,
        pickerScroll: 0,
        pickerViewportHeight: 0,
        pickerPage: 1,
        pickerPageCount: 0,
        pageSizeLabel: cfg.pageSizeLabel || '',

        init: function () {
            var self = this;
            root = this.$el;

            query = window.matchMedia('(min-width: ' + BREAKPOINTS.md + 'rem)');
            onQuery = function () {
                self.compact = !query.matches;
                // Upstream closes nothing on a breakpoint change, but the
                // trigger that opened a picker is gone above md.
                if (!self.compact) self.picker = null;
            };
            onQuery();
            query.addEventListener('change', onQuery);
        },

        destroy: function () {
            if (query && onQuery) query.removeEventListener('change', onQuery);
        },

        // -- the page rows ----------------------------------------------

        pageRows: function () {
            var count = this.pickerPageCount;
            var start = Math.max(0, Math.floor((this.pickerScroll - MIN_BUFFER) / ITEM_SIZE));
            var end = Math.min(count, Math.ceil((this.pickerScroll + this.pickerViewportHeight + MAX_BUFFER) / ITEM_SIZE));
            var list = [];

            for (var i = start; i < end; i++) list.push(i + 1);

            return list;
        },

        pageRowsHeight: function () {
            return this.pickerPageCount * ITEM_SIZE + 'px';
        },

        pageRowsOffset: function () {
            var rendered = this.pageRows();

            return 'translateY(' + (rendered.length ? (rendered[0] - 1) * ITEM_SIZE : 0) + 'px)';
        },

        pageHref: function (page) {
            if (rows.hrefTemplate) return fill(rows.hrefTemplate, page);
            if (rows.hrefs) return rows.hrefs[page - 1] || null;

            return null;
        },

        pageLabel: function (page) {
            var template = page === rows.page ? rows.currentPageLabel : rows.pageLabel;

            return template ? fill(template, page) : String(page);
        },

        // -- the modals ---------------------------------------------------

        /** A picker modal has opened: centre the selected row, then reveal. */
        pickerShown: function (modal, name) {
            var self = this;
            this.pickerReady = false;

            // Before the tick: the spacer has to be its full height by the
            // time the selected row is scrolled to.
            var source = name === 'page' && modal.querySelector('[data-tedi-pagination-picker]');
            if (source) {
                rows = JSON.parse(source.dataset.tediPaginationPicker);
                this.pickerPage = rows.page;
                this.pickerPageCount = rows.pageCount;
            }

            this.$nextTick(function () {
                var viewport = modal.querySelector('.tedi-pagination-option-picker-modal__viewport');
                if (!viewport) {
                    self.pickerReady = true;
                    return;
                }

                self.pickerViewportHeight = viewport.clientHeight;

                var selected = name === 'page'
                    ? self.pickerPage - 1
                    : Array.prototype.indexOf.call(
                        viewport.querySelectorAll('.tedi-pagination-option-picker-modal__item'),
                        viewport.querySelector('.tedi-pagination-option-picker-modal__item--selected')
                    );

                var offset = selected < 0
                    ? 0
                    : Math.max(0, (selected + 0.5) * ITEM_SIZE - viewport.clientHeight / 2);

                viewport.scrollTop = offset;
                self.pickerScroll = viewport.scrollTop;
                self.pickerReady = true;
            });
        },

        /** A picker modal has closed, by any route. */
        pickerHidden: function (name) {
            if (this.picker === name) this.picker = null;
            this.pickerReady = false;
            this.pickerScroll = 0;
        },

        /**
         * `handlePageSizeChange()`: hand the value to the page-size `<select>`
         * so whatever is bound to it (`wire:model`, a form) follows.
         */
        selectPageSize: function (value, label) {
            var select = root && root.querySelector('select[data-tedi-pagination-page-size]');

            if (select && select.value !== value) {
                select.value = value;
                select.dispatchEvent(new Event('input', { bubbles: true }));
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            this.pageSizeLabel = label;
            this.picker = null;
        },
    };
}

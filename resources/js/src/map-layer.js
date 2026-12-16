/**
 * `tediMapLayer`: port of `MapLayer`'s state in
 * react/src/community/components/map-components/map-layer/map-layer.tsx
 * (CONVENTIONS.md §13).
 *
 * Config (built server-side from the `items` tree):
 *   tree      [{ id, type, children }] — the layer tree, types only
 *   checks    { id: bool } — every checkbox item, upstream's initial
 *             checkedState (`defaultChecked`)
 *   selects   { id: value } — the select items' `defaultValue`s
 *
 * Upstream's rules, kept:
 *   - "select all" is checked when every checkbox is (and with none), and
 *     indeterminate when some but not all are.
 *   - checking "select all" checks every checkbox; unchecking it unchecks
 *     them all and clears every select.
 *   - unchecking an item unchecks its child checkboxes and clears its child
 *     selects (direct children only: upstream's recursion never matches
 *     deeper). Checking it changes no child.
 * Every change dispatches `tedi:layers-change` (detail `{ checked, selects }`)
 * from the root; upstream has no callback.
 */

export function mapLayer(config) {
    const cfg = Object.assign({ tree: [], checks: {}, selects: {} }, config || {});
    const s = {};

    const find = (nodes, id) => {
        for (const node of nodes) {
            if (node.id === id) return node;
            const hit = find(node.children || [], id);
            if (hit) return hit;
        }
        return null;
    };

    return {
        checked: Object.assign({}, cfg.checks),
        selects: Object.assign({}, cfg.selects),

        init() {
            s.root = this.$el;
        },

        allChecked() {
            return Object.values(this.checked).every(Boolean);
        },

        someChecked() {
            const values = Object.values(this.checked);
            const count = values.filter(Boolean).length;
            return count > 0 && count < values.length;
        },

        check(id, value) {
            this.checked[id] = value;
            if (!value) {
                const node = find(cfg.tree, id);
                if (node) this._clear(node.children || []);
            }
            this._changed();
        },

        selectAll(value) {
            Object.keys(this.checked).forEach((id) => {
                this.checked[id] = value;
            });
            if (!value) {
                Object.keys(this.selects).forEach((id) => {
                    this.selects[id] = '';
                });
            }
            this._changed();
        },

        select(id, value) {
            this.selects[id] = value;
            this._changed();
        },

        /** Upstream's findAndClear reaches the direct children only. */
        _clear(nodes) {
            nodes.forEach((node) => {
                if (node.type === 'select') this.selects[node.id] = '';
                if (node.type === 'checkbox') this.checked[node.id] = false;
            });
        },

        _changed() {
            s.root.dispatchEvent(new CustomEvent('tedi:layers-change', {
                detail: { checked: Object.assign({}, this.checked), selects: Object.assign({}, this.selects) },
                bubbles: true,
            }));
        },
    };
}

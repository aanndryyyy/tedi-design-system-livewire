The sidenav displays the left-side navigation. Author it with semantic list markup: a `tedi:sidenav` containing a `tedi:sidenav.list` of `tedi:sidenav.item`s. Items may hold a `tedi:sidenav.dropdown` of `tedi:sidenav.dropdown-item`s in their `dropdown` slot, and a dropdown item becomes the parent of a 3rd level with a `tedi:sidenav.dropdown-list` in its `children` slot. The nav can also hold a `tedi:sidenav.header` and a `tedi:sidenav.footer` around the list.

<!-- PORT NOTE: Angular's text continues "To test the mobile layout, resize the window or use Storybook's viewport tools". Here the mobile layout is the port-only `mobile` control (see the README); toggle the drawer with `tedi:sidenav.toggle`. -->
To test the mobile layout, turn on the `mobile` control and toggle the drawer with `tedi:sidenav.toggle`. The stories that show the desktop nav's properties and states need a screen at least 62rem wide (992px at a 16px base font size); on a smaller one they show a note instead.

It consists of several sub-components:
- `tedi:sidenav.list` (`ul[tedi-sidenav-list]`): the menu container that holds the items.
- `tedi:sidenav.header` (`div[tedi-sidenav-header]`): optional header with a logo (`tedi:sidenav.header-logo` in its `logo` slot), the collapse toggle and your own content; hidden while collapsed.
- `tedi:sidenav.footer` (`div[tedi-sidenav-footer]`): optional footer below the menu; while collapsed it shows only its `tedi:sidenav.footer-collapsed` item.
- `tedi:sidenav.item` (`li[tedi-sidenav-item]`): a first-level item, and with a `tedi:sidenav.dropdown` the parent of a 2nd level.
- `tedi:sidenav.dropdown` (`ul[tedi-sidenav-dropdown]`): the list of an item's subitems.
- `tedi:sidenav.dropdown-item` (`li[tedi-sidenav-dropdown-item]`): a subitem, and with a `tedi:sidenav.dropdown-list` (`ul[tedi-sidenav-dropdown-list]`) the parent of a 3rd level; subitems have no icon.
- `tedi:sidenav.group-title` (`li[tedi-sidenav-group-title]`): a title that groups items, a separator line on the collapsed rail; with `as="div"` it titles footer actions.
- `tedi:sidenav.toggle` (`button[tedi-sidenav-toggle]`): opens and closes the nav in the mobile layout.
- `tedi:sidenav.overlay` (`tedi-sidenav-overlay`): the dark overlay behind the mobile nav and behind a secondary sidenav on desktop.

How each level opens on desktop, on the collapsed rail and on mobile is shown in the level and collapsed stories below.

{{-- sidenav.stories.ts `footerUserMenuCollapsible` in a tedi:sidenav.footer: the user menu, and on the collapsed rail its short item. --}}
<tedi:sidenav.footer>
    <div>
        <tedi:button variant="neutral-inverted" icon-end="expand_more">Mari Maasikas</tedi:button>
    </div>
    <tedi:sidenav.footer-collapsed icon="account_circle" :caret="true" aria-label="Mari Maasikas">Mari</tedi:sidenav.footer-collapsed>
</tedi:sidenav.footer>

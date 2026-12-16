@storybook([
    'name' => 'With Notification',
    'order' => 14,
    'status' => 'subset',
    'args' => [],
    'argTypes' => [],
])

{{--
    React's community Card, CardHeader and CardContent are not ported: the card
    is `tedi:card`, ported from Angular. React's `background: 'white'` header
    is Angular's `primary` (its text is primary, not React's secondary), and
    React's justify-between `Row` of two auto `Col`s is a flex row (the ported
    `tedi:row` is Angular's grid).
--}}
<tedi:card :padding="0.75">
    <tedi:card-header background-color="primary">
        <div style="display: flex; align-items: center; justify-content: space-between;">
            <tedi:text as="h1" modifiers="h3">Teated ja suunatud menetlused</tedi:text>
            <p>Otsing</p>
        </div>
    </tedi:card-header>
    <tedi:community-card-notification>
        <p>Card notification</p>
    </tedi:community-card-notification>
    <tedi:card-content>
        <p>Card content</p>
    </tedi:card-content>
</tedi:card>

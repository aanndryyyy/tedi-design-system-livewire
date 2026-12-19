@storybook([
    'name' => 'Responsiveness',
    'order' => 5,
    'status' => 'subset',
    'design' => 'https://www.figma.com/design/jWiRIXhHRxwVdMSimKX2FF/TEDI-Ready-2.114.107?node-id=9938-87561&m=dev',
])

@php
    $files = array_map(fn ($id) => ['id' => $id, 'name' => 'taotlus_scan_lk_1.pdf'], ['1', '2', '3', '4', '5']);
@endphp

{{--
    Upstream frames its "Responsiveness – mobile" story in a phone-wide iframe.
    Here the field's below-md layout is the explicit `stacked` prop (the
    stylesheet's own below-md rules apply by viewport only), so the Mobile row
    is that field in a 360px box instead.
--}}
@component('story-partials.property-table', ['property' => 'Mode'])
    <div class="story-property-table__value"><tedi:tag type="secondary">Desktop</tedi:tag></div>
    <div>
        <div class="story-property-table__phone story-property-table__desktop-only">
            <tedi:form-field>
                <x-slot:label><tedi:form.label for="mode-desktop">Dokumendid</tedi:form.label></x-slot:label>
                <tedi:file-upload input-id="mode-desktop" name="file" />
            </tedi:form-field>
        </div>
        <tedi:text as="p" color="secondary" class="story-property-table__desktop-note">Open this story on a screen at least 768px wide to see the desktop layout.</tedi:text>
    </div>
    <div class="story-property-table__value"><tedi:tag type="secondary">Mobile</tedi:tag></div>
    <div>
        <div class="story-property-table__phone">
            <tedi:vertical-spacing :size="1">
                <tedi:form-field>
                    <x-slot:label><tedi:form.label for="mobile-empty">Dokumendid</tedi:form.label></x-slot:label>
                    <tedi:file-upload input-id="mobile-empty" name="file" stacked />
                </tedi:form-field>
                <tedi:form-field>
                    <x-slot:label><tedi:form.label for="mobile-files">Dokumendid</tedi:form.label></x-slot:label>
                    <tedi:file-upload input-id="mobile-files" name="file" multiple stacked :files="$files" />
                </tedi:form-field>
            </tedi:vertical-spacing>
        </div>
    </div>
@endcomponent

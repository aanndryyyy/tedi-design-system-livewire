{{--
    One group of upstream's multiSheetExample() (sheet.stories.ts): two sheets
    in a tedi:sheet-group with a button that opens both. Upstream's button sets
    both `[(open)]` bindings; here it dispatches a window event both sheets
    listen for on their root, where `open` / `collapsed` are in scope; the
    event's detail is the group's number, so the groups open independently.

    Expects: $n (the group's number, for unique ids and the event),
    $caption, $variant, $titlePosition, $docked (bool), $initiallyOpen (bool).
--}}
@php
    $openBoth = 'if ($event.detail === '.(int) $n.') { '.($docked ? 'collapsed = true; ' : '').'open = true }';
@endphp
<div class="flex flex-column gap-1">
    <tedi:text as="p" modifiers="small" color="secondary">{{ $caption }}</tedi:text>
    <tedi:sheet-group class="flex flex-wrap gap-3">
        <tedi:button x-on:click="$dispatch('sheet-story-open-both', {{ (int) $n }})">Ava mõlemad paneelid</tedi:button>

        <tedi:sheet :open="$initiallyOpen" :collapsed="$docked" x-on:sheet-story-open-both.window="{{ $openBoth }}">
            <tedi:sheet-trigger :toggle="! $docked">
                <tedi:button variant="secondary" x-on:click="{{ $docked ? 'collapsed = false' : '' }}">Mõõda</tedi:button>
            </tedi:sheet-trigger>
            <tedi:sheet-content>
                <tedi:sheet-header title="Mõõtmine" :variant="$variant" :title-position="$titlePosition" :collapsible="$docked" :close-button="$docked" />
                <tedi:sheet-body>
                    <tedi:radio-group name="sheet-multi-measure-{{ $n }}" direction="vertical" label="Mõõtmise tüüp">
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-measure-{{ $n }}-length" name="sheet-multi-measure-{{ $n }}" value="length" checked /> Mõõda joone pikkust</tedi:form.label>
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-measure-{{ $n }}-area" name="sheet-multi-measure-{{ $n }}" value="area" /> Mõõda pindala</tedi:form.label>
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-measure-{{ $n }}-circle" name="sheet-multi-measure-{{ $n }}" value="circle" /> Mõõda ringina</tedi:form.label>
                    </tedi:radio-group>
                </tedi:sheet-body>
                @unless ($docked)
                    <tedi:sheet-footer full-width>
                        <tedi:sheet-close><tedi:button variant="secondary">Tühista</tedi:button></tedi:sheet-close>
                        <tedi:button>Rakenda</tedi:button>
                    </tedi:sheet-footer>
                @endunless
            </tedi:sheet-content>
        </tedi:sheet>

        <tedi:sheet :open="$initiallyOpen" :collapsed="$docked" x-on:sheet-story-open-both.window="{{ $openBoth }}">
            <tedi:sheet-trigger :toggle="! $docked">
                <tedi:button variant="secondary" x-on:click="{{ $docked ? 'collapsed = false' : '' }}">Joonista</tedi:button>
            </tedi:sheet-trigger>
            <tedi:sheet-content>
                <tedi:sheet-header title="Joonistamine" :variant="$variant" :title-position="$titlePosition" :collapsible="$docked" :close-button="$docked" />
                <tedi:sheet-body>
                    <tedi:radio-group name="sheet-multi-draw-{{ $n }}" direction="vertical" label="Joonise tüüp">
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-draw-{{ $n }}-line" name="sheet-multi-draw-{{ $n }}" value="line" checked /> Joon</tedi:form.label>
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-draw-{{ $n }}-circle" name="sheet-multi-draw-{{ $n }}" value="circle" /> Ring</tedi:form.label>
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-draw-{{ $n }}-polygon" name="sheet-multi-draw-{{ $n }}" value="polygon" /> Polügon</tedi:form.label>
                        <tedi:form.label color="primary" class="flex align-items-center gap-2"><tedi:radio id="sheet-multi-draw-{{ $n }}-arrow" name="sheet-multi-draw-{{ $n }}" value="arrow" /> Nool</tedi:form.label>
                    </tedi:radio-group>
                </tedi:sheet-body>
                @unless ($docked)
                    <tedi:sheet-footer full-width>
                        <tedi:sheet-close><tedi:button variant="secondary">Tühista</tedi:button></tedi:sheet-close>
                        <tedi:button>Rakenda</tedi:button>
                    </tedi:sheet-footer>
                @endunless
            </tedi:sheet-content>
        </tedi:sheet>
    </tedi:sheet-group>
</div>

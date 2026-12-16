<div class="gx-sec">
    <h2>Community components</h2>
    <p>The components that exist only in Angular's <code>community/</code> entry point
        (CONVENTIONS.md §12): <code>choicegroup</code>, <code>file-dropzone</code> (now <code>tedi:community-file-dropzone</code>),
        <code>vertical-stepper</code>, <code>multiselect</code>, <code>process-timeline</code> and <code>text-editor</code>. This matrix exists to harvest every interpolated
        modifier class they emit — see <code>tests/IntegrityTest.php</code>.</p>

    <h3>Choicegroup</h3>

    <div class="gx-case">
        <div class="gx-case__label">variant × spacing × indicator</div>
        <div class="gx-case__demo">
            @foreach (['primary', 'secondary'] as $variant)
                @foreach ([4, 0] as $spacing)
                    @foreach ([true, false] as $hasIndicator)
                        <tedi:choicegroup :variant="$variant" :spacing="$spacing" :has-indicator="$hasIndicator">
                            <tedi:radio name="matrix-{{ $variant }}-{{ $spacing }}-{{ (int) $hasIndicator }}" value="jah" label="Jah" />
                            <tedi:radio name="matrix-{{ $variant }}-{{ $spacing }}-{{ (int) $hasIndicator }}" value="ei" label="Ei" />
                        </tedi:choicegroup>
                    @endforeach
                @endforeach
            @endforeach
        </div>
    </div>

    <h3>File dropzone</h3>

    <div class="gx-case">
        <div class="gx-case__label">state × error × disabled</div>
        <div class="gx-case__demo">
            @foreach (['none', 'valid', 'invalid'] as $state)
                <tedi:community-file-dropzone :state="$state" name="matrix-{{ $state }}" accept=".pdf,.docx" :max-size="5242880" />
            @endforeach

            <tedi:community-file-dropzone name="matrix-error" has-error error="Faili ei õnnestunud laadida" />
            <tedi:community-file-dropzone name="matrix-disabled" disabled />
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">file list</div>
        <div class="gx-case__demo">
            <tedi:community-file-dropzone
                name="matrix-files"
                multiple
                :files="[
                    ['name' => 'avaldus.pdf', 'size' => 943718],
                    ['name' => 'lisa.docx', 'size' => 1200, 'error' => 'Vale laiend'],
                ]"
            />
        </div>
    </div>

    <h3>Vertical stepper</h3>

    <div class="gx-case">
        <div class="gx-case__label">item states</div>
        <div class="gx-case__demo">
            <tedi:vertical-stepper aria-label="Menetluse sammud">
                <tedi:vertical-stepper-item title="Esitatud" :completed="true" href="#1" />
                <tedi:vertical-stepper-item title="Menetluses" :selected="true">
                    <x-slot:description>Tähtaeg 12.03</x-slot:description>
                </tedi:vertical-stepper-item>
                <tedi:vertical-stepper-item title="Puudustega" :error="true" />
                <tedi:vertical-stepper-item title="Ootel" :disabled="true" />
                <tedi:vertical-stepper-item title="Teadmiseks" :informative="true" />
            </tedi:vertical-stepper>
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">compact + enumerated, with sub-items</div>
        <div class="gx-case__demo">
            <tedi:vertical-stepper aria-label="Kompaktne" :compact="true" :enumerated="true">
                <tedi:vertical-stepper-item title="Esitatud" :completed="true" />
                <tedi:vertical-stepper-item title="Menetluses" :selected="true" :opened="true">
                    <x-slot:sub-items>
                        <tedi:vertical-stepper-item title="Kontroll" :sub-item="true" :completed="true" />
                        <tedi:vertical-stepper-item title="Otsus" :sub-item="true" :error="true" />
                    </x-slot:sub-items>
                </tedi:vertical-stepper-item>
            </tedi:vertical-stepper>
        </div>
    </div>

    <h3>Multiselect</h3>

    @php
        $msOptions = [
            ['value' => 'tln', 'label' => 'Tallinn', 'group' => 'Harju'],
            ['value' => 'kei', 'label' => 'Keila', 'group' => 'Harju', 'disabled' => true],
            ['value' => 'trt', 'label' => 'Tartu', 'group' => 'Tartu'],
        ];
    @endphp

    <div class="gx-case">
        <div class="gx-case__label">state × size</div>
        <div class="gx-case__demo">
            @foreach (['default', 'valid', 'error'] as $state)
                @foreach (['default', 'small'] as $size)
                    <tedi:multiselect
                        input-id="mx-{{ $state }}-{{ $size }}"
                        label="Linnad"
                        placeholder="Vali"
                        :state="$state"
                        :size="$size"
                        :options="$msOptions"
                        :value="['tln']"
                    />
                @endforeach
            @endforeach

            <tedi:multiselect input-id="mx-disabled" label="Linnad" disabled :options="$msOptions" />
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">tag container, select-all and selectable groups</div>
        <div class="gx-case__demo">
            <tedi:multiselect input-id="mx-single-row" :options="$msOptions" :value="['tln', 'trt']" clearable-tags />
            <tedi:multiselect input-id="mx-multi-row" :options="$msOptions" :value="['tln', 'trt']" multi-row clearable-tags />
            <tedi:multiselect input-id="mx-select-all" :options="$msOptions" select-all />
            <tedi:multiselect input-id="mx-groups" :options="$msOptions" selectable-groups :value="['tln']" />
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">no options, and the feedback text</div>
        <div class="gx-case__demo">
            <tedi:multiselect input-id="mx-empty" :options="[]" />
            <tedi:multiselect
                input-id="mx-feedback"
                :options="$msOptions"
                :feedback-text="['text' => 'Vali vähemalt üks', 'type' => 'hint']"
            />
        </div>
    </div>

    <h3>Process timeline</h3>

    <div class="gx-case">
        <div class="gx-case__label">orientation × connector thickness × item state, last</div>
        <div class="gx-case__demo">
            @foreach (['horizontal', 'vertical'] as $orientation)
                @foreach ([1, 2] as $thickness)
                    <tedi:process-timeline :orientation="$orientation" :connector-thickness="$thickness">
                        @foreach (['completed', 'active', 'upcoming'] as $i => $state)
                            <tedi:process-timeline-item :state="$state" :index="$i" :last="$i === 2">
                                <x-slot:title>Etapp {{ $i + 1 }}</x-slot:title>
                                <x-slot:description>Kirjeldus</x-slot:description>
                                <tedi:status-badge color="success" text="Esitatud" />
                            </tedi:process-timeline-item>
                        @endforeach
                    </tedi:process-timeline>
                @endforeach
            @endforeach
        </div>
    </div>

    <h3>Text editor</h3>

    <div class="gx-case">
        <div class="gx-case__label">invalid × disabled (the focused modifier is client-side only)</div>
        <div class="gx-case__demo">
            @foreach ([false, true] as $invalid)
                @foreach ([false, true] as $disabled)
                    <tedi:text-editor
                        input-id="matrix-text-editor-{{ (int) $invalid }}-{{ (int) $disabled }}"
                        aria-label="Kirjeldus"
                        :invalid="$invalid"
                        :disabled="$disabled"
                        :min-rows="3"
                    />
                @endforeach
            @endforeach
        </div>
    </div>
</div>

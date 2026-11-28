<div class="gx-sec">
    <h2>Inline Edit</h2>
    <p>Port of <code>form/inline-edit</code>. The editor is <code>x-show</code>n; static markup shows the trigger.</p>

    @foreach (['default', 'small'] as $size)
        @foreach (['end', 'inline'] as $position)
            <div class="gx-case">
                <div class="gx-case__label">size={{ $size }} edit-icon-position={{ $position }}</div>
                <div class="gx-case__demo">
                    <tedi:inline-edit label="Nimi" display-value="Mari Maasikas" :size="$size" :edit-icon-position="$position">
                        <x-slot:control>
                            <tedi:text-field value="Mari Maasikas" aria-label="Nimi" />
                        </x-slot:control>
                    </tedi:inline-edit>
                </div>
            </div>
        @endforeach
    @endforeach

    <div class="gx-case">
        <div class="gx-case__label">fit-content, placeholder</div>
        <div class="gx-case__demo">
            <tedi:inline-edit label="Nimi" placeholder="Sisesta nimi" fit-content>
                <x-slot:control>
                    <tedi:text-field aria-label="Nimi" />
                </x-slot:control>
            </tedi:inline-edit>
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">editing</div>
        <div class="gx-case__demo">
            <tedi:inline-edit label="Nimi" display-value="Mari Maasikas" :editing="true">
                <x-slot:control>
                    <tedi:text-field value="Mari Maasikas" aria-label="Nimi" />
                </x-slot:control>
            </tedi:inline-edit>
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">invalid, with feedback</div>
        <div class="gx-case__demo">
            <tedi:inline-edit label="E-post" display-value="mari.maasikas" invalid>
                <x-slot:control>
                    <tedi:text-field value="mari.maasikas" aria-label="E-post" />
                </x-slot:control>
                <tedi:feedback-text text="Sisesta korrektne e-posti aadress" type="error" />
            </tedi:inline-edit>
        </div>
    </div>

    <div class="gx-case">
        <div class="gx-case__label">disabled / read-only</div>
        <div class="gx-case__demo">
            <tedi:inline-edit label="Kuupäev" display-value="22.03.2026" disabled>
                <x-slot:control>
                    <tedi:text-field value="22.03.2026" aria-label="Kuupäev" />
                </x-slot:control>
            </tedi:inline-edit>
            <tedi:inline-edit label="Kuupäev" display-value="22.03.2026" read-only />
        </div>
    </div>
</div>

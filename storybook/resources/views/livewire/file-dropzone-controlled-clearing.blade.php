<?php

/*
 * Backs the TEDI-Ready/Components/Form/FileDropzone "Controlled clearing"
 * story: upstream's two-way `[(files)]` signal, as a Livewire property, as
 * file-upload-controlled-clearing.blade.php does for the file upload. Livewire
 * appends a multiple upload to `$uploads`; `updatedUploads()` lists the new
 * ones. Removing a row and the outside "Clear files" button change `$files`,
 * and the dropzone follows.
 */

use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $uploads = [];

    public array $files = [
        ['id' => '1', 'name' => 'Kodukülastusakt_Triin.pdf', 'size' => 943718],
        ['id' => '2', 'name' => 'Kodukülastusakt_Triin_2.pdf', 'size' => 1258291],
    ];

    public function updatedUploads(): void
    {
        foreach ($this->uploads as $upload) {
            $name = $upload->getClientOriginalName();

            if (! in_array($name, array_column($this->files, 'name'), true)) {
                $this->files[] = ['id' => $upload->getFilename(), 'name' => $name, 'size' => $upload->getSize()];
            }
        }
    }

    public function remove(int $index): void
    {
        array_splice($this->files, $index, 1);
    }

    public function clear(): void
    {
        $this->files = [];
        $this->uploads = [];
    }
};
?>

<div>
    <tedi:vertical-spacing :size="1">
        <div style="max-width: 400px">
            <tedi:file-dropzone
                input-id="file-dropzone-controlled"
                name="file-controlled"
                multiple
                :max-size="30 * 1024 ** 2"
                wire:model="uploads"
                :files="array_map(fn ($file, $index) => $file + ['removeAttributes' => ['wire:click' => 'remove('.$index.')']], $files, array_keys($files))"
            />
        </div>
        <div>
            <tedi:button type="button" wire:click="clear">Clear files</tedi:button>
        </div>
        <tedi:text as="pre" modifiers="small">{{ json_encode(['files' => array_column($files, 'name')], JSON_PRETTY_PRINT) }}</tedi:text>
    </tedi:vertical-spacing>
</div>

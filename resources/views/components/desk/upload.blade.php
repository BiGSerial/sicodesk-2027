@props(['files'])
{{-- Envio de evidências (trait CollectsFiles). Fica dentro de um bloco `data-desk-drop`, que aceita arrastar e Ctrl+V. --}}
<label class="desk-drop-area">
    <input type="file" class="visually-hidden" wire:model="newFiles" multiple>
    <i class="ri-image-add-line" aria-hidden="true"></i> Cole um print com <strong>Ctrl+V</strong>, arraste ou clique para escolher (até 20 MB cada)
</label>
<div class="small text-muted mt-1" wire:loading wire:target="newFiles">Enviando arquivo…</div>
<x-desk.error field="newFiles" /><x-desk.error field="newFiles.*" />
@if ($files)
    <div class="desk-files">
        @foreach ($files as $i => $file)
            <span class="desk-file" wire:key="up-{{ $file->getFilename() }}"><i class="ri-attachment-2" aria-hidden="true"></i><span>{{ $file->getClientOriginalName() }}</span>
                <button type="button" class="btn-close btn-sm" aria-label="Remover {{ $file->getClientOriginalName() }}" wire:click="removeFile({{ $i }})"></button></span>
        @endforeach
    </div>
@endif

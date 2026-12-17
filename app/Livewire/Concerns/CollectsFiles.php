<?php

namespace App\Livewire\Concerns;

use App\Services\Tickets\TicketDesk;
use Livewire\WithFileUploads;

/** Junta arquivos de várias escolhas (o campo sozinho trocaria os anteriores). */
trait CollectsFiles
{
    use WithFileUploads;

    public array $files = [];

    public array $newFiles = [];

    public function updatedNewFiles(): void
    {
        try {
            $this->validate(
                ['newFiles.*' => TicketDesk::FILE_RULES],
                ['newFiles.*.max' => 'Cada arquivo pode ter até 20 MB.', 'newFiles.*.mimes' => 'Este tipo de arquivo não é aceito. Use imagem, vídeo, PDF, planilha, documento, texto ou zip.'],
            );

            if (count($this->files) + count($this->newFiles) > TicketDesk::MAX_FILES) {
                $this->addError('newFiles', 'São no máximo ' . TicketDesk::MAX_FILES . ' arquivos por vez.');
            } else {
                $this->files = [...$this->files, ...$this->newFiles];
            }
        } finally {
            $this->newFiles = [];
        }
    }

    public function removeFile(int $index): void
    {
        unset($this->files[$index]);
        $this->files = array_values($this->files);
    }
}

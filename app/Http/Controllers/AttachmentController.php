<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use Illuminate\Support\Facades\{Gate, Storage};
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __invoke(TicketAttachment $attachment): StreamedResponse
    {
        Gate::authorize($attachment->internal ? 'viewInternal' : 'view', $attachment->ticket);

        // Só imagem abre na aba; o resto baixa, para um arquivo enviado nunca rodar dentro do site.
        return Storage::disk('local')->response($attachment->path, $attachment->name, [
            'Content-Type'            => $attachment->mime,
            'X-Content-Type-Options'  => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control'           => 'private, max-age=3600',
        ], $attachment->isImage() ? 'inline' : 'attachment');
    }
}

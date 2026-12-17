@props(['files'])
@if ($files->isNotEmpty())
    <div class="desk-files">
        @foreach ($files as $file)
            <a href="{{ route('attachments.show', $file) }}" class="desk-file" target="_blank" rel="noopener" title="{{ $file->name }}">
                @if ($file->isImage())<img src="{{ route('attachments.show', $file) }}" alt="" loading="lazy">@else<i class="ri-attachment-2" aria-hidden="true"></i>@endif
                <span>{{ $file->name }}<br><small class="text-muted">{{ $file->sizeLabel() }}</small></span>
            </a>
        @endforeach
    </div>
@endif

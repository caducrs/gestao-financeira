@props(['id', 'title'])
<dialog id="{{ $id }}" class="sheet" aria-labelledby="{{ $id }}-title" onclick="if (event.target === this) this.close()">
    <div class="mb-4 flex items-center justify-between">
        <h2 id="{{ $id }}-title" class="text-xl font-semibold tracking-tight">{{ $title }}</h2>
        <form method="dialog"><button class="icon-btn bg-canvas" aria-label="Fechar"><x-heroicon-m-x-mark class="size-5" /></button></form>
    </div>
    {{ $slot }}
</dialog>

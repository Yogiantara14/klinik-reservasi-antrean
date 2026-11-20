@props(['id', 'action', 'name'])

<x-button type="button" variant="danger" data-dialog-open="{{ $id }}">Hapus</x-button>
<dialog id="{{ $id }}" class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-line bg-surface p-0 text-navy-900 shadow-card backdrop:bg-navy-900/50">
    <div class="p-6">
        <h2 class="text-lg font-semibold">Konfirmasi penghapusan</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Apakah Anda yakin ingin menghapus {{ $name }}? Tindakan ini tidak dapat dibatalkan.</p>
        <form method="POST" action="{{ $action }}" class="mt-6 flex justify-end gap-2">
            @csrf
            @method('DELETE')
            <x-button type="button" variant="secondary" data-dialog-close>Batal</x-button>
            <x-button type="submit" variant="danger">Ya, hapus</x-button>
        </form>
    </div>
</dialog>

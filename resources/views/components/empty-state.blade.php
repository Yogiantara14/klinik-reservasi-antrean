@props(['message', 'action' => null, 'actionLabel' => null])

<div class="rounded-xl border border-dashed border-line bg-primary-50 px-6 py-10 text-center">
    <span aria-hidden="true" class="mx-auto flex size-9 items-center justify-center rounded-full bg-primary-100 text-lg font-semibold text-primary-600">i</span>
    <p class="mt-3 text-sm text-slate-600">{{ $message }}</p>
    @if ($action && $actionLabel)
        <a href="{{ $action }}" class="mt-4 inline-flex min-h-10 items-center justify-center rounded-[10px] bg-primary-600 px-4 text-sm font-semibold text-white hover:bg-primary-700">{{ $actionLabel }}</a>
    @endif
</div>

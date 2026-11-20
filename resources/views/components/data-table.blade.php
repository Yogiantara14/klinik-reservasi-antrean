@props(['items'])

<div class="overflow-x-auto">
    <table {{ $attributes->class('w-full min-w-[640px] border-collapse text-left text-sm') }}>
        <thead class="bg-primary-100 text-xs font-semibold text-slate-600">
            {{ $head }}
        </thead>
        <tbody class="divide-y divide-line">
            {{ $slot }}
        </tbody>
    </table>
</div>
<div class="mt-4 flex justify-end">
    {{ $items->links() }}
</div>

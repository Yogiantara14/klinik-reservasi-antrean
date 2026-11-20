@props(['name', 'label', 'type' => 'text', 'value' => null])

@php($id = $attributes->get('id', $name))
@php($inputValue = $type === 'password' ? '' : old($name, $value))

<div>
    <label for="{{ $id }}" class="mb-1.5 block text-[13px] font-semibold text-navy-900">{{ $label }}</label>
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $inputValue }}"
        {{ $attributes->except('id')->class('min-h-10 w-full rounded-[10px] border border-line bg-surface px-3 text-sm text-navy-900 placeholder:text-slate-400 focus:border-primary-500 focus:outline-none focus:ring-2 focus:ring-primary-500/20') }}
    >
    @error($name)
        <p class="mt-1 text-sm text-danger-text">{{ $message }}</p>
    @enderror
</div>

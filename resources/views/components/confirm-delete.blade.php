@props([
    'action',
    'method' => 'DELETE',
    'name' => null,
    'title' => 'Hapus Data Ini?',
    'text' => null,
    'confirmText' => 'Hapus',
    'cancelText' => 'Batal',
    'maxWidth' => 'max-w-sm',
    'open' => false,
])

@php
$modalName = 'confirm-delete-' . md5($action);
@endphp

<x-modal :name="$modalName" :title="$title" :max-width="$maxWidth"
    x-init="open = {{ $open ? 'true' : 'false' }}">
    @isset($trigger)
        <x-slot name="trigger">
            {{ $trigger }}
        </x-slot>
    @endisset

    <p class="text-sm text-muted leading-relaxed">
        {{ $text ?? 'Data yang dihapus tidak bisa dikembalikan. Pastikan kamu yakin sebelum melanjutkan.' }}
        @if ($name)
            <strong class="text-navy font-semibold">&ldquo;{{ $name }}&rdquo;</strong>
        @endif
    </p>

    <form action="{{ $action }}" method="POST" class="mt-6 space-y-4"
        x-data="{ loading: false }" x-on:submit="loading = true">
        @csrf
        @method(strtoupper($method))

        @isset($fields)
            <div>{{ $fields }}</div>
        @endisset

        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <x-button type="button" variant="ghost" size="md"
                x-on:click="$dispatch('close-modal', {{ json_encode($modalName) }})">
                {{ $cancelText }}
            </x-button>
            <x-submit-button variant="danger" size="md" loading-text="Menghapus...">
                <x-icon name="trash" class="w-4 h-4" />
                {{ $confirmText }}
            </x-submit-button>
        </div>
    </form>
</x-modal>

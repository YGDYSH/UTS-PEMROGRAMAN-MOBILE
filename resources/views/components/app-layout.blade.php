@props([
    'title' => null,
    'mode' => 'user',
])

<x-shell :title="$title" :mode="$mode">
    {{ $slot }}
</x-shell>

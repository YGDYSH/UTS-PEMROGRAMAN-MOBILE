{{--
    App\View\Components\AppLayout merender view ini.
    Komponen class tersebut menimpa komponen anonim x-app-layout, jadi shell
    aplikasi (sidebar, topbar, bottom nav) dipasang lewat komponen x-shell.
--}}
@php
    $layoutTitle = isset($attributes) ? $attributes->get('title') : null;
    $layoutMode = isset($attributes) ? $attributes->get('mode', 'user') : 'user';
@endphp
<x-shell :title="$layoutTitle" :mode="$layoutMode">
    {{ $slot }}
</x-shell>

@props(['current' => 1])

@php
$steps = [
    1 => 'Email',
    2 => 'Kode',
    3 => 'Password',
];
@endphp

<ol class="mb-6 flex items-center gap-2" aria-label="Langkah reset kata sandi">
    @foreach ($steps as $number => $label)
        @php
            $isDone = $number < $current;
            $isCurrent = $number === $current;
        @endphp
        <li class="flex items-center gap-2 {{ $isCurrent ? 'text-navy' : ($isDone ? 'text-primary-dark' : 'text-muted') }}"
            @if ($isCurrent) aria-current="step" @endif>
            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-[11px] font-bold
                {{ $isCurrent ? 'border-primary bg-primary text-white' : ($isDone ? 'border-primary/30 bg-primary/10 text-primary-dark' : 'border-slate-200 bg-slate-50 text-muted') }}">
                @if ($isDone)
                    <x-icon name="check" class="w-3.5 h-3.5" />
                @else
                    {{ $number }}
                @endif
            </span>
            <span class="text-xs font-medium {{ $isCurrent ? 'font-semibold' : '' }}">{{ $label }}</span>
        </li>
        @if (! $loop->last)
            <li class="h-px flex-1 bg-slate-200" aria-hidden="true"></li>
        @endif
    @endforeach
</ol>

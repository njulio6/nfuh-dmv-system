@props(['member' => null, 'name' => null, 'photo' => null, 'size' => 'md'])

@php
    $sizes = [
        'xs' => 'w-6 h-6 text-[9px]',
        'sm' => 'w-8 h-8 text-[10px]',
        'md' => 'w-10 h-10 text-xs',
        'lg' => 'w-16 h-16 text-lg',
        'xl' => 'w-24 h-24 text-2xl',
    ];
    $displayName = $name ?? ($member?->name ?? '?');
    $photoPath = $photo ?? ($member?->photo ?? null);
    $initials = collect(preg_split('/\s+/', trim($displayName)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

@if ($photoPath)
    <img
        src="{{ asset('storage/' . $photoPath) }}"
        alt="{{ $displayName }}"
        {{ $attributes->merge(['class' => 'rounded-full object-cover shrink-0 ring-1 ring-zinc-200/70 dark:ring-zinc-700/70 ' . ($sizes[$size] ?? $sizes['md'])]) }}
    />
@else
    <span
        {{ $attributes->merge(['class' => 'inline-flex items-center justify-center rounded-full bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 font-bold shrink-0 select-none ring-1 ring-zinc-200/70 dark:ring-zinc-700/70 ' . ($sizes[$size] ?? $sizes['md'])]) }}
    >{{ $initials !== '' ? $initials : '?' }}</span>
@endif

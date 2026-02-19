@props([
    'name' => 'link',
    'class' => 'h-5 w-5',
])

@switch($name)
    @case('home')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955a1.125 1.125 0 0 1 1.591 0L21.75 12M4.5 9.75V19.5a.75.75 0 0 0 .75.75h4.5v-6a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75v6h4.5a.75.75 0 0 0 .75-.75V9.75"/></svg>
        @break
    @case('server-stack')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75A2.25 2.25 0 0 1 6 4.5h12a2.25 2.25 0 0 1 2.25 2.25v1.5A2.25 2.25 0 0 1 18 10.5H6a2.25 2.25 0 0 1-2.25-2.25v-1.5ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h12a2.25 2.25 0 0 1 2.25 2.25v1.5A2.25 2.25 0 0 1 18 19.5H6a2.25 2.25 0 0 1-2.25-2.25v-1.5Z"/></svg>
        @break
    @case('cpu-chip')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 3.75V2.25M15 3.75V2.25M9 21.75v-1.5M15 21.75v-1.5M3.75 9H2.25M3.75 15H2.25M21.75 9h-1.5M21.75 15h-1.5M7.5 6.75h9A.75.75 0 0 1 17.25 7.5v9a.75.75 0 0 1-.75.75h-9a.75.75 0 0 1-.75-.75v-9a.75.75 0 0 1 .75-.75Zm2.25 2.25h4.5v4.5h-4.5V9Z"/></svg>
        @break
    @case('shield-check')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M20.25 6.75c0 7.5-3.75 11.25-8.25 13.5-4.5-2.25-8.25-6-8.25-13.5 2.625 0 5.25-.75 8.25-2.25 3 1.5 5.625 2.25 8.25 2.25Z"/></svg>
        @break
    @case('squares-2x2')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75h6.75v6.75H3.75V3.75Zm9.75 0h6.75v6.75H13.5V3.75Zm-9.75 9.75h6.75v6.75H3.75V13.5Zm9.75 0h6.75v6.75H13.5V13.5Z"/></svg>
        @break
    @case('chart-bar')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v18h18M8.25 16.5V12m4.5 4.5V9m4.5 7.5v-3"/></svg>
        @break
    @case('globe-alt')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.5-2.5 2.5-15.5 0-18m0 18c-2.5-2.5-2.5-15.5 0-18M3 12h18"/></svg>
        @break
    @case('wrench-screwdriver')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m14.25 6.75-9 9a2.12 2.12 0 1 0 3 3l9-9M8.25 15.75l-3.5-3.5M20.25 6a3 3 0 1 1-4.243 4.243L10.5 4.736A3 3 0 0 1 14.743.493L20.25 6Z"/></svg>
        @break
    @case('cloud')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 10.5a4.5 4.5 0 0 0-8.452-2.08A5.25 5.25 0 0 0 5.25 18h12a3.75 3.75 0 0 0 .75-7.5Z"/></svg>
        @break
    @case('bolt')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 2.25 4.5 13.5h6l-1.5 8.25 9-11.25h-6l1.5-8.25Z"/></svg>
        @break
    @case('media')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <rect x="3.75" y="5.25" width="16.5" height="13.5" rx="2.25" />
            <path stroke-linecap="round" stroke-linejoin="round" d="m10 9 5 3-5 3V9Z" />
        </svg>
        @break
    @default
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 0-6.364 0l-1.5 1.5a4.5 4.5 0 0 0 6.364 6.364l1.06-1.06M10.81 15.313a4.5 4.5 0 0 0 6.364 0l1.5-1.5a4.5 4.5 0 1 0-6.364-6.364l-1.06 1.06"/></svg>
@endswitch

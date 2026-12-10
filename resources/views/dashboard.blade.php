<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                    <h1 class="text-2xl font-semibold tracking-tight text-slate-900">
                        {{ $roleTitle ?? __('Dashboard') }}
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium whitespace-nowrap text-blue-800 ring-1 ring-inset ring-blue-800/20">
                        <span aria-hidden="true" class="size-1.5 rounded-full bg-blue-800"></span>
                        Role: {{ auth()->user()->roleLabel() }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $roleDescription ?? 'Sistem Informasi Tata Usaha SMPN 3 Cipatat' }} · {{ auth()->user()->name }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="grid grid-cols-1 divide-y divide-slate-200 overflow-hidden rounded-xl bg-white shadow-xs ring-1 ring-slate-200/80 sm:grid-cols-2 sm:divide-y-0 xl:grid-cols-4 xl:divide-x">
        @foreach ($cards ?? [] as $card)
            <div class="p-5 sm:max-xl:odd:border-r sm:max-xl:border-slate-200 sm:max-xl:[&:nth-child(n+3)]:border-t">
                <div class="flex items-center gap-2 text-sm text-slate-600">
                    <span class="flex size-4 shrink-0 items-center justify-center text-blue-800">
                        {!! $card['icon'] !!}
                    </span>
                    <p class="truncate font-medium">{{ $card['label'] }}</p>
                </div>

                <p class="mt-2.5 text-3xl font-semibold tracking-tight text-slate-900 tabular-nums">
                    {{ $card['value'] }}
                </p>

                <p class="mt-2 flex items-center gap-1.5 text-xs">
                    @if (($card['trend'] ?? 'up') === 'down')
                        <span class="inline-flex items-center gap-0.5 font-medium text-red-600 tabular-nums">
                            <span aria-hidden="true">↓</span>{{ $card['delta'] }}
                        </span>
                    @else
                        <span class="inline-flex items-center gap-0.5 font-medium text-emerald-600 tabular-nums">
                            <span aria-hidden="true">↑</span>{{ $card['delta'] }}
                        </span>
                    @endif
                    <span class="text-slate-500">{{ $card['note'] }}</span>
                </p>
            </div>
        @endforeach
    </div>
</x-app-layout>

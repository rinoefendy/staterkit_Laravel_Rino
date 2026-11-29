@extends('_admin._layout.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $today = now();

        $greeting = match (true) {
            $today->hour < 11 => 'Selamat Pagi',
            $today->hour < 15 => 'Selamat Siang',
            $today->hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    @endphp

    <section
        class="relative overflow-hidden rounded-[36px] bg-gradient-to-b from-primary-50/90 via-white to-primary-100/60 dark:from-neutral-900 dark:via-neutral-900 dark:to-primary-950/35 border border-white dark:border-white/10 shadow-xl shadow-primary-500/10 dark:shadow-black/40 px-6 py-12 sm:px-12 sm:py-16 lg:py-20">

        {{-- Soft Primary Aurora Mesh Background --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div
                class="absolute -top-32 left-1/2 -translate-x-1/2 w-[560px] h-[320px] rounded-full bg-gradient-to-b from-primary-200/45 via-primary-100/30 to-transparent blur-3xl dark:from-primary-500/15 dark:via-primary-600/10">
            </div>
            <div
                class="absolute -bottom-32 -left-20 size-96 rounded-full bg-gradient-to-tr from-primary-200/40 via-primary-100/25 to-transparent blur-3xl dark:from-primary-500/12 dark:via-primary-700/5">
            </div>
            <div
                class="absolute -bottom-28 -right-20 size-96 rounded-full bg-gradient-to-tl from-primary-300/35 via-primary-100/25 to-transparent blur-3xl dark:from-primary-400/12 dark:via-primary-600/10">
            </div>
        </div>

        {{-- Centered Editorial Stack --}}
        <div class="relative max-w-2xl mx-auto flex flex-col items-center text-center gap-8 sm:gap-10">

            {{-- 1. Top Date Pill --}}
            <div
                class="inline-flex items-center gap-2.5 px-4 py-1.5 rounded-full bg-white/80 dark:bg-white/5 backdrop-blur-md border border-primary-100/90 dark:border-white/10 shadow-xs">
                <span class="relative flex size-2">
                    <span
                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full size-2 bg-emerald-500"></span>
                </span>
                <span class="text-xs font-medium tracking-wide text-slate-600 dark:text-neutral-300">
                    {{ $today->translatedFormat('l, d F Y') }}
                </span>
            </div>

            {{-- 2. Focal Soft-Glass Timepiece --}}
            <div class="relative flex items-center justify-center py-2">
                {{-- Soft Halo Behind Clock --}}
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center" aria-hidden="true">
                    <div
                        class="size-52 sm:size-60 rounded-full bg-gradient-to-tr from-primary-200/45 via-white/80 to-primary-300/35 dark:from-primary-500/15 dark:via-primary-600/5 dark:to-primary-400/10 blur-2xl">
                    </div>
                </div>

                <div
                    class="relative px-10 py-6 sm:px-14 sm:py-8 rounded-[28px] bg-white/65 dark:bg-white/[0.04] backdrop-blur-xl border border-white/90 dark:border-white/10 shadow-lg shadow-primary-500/10 dark:shadow-black/35">
                    <div id="dashboard-clock"
                        class="text-6xl sm:text-7xl lg:text-8xl font-extralight tracking-tighter tabular-nums leading-none bg-gradient-to-br from-slate-800 via-primary-800 to-primary-600 dark:from-white dark:via-primary-100 dark:to-primary-300 bg-clip-text text-transparent">
                        {{ $today->format('H:i') }}
                    </div>
                </div>
            </div>

            {{-- Delicate Fading Divider --}}
            <div
                class="w-32 h-px bg-gradient-to-r from-transparent via-primary-300/75 to-transparent dark:via-primary-400/35">
            </div>

            {{-- 3. Greeting & Welcome Copy --}}
            <div class="flex flex-col items-center gap-3">
                <h1 class="text-3xl sm:text-4xl lg:text-[42px] font-semibold tracking-tight leading-tight">
                    <span class="text-slate-500 dark:text-neutral-400 font-light">
                        {{ $greeting }},
                    </span>
                    <span
                        class="bg-gradient-to-r from-primary-600 via-primary-500 to-primary-400 dark:from-primary-300 dark:via-primary-200 dark:to-primary-400 bg-clip-text text-transparent">
                        {{ Auth::user()->name }}
                    </span>
                </h1>

                <p class="text-sm sm:text-base leading-relaxed text-slate-500/90 dark:text-neutral-400 max-w-lg">
                    Selamat datang kembali di Aplikasi Smart Project Starter Kit
                </p>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            (() => {
                if (window.__dashboardClockInterval) {
                    clearInterval(window.__dashboardClockInterval);
                }

                const updateClock = () => {
                    const clock = document.getElementById('dashboard-clock');
                    if (!clock) return;

                    const now = new Date();
                    clock.textContent = now.toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                };

                updateClock();
                window.__dashboardClockInterval = setInterval(updateClock, 1000);
            })();
        </script>
    @endpush
@endsection

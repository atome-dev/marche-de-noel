{{-- Public page, readable without an account (tombola results). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-brand-cream font-sans text-brand-ink antialiased">
        @include('partials.info-banner')
        @include('partials.test-phase-banner')
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-8 sm:py-12">
            <header class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <x-app-logo-icon class="size-10" />
                    <span class="font-display text-lg">{{ config('marche.name') }}</span>
                </a>
                <flux:button size="sm" variant="primary" icon="arrow-right-end-on-rectangle" :href="route('login')">{{ __('auth_pages.login.submit') }}</flux:button>
            </header>

            <main>
                {{ $slot }}
            </main>

            <footer class="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm text-zinc-600">
                <a href="{{ route('tutorial') }}" class="underline underline-offset-4">{{ __('tutorial.link') }}</a>
                <a href="{{ route('privacy') }}" class="underline underline-offset-4">{{ __('privacy.link') }}</a>
            </footer>
        </div>

        @fluxScripts
    </body>
</html>

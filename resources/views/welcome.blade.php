<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="flex min-h-screen items-center justify-center bg-white p-6 antialiased dark:bg-zinc-900">
        <main class="flex w-full max-w-md flex-col gap-8 text-center">
            <div class="flex flex-col gap-3">
                <flux:heading size="xl" level="1">{{ config('app.name') }}</flux:heading>
                <flux:text>{{ __('Report a problem, follow the conversation and get it resolved.') }}</flux:text>
            </div>

            <x-demo-logins />

            <div class="flex justify-center gap-3">
                @auth
                    <flux:button variant="primary" :href="route('dashboard')">{{ __('Open dashboard') }}</flux:button>
                @else
                    <flux:button variant="primary" :href="route('login')">{{ __('Log in') }}</flux:button>
                    <flux:button variant="ghost" :href="route('register')">{{ __('Create account') }}</flux:button>
                @endauth
            </div>

            <p class="flex justify-center gap-6 text-detail">
                <a href="{{ url('docs') }}" class="inline-flex min-h-11 items-center underline">{{ __('API docs') }}</a>
                <a href="https://github.com/romulojr-dev/helpdesk" class="inline-flex min-h-11 items-center underline" target="_blank" rel="noopener">{{ __('Source code') }}</a>
            </p>
        </main>

        @fluxScripts
    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head', ['title' => __('Access refused')])
    </head>
    <body class="min-h-screen bg-white text-sign antialiased">
        <header class="on-sign bg-sign text-white">
            <div class="page flex h-18 items-center lg:h-22">
                <a href="{{ route('home') }}" class="text-2xl font-extrabold lg:text-3xl">{{ config('app.name') }}</a>
            </div>
        </header>

        <x-stripe />

        <main class="page py-9">
            <h1 class="mb-3 text-page font-extrabold">{{ __('Access refused') }}</h1>
            <p class="mb-6 max-w-[60ch]">
                {{ __('Your account is not allowed to open this page. A ticket can only be opened by the person who sent it and by support staff.') }}
            </p>
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="inline-flex min-h-11 items-center font-extrabold underline">
                {{ auth()->check() ? __('Back to your start page') : __('Back to the home page') }}
            </a>
        </main>
    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    @php
        $user = auth()->user();
        // Main links for the role, the home screen first: route => [label, routes that belong to it].
        $links = match ($user->role) {
            \App\Enums\UserRole::Customer => ['tickets.index' => [__('My tickets'), ['tickets.*']]],
            \App\Enums\UserRole::Agent => ['inbox' => [__('Inbox'), ['inbox', 'tickets.*']]],
            \App\Enums\UserRole::Admin => [
                'dashboard' => [__('Dashboard'), ['dashboard']],
                'inbox' => [__('Inbox'), ['inbox', 'tickets.*']],
            ],
        };
        $source = 'https://github.com/romulojr-dev/helpdesk';
    @endphp
    <body class="min-h-screen bg-white text-sign antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-sm focus:border-2 focus:border-sign focus:bg-white focus:px-4 focus:py-2 focus:font-extrabold">
            {{ __('Skip to content') }}
        </a>

        <header class="on-sign bg-sign text-white">
            {{-- Two main links do not fit beside the wordmark on the narrowest phones, so they wrap under it. --}}
            <div class="page flex min-h-18 flex-wrap items-center gap-x-4 gap-y-0 py-2 sm:flex-nowrap sm:gap-x-10 lg:min-h-22">
                <a href="{{ route(array_key_first($links)) }}" class="text-2xl font-extrabold lg:text-3xl" wire:navigate>
                    {{ config('app.name') }}
                </a>

                <nav aria-label="{{ __('Main') }}" @class(['flex gap-4 sm:gap-7', 'max-[24rem]:order-last max-[24rem]:basis-full' => count($links) > 1])>
                    @foreach ($links as $route => [$label, $section])
                        <a
                            href="{{ route($route) }}"
                            @if (request()->routeIs(...$section)) aria-current="page" @endif
                            class="py-2 whitespace-nowrap aria-[current=page]:underline aria-[current=page]:decoration-white aria-[current=page]:decoration-4 aria-[current=page]:underline-offset-8"
                            wire:navigate
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>

                <div class="ms-auto flex items-center gap-6">
                    <a href="{{ url('docs') }}" class="hidden text-detail whitespace-nowrap underline lg:block">
                        {{ __('API docs') }}
                    </a>

                    <a href="{{ $source }}" class="hidden text-detail whitespace-nowrap underline lg:block" target="_blank" rel="noopener">
                        {{ __('Source code') }}
                    </a>

                    @if ($user->is_demo)
                        <span class="hidden rounded-sm border-2 border-white px-2 py-0.5 text-detail font-semibold sm:block">
                            {{ __('Demo account') }}
                        </span>
                    @endif

                    <flux:dropdown position="bottom" align="end">
                        <button type="button" class="flex min-h-11 cursor-pointer items-center gap-2 text-detail font-semibold" data-test="user-menu-button">
                            <span class="max-w-40 truncate max-sm:sr-only">{{ $user->name }}</span>
                            <span class="grid size-9 place-items-center rounded-full bg-white font-extrabold text-sign sm:hidden" aria-hidden="true">{{ $user->initials() }}</span>
                            <flux:icon.chevron-down variant="mini" aria-hidden="true" />
                        </button>

                        <flux:menu>
                            <div class="max-w-64 px-2 py-1.5 text-sm">
                                <p class="truncate font-extrabold">{{ $user->name }}</p>
                                <p class="truncate text-muted">{{ $user->email }}</p>
                            </div>
                            <flux:menu.separator />
                            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                {{ __('Settings') }}
                            </flux:menu.item>
                            <flux:menu.item :href="url('docs')" icon="book-open" class="lg:hidden">
                                {{ __('API docs') }}
                            </flux:menu.item>
                            <flux:menu.item :href="$source" icon="code-bracket" target="_blank" rel="noopener" class="lg:hidden">
                                {{ __('Source code') }}
                            </flux:menu.item>
                            <form method="POST" action="{{ route('logout') }}" class="w-full">
                                @csrf
                                <flux:menu.item
                                    as="button"
                                    type="submit"
                                    icon="arrow-right-start-on-rectangle"
                                    class="w-full cursor-pointer"
                                    data-test="logout-button"
                                >
                                    {{ __('Log out') }}
                                </flux:menu.item>
                            </form>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>
        </header>

        <x-stripe />

        @if ($user->is_demo)
            <p class="page pt-4 sm:hidden">
                <span class="rounded-sm border-2 border-sign px-2 py-0.5 text-detail font-semibold">{{ __('Demo account') }}</span>
            </p>
        @endif

        <main id="main" class="page py-8 lg:py-9">
            {{ $slot }}
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

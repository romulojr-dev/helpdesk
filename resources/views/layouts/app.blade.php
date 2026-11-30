<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    @php
        $user = auth()->user();
        [$homeRoute, $homeLabel] = $user->isStaff()
            ? ['dashboard', __('Dashboard')]
            : ['tickets.index', __('My tickets')];
        $source = 'https://github.com/romulojr-dev/helpdesk';
    @endphp
    <body class="min-h-screen bg-white text-sign antialiased">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-sm focus:border-2 focus:border-sign focus:bg-white focus:px-4 focus:py-2 focus:font-extrabold">
            {{ __('Skip to content') }}
        </a>

        <header class="on-sign bg-sign text-white">
            <div class="page flex h-18 items-center gap-5 sm:gap-10 lg:h-22">
                <a href="{{ route($homeRoute) }}" class="text-2xl font-extrabold lg:text-3xl" wire:navigate>
                    {{ config('app.name') }}
                </a>

                <nav aria-label="{{ __('Main') }}">
                    <a
                        href="{{ route($homeRoute) }}"
                        @if (request()->routeIs('dashboard', 'tickets.*')) aria-current="page" @endif
                        class="py-2 whitespace-nowrap aria-[current=page]:underline aria-[current=page]:decoration-white aria-[current=page]:decoration-4 aria-[current=page]:underline-offset-8"
                        wire:navigate
                    >
                        {{ $homeLabel }}
                    </a>
                </nav>

                <div class="ms-auto flex items-center gap-6">
                    <a href="{{ $source }}" class="hidden text-detail underline md:block" target="_blank" rel="noopener">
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
                            <flux:menu.item :href="$source" icon="code-bracket" target="_blank" rel="noopener" class="md:hidden">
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

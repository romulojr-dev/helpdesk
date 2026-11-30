@if (config('helpdesk.demo_mode'))
    <div {{ $attributes->class('flex flex-col gap-3') }}>
        <flux:text class="text-center">{{ __('Try the demo. No sign-up needed.') }}</flux:text>

        <div class="grid gap-2 sm:grid-cols-3">
            @foreach (\App\Enums\UserRole::cases() as $role)
                <form method="POST" action="{{ route('demo.login', $role) }}">
                    @csrf
                    <flux:button type="submit" class="w-full" data-test="demo-login-{{ $role->value }}">
                        {{ $role->label() }}
                    </flux:button>
                </form>
            @endforeach
        </div>
    </div>
@endif

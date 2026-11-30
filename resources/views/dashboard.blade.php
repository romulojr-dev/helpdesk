<x-layouts::app :title="__('Dashboard')">
    <div class="flex flex-col gap-2">
        <flux:heading size="xl" level="1">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</flux:heading>
        <flux:text>{{ __('Signed in as :role.', ['role' => strtolower(auth()->user()->role->label())]) }}</flux:text>
    </div>
</x-layouts::app>

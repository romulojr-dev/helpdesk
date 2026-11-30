<div>
    <a href="{{ route('tickets.index') }}" class="mb-4 inline-flex min-h-11 items-center gap-2 font-semibold underline" wire:navigate>
        <flux:icon.arrow-left variant="mini" aria-hidden="true" />
        {{ __('My tickets') }}
    </a>

    <h1 class="mb-8 text-page font-extrabold">{{ __('New ticket') }}</h1>

    <div class="grid gap-12 lg:grid-cols-[minmax(0,40rem)_minmax(0,1fr)] lg:gap-20">
        <form wire:submit="save" class="flex flex-col gap-6" novalidate>
            <flux:input
                wire:model="subject"
                :label="__('Subject')"
                :description="__('A short summary, such as “Laptop does not turn on”.')"
                maxlength="255"
                required
            />

            <flux:select wire:model="categoryId" :label="__('Category')" :placeholder="__('Choose a category')" required>
                @foreach ($departments as $department)
                    <optgroup label="{{ $department->name }}">
                        @foreach ($department->categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </flux:select>

            <flux:textarea
                wire:model="description"
                :label="__('Description')"
                :description="__('What happened, and what were you trying to do?')"
                rows="7"
                maxlength="5000"
                required
            />

            <div class="flex flex-wrap items-center gap-6">
                <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="h-12! px-6! text-base!">
                    {{ __('Send ticket') }}
                </flux:button>
                <a href="{{ route('tickets.index') }}" class="inline-flex min-h-11 items-center font-semibold underline" wire:navigate>
                    {{ __('Cancel') }}
                </a>
            </div>
        </form>

        <section aria-labelledby="next-heading">
            <h2 id="next-heading" class="mb-5 text-row font-extrabold">{{ __('What happens next') }}</h2>
            <x-ticket.journey :reply-hours="$replyHours" />
        </section>
    </div>
</div>

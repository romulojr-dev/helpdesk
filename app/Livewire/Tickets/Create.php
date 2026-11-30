<?php

namespace App\Livewire\Tickets;

use App\Actions\Tickets\CreateTicket;
use App\Enums\TicketPriority;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('New ticket')]
class Create extends Component
{
    public string $subject = '';

    public string $categoryId = '';

    public string $description = '';

    public function mount(): void
    {
        $this->authorize('create', Ticket::class);
    }

    public function save(CreateTicket $createTicket): void
    {
        $this->authorize('create', Ticket::class);

        $this->subject = trim($this->subject);
        $this->description = trim($this->description);

        $validated = $this->validate();

        /** @var User $user */
        $user = Auth::user();

        $ticket = $createTicket->handle($user, [
            'subject' => $validated['subject'],
            'category_id' => (int) $validated['categoryId'],
            'description' => $validated['description'],
        ]);

        session()->flash('ticket-created', true);

        $this->redirectRoute('tickets.show', $ticket, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.tickets.create', [
            'departments' => Department::query()->with('categories')->orderBy('id')->get(),
            'replyHours' => TicketPriority::Medium->firstReplyHours(),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'categoryId' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'subject.required' => __('Add a short subject.'),
            'subject.max' => __('Keep the subject under 255 characters.'),
            'categoryId.required' => __('Choose a category.'),
            'categoryId.integer' => __('Choose a category.'),
            'categoryId.exists' => __('Choose a category.'),
            'description.required' => __('Describe the problem.'),
            'description.max' => __('Keep the description under 5,000 characters.'),
        ];
    }
}

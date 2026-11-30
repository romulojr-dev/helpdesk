<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Ticket::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array{subject: string, category_id: int, description: string}
     */
    public function ticketAttributes(): array
    {
        return [
            'subject' => $this->string('subject')->value(),
            'category_id' => $this->integer('category_id'),
            'description' => $this->string('description')->value(),
        ];
    }
}

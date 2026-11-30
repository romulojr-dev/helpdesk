<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Validator;

class UpdateTicketRequest extends FormRequest
{
    private const array CHANGEABLE = ['status', 'priority', 'assignee_id'];

    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('ticket')) ?? false;
    }

    /**
     * Whether the assignee is an active agent is checked by the action.
     *
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'required', Rule::enum(TicketStatus::class)],
            'priority' => ['sometimes', 'required', Rule::enum(TicketPriority::class)],
            'assignee_id' => ['sometimes', 'nullable', 'integer'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->hasAny(self::CHANGEABLE)) {
                $validator->errors()->add('status', __('Send a status, priority or assignee_id to change.'));
            }
        }];
    }

    /**
     * Only the fields that were sent. A null assignee unassigns.
     *
     * @return array{status?: TicketStatus, priority?: TicketPriority, assignee_id?: int|null}
     */
    public function changes(): array
    {
        $changes = [];

        if ($this->has('status')) {
            $changes['status'] = TicketStatus::from($this->string('status')->value());
        }

        if ($this->has('priority')) {
            $changes['priority'] = TicketPriority::from($this->string('priority')->value());
        }

        if ($this->has('assignee_id')) {
            $changes['assignee_id'] = $this->input('assignee_id') === null ? null : $this->integer('assignee_id');
        }

        return $changes;
    }

    /**
     * Descriptions for the generated API documentation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'status' => ['description' => 'open, pending, resolved or closed.', 'example' => 'resolved'],
            'priority' => ['description' => 'low, medium, high or urgent.', 'example' => 'high'],
            'assignee_id' => ['description' => 'The id of an active agent, or null to unassign.', 'example' => 2],
        ];
    }
}

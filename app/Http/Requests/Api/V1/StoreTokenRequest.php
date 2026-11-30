<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreTokenRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Descriptions for the generated API documentation.
     *
     * @return array<string, array<string, mixed>>
     */
    public function bodyParameters(): array
    {
        return [
            'email' => ['description' => 'The email you sign in with.', 'example' => 'customer@demo.test'],
            'password' => ['description' => 'Its password.', 'example' => 'password'],
            'device_name' => ['description' => 'A name to recognise the token by.', 'example' => 'laptop'],
        ];
    }
}

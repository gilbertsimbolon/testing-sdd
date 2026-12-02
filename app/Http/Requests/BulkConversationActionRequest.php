<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkConversationActionRequest extends FormRequest
{
    public const ACTIONS = ['read', 'unread', 'star', 'unstar', 'delete'];

    public const MAX_IDS = 50;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_IDS],
            'ids.*' => ['required', 'string', 'max:100', 'distinct'],
            'action' => ['required', Rule::in(self::ACTIONS)],
        ];
    }
}

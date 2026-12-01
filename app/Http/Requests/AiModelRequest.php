<?php

namespace App\Http\Requests;

use App\Enums\AiCenter\PublishStatus;
use App\Enums\AiCenter\ResponseFormat;
use App\Enums\AiProvider;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiModelRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:255'],
            'provider' => ['required', Rule::enum(AiProvider::class)],
            'api_key' => ['nullable', 'string', 'max:1000'],
            'base_url' => ['nullable', 'url', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'temperature' => ['required', 'numeric', 'between:0,2'],
            'top_p' => ['nullable', 'numeric', 'between:0,1'],
            'max_tokens' => ['required', 'integer', 'between:1,1000000'],
            'reasoning_effort' => ['nullable', 'string', 'max:50'],
            'presence_penalty' => ['nullable', 'numeric', 'between:-2,2'],
            'frequency_penalty' => ['nullable', 'numeric', 'between:-2,2'],
            'response_format' => ['required', Rule::enum(ResponseFormat::class)],
            'timeout' => ['required', 'integer', 'between:1,600'],
        ];
    }

    /**
     * Validated attributes ready to persist. A blank API key is dropped so the
     * stored key is kept (an empty input means "keep the current key").
     *
     * @return array<string, mixed>
     */
    public function modelAttributes(): array
    {
        $data = $this->validated();

        if (blank($data['api_key'] ?? null)) {
            unset($data['api_key']);
        }

        $data['enabled'] = $this->boolean('enabled', true);
        $data['status'] = PublishStatus::Published->value;

        return $data;
    }
}

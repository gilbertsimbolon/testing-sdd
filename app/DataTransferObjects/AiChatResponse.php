<?php

namespace App\DataTransferObjects;

final readonly class AiChatResponse
{
    /**
     * @param  array<string, mixed>  $usage
     */
    public function __construct(
        public string $content,
        public array $usage = [],
        public ?string $model = null,
    ) {}

    /**
     * @return array{content: string, usage: array<string, mixed>, model: ?string}
     */
    public function toArray(): array
    {
        return [
            'content' => $this->content,
            'usage' => $this->usage,
            'model' => $this->model,
        ];
    }
}

<?php

namespace App\Enums;

enum AiProvider: string
{
    case OpenAi = 'openai';
    case OpenRouter = 'openrouter';
    case Anthropic = 'anthropic';
    case Gemini = 'gemini';
    case Ollama = 'ollama';

    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'OpenAI',
            self::OpenRouter => 'OpenRouter',
            self::Anthropic => 'Anthropic Claude',
            self::Gemini => 'Google Gemini',
            self::Ollama => 'Ollama',
        };
    }

    public function defaultBaseUrl(): string
    {
        return match ($this) {
            self::OpenAi => 'https://api.openai.com/v1',
            self::OpenRouter => 'https://openrouter.ai/api/v1',
            self::Anthropic => 'https://api.anthropic.com',
            self::Gemini => 'https://generativelanguage.googleapis.com/v1beta',
            self::Ollama => 'http://localhost:11434/v1',
        };
    }

    /**
     * The API key from .env (config/ai.php); never read from the database.
     */
    public function apiKey(): ?string
    {
        $key = config("ai.providers.{$this->value}.api_key");

        return filled($key) ? (string) $key : null;
    }

    public function apiKeyEnvVariable(): string
    {
        return match ($this) {
            self::OpenAi => 'OPENAI_API_KEY',
            self::OpenRouter => 'OPENROUTER_API_KEY',
            self::Anthropic => 'ANTHROPIC_API_KEY',
            self::Gemini => 'GEMINI_API_KEY',
            self::Ollama => 'OLLAMA_API_KEY',
        };
    }

    public function defaultModel(): string
    {
        return match ($this) {
            self::OpenAi => 'gpt-4o',
            self::OpenRouter => 'openai/gpt-4o',
            self::Anthropic => 'claude-sonnet-4-5',
            self::Gemini => 'gemini-2.0-flash',
            self::Ollama => 'llama3.1',
        };
    }
}

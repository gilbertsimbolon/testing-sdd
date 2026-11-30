<?php

namespace App\Enums;

enum AiProvider: string
{
    case OpenAi = 'openai';
    case OpenRouter = 'openrouter';
    case Anthropic = 'anthropic';
    case Gemini = 'gemini';
    case Ollama = 'ollama';
}

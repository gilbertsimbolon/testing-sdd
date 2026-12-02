<?php

namespace App\Console\Commands;

use App\Exceptions\AiNotConfiguredException;
use App\Services\AI\AiClientInterface;
use App\Services\AI\AiConfigurationService;
use Illuminate\Console\Command;
use Throwable;

class AiCheckCommand extends Command
{
    protected $signature = 'ai:check';

    protected $description = 'Prints the AI configuration of .env and sends one tiny test message to the provider (the API key is never printed)';

    public function handle(AiConfigurationService $configuration, AiClientInterface $client): int
    {
        try {
            $this->table(['Setting', 'Value'], [
                ['AI_ENABLED', $configuration->isEnabled() ? 'true' : 'false'],
                ['AI_PROVIDER', $configuration->getProvider()->value],
                ['AI_MODEL', $configuration->getModel()],
                ['AI_BASE_URL', $configuration->getBaseUrl()],
                ['AI_MAX_TOKENS', (string) $configuration->getMaxTokens()],
                ['AI_API_KEY', $configuration->isConfigured() ? 'terisi' : 'kosong'],
            ]);

            $reply = $client->chat([['role' => 'user', 'content' => 'Reply with the single word OK.']]);
        } catch (AiNotConfiguredException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('The AI provider did not answer: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('OK: the provider answered ('.mb_strlen((string) ($reply['content'] ?? '')).' characters).');

        return self::SUCCESS;
    }
}

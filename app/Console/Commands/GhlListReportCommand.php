<?php

namespace App\Console\Commands;

use App\Services\Ghl\GhlParserService;
use App\Services\Ghl\GoHighLevelApiService;
use App\Services\Inbox\GhlInboxListService;
use Illuminate\Console\Command;
use Throwable;

class GhlListReportCommand extends Command
{
    protected $signature = 'ghl:list-report {--limit=20 : Rows to read} {--sort=latest_all : Sort choice of the inbox list}';

    protected $description = 'Prints the first rows GoHighLevel returns for the conversation list, with the dates the inbox derives from them, to compare with the GHL screen (no message content is printed)';

    public function handle(GoHighLevelApiService $api, GhlParserService $parser): int
    {
        $sort = GhlInboxListService::SORTS[(string) $this->option('sort')] ?? GhlInboxListService::SORTS[GhlInboxListService::DEFAULT_SORT];
        $params = ['limit' => max(1, min(100, (int) $this->option('limit'))), 'sortBy' => $sort['sortBy'], 'sort' => $sort['sort']];

        try {
            $response = $api->getConversations($params);
        } catch (Throwable $e) {
            $this->error('The list could not be read: '.$e->getMessage());

            return self::FAILURE;
        }

        $rows = array_values(array_filter((array) ($response['conversations'] ?? []), 'is_array'));

        $this->line('Sent: '.json_encode($params).' | total reported by GHL: '.json_encode($response['total'] ?? null).' | rows: '.count($rows));
        $this->line('Keys of the first row: '.implode(', ', array_keys($rows[0] ?? [])));

        $this->table(
            ['#', 'id', 'name', 'type', 'unread', 'lastMessageDate (raw)', 'dateUpdated (raw)', 'shown time (UTC)'],
            collect($rows)->map(function (array $row, int $index) use ($parser): array {
                $parsed = $parser->conversationFromSearchApi($row);

                return [
                    $index + 1,
                    $parsed->ghlConversationId,
                    mb_substr((string) $parsed->contactName, 0, 24),
                    $parsed->channel,
                    $parsed->unreadCount,
                    json_encode($row['lastMessageDate'] ?? null),
                    json_encode($row['dateUpdated'] ?? null),
                    $parsed->lastActivityAt?->utc()->format('Y-m-d H:i:s'),
                ];
            })->all(),
        );

        return self::SUCCESS;
    }
}

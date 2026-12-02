<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use App\Services\Ghl\GhlParserService;
use App\Services\Ghl\GoHighLevelApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GhlSyncConversationsCommand extends Command
{
    protected $signature = 'ghl:sync-conversations {--pages=3 : Pages of 100 conversations to read, newest first}';

    protected $description = 'Refreshes, in the background, the local conversations the agents already worked on from the newest conversations of GoHighLevel (no conversation is created)';

    public function handle(GoHighLevelApiService $api, GhlParserService $parser): int
    {
        $params = ['limit' => 100, 'sortBy' => 'last_message_date', 'sort' => 'desc'];
        $updated = 0;

        for ($page = 1; $page <= max(1, (int) $this->option('pages')); $page++) {
            try {
                $response = $api->getConversations($params);
            } catch (Throwable $e) {
                $this->error("Page {$page} could not be read: ".$e->getMessage());

                return self::FAILURE;
            }

            $rows = array_values(array_filter((array) ($response['conversations'] ?? []), 'is_array'));

            foreach ($rows as $row) {
                $data = $parser->conversationFromSearchApi($row);
                $anchor = Conversation::query()->where('ghl_conversation_id', $data->ghlConversationId)->first();

                if ($anchor === null) {
                    continue;
                }

                $anchor->forceFill(array_filter([
                    'last_message_at' => $data->lastActivityAt,
                    'subject' => $data->subject !== null ? mb_substr($data->subject, 0, 100) : null,
                    'contact_name' => $data->contactName,
                    'synced_at' => now(),
                ], fn ($value) => $value !== null))->save();
                $updated++;
            }

            $last = $rows !== [] ? end($rows) : null;

            if (count($rows) < 100 || ! isset($last['id'])) {
                break;
            }

            $params['startAfterDate'] = $last['lastMessageDate'] ?? $last['dateUpdated'] ?? null;
            $params['startAfter'] = (string) $last['id'];
        }

        Cache::forget('ghl_unread_conversations_total');
        $this->info("{$updated} local conversations refreshed.");

        return self::SUCCESS;
    }
}

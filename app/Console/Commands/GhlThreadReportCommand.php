<?php

namespace App\Console\Commands;

use App\Services\Ghl\GhlParserService;
use App\Services\Ghl\GhlThreadLoader;
use App\Services\Ghl\GoHighLevelApiService;
use Illuminate\Console\Command;
use Throwable;

class GhlThreadReportCommand extends Command
{
    protected $signature = 'ghl:thread-report {conversation : GHL conversation id} {--pages=5 : Pages of 100 entries to read}';

    protected $description = 'Lists what GoHighLevel returns for a conversation and what the inbox shows for each entry (no message content is printed)';

    public function handle(GoHighLevelApiService $api, GhlParserService $parser, GhlThreadLoader $loader): int
    {
        $conversationId = (string) $this->argument('conversation');
        $params = ['limit' => 100];
        $rows = [];
        $shape = null;
        $pagesRead = 0;
        $hasNext = false;

        for ($page = 1; $page <= max(1, (int) $this->option('pages')); $page++) {
            try {
                $response = $api->getConversationMessages($conversationId, $params);
            } catch (Throwable $e) {
                $this->error("Page {$page} could not be read: ".$e->getMessage());

                return self::FAILURE;
            }

            $pagesRead++;
            $entries = $loader->extractMessages($response);

            foreach ($entries as $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $shape ??= implode(', ', array_keys($entry));
                $rows[] = $this->rowFor($entry, $page, $parser);
            }

            [$hasNext, $lastMessageId] = $loader->nextPage($response);

            if (! $hasNext || $lastMessageId === null) {
                $hasNext = false;

                break;
            }

            $params = ['limit' => 100, 'lastMessageId' => $lastMessageId];
        }

        $this->table(['Page', 'Entry id', 'Type', 'Direction', 'Date', 'Body', 'Emails', 'Inbox shows'], $rows);

        $outcomes = array_count_values(array_column($rows, 7));

        $this->line('Pages read: '.$pagesRead.($hasNext ? ' (more pages exist in GHL)' : ' (last page reached)'));
        $this->line('Entries: '.count($rows));

        foreach ($outcomes as $outcome => $count) {
            $this->line("  {$outcome}: {$count}");
        }

        $this->line('Fields of the first entry: '.($shape ?? '-'));

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return array<int, string|int>
     */
    private function rowFor(array $entry, int $page, GhlParserService $parser): array
    {
        $emailIds = $parser->emailIdsToHydrate($entry);
        $hasBody = filled($entry['body'] ?? null) || filled($entry['html'] ?? null) || filled($entry['text'] ?? null);

        $parser->keepUnloadedEmails = true;
        $before = $parser->unloadedEmails;

        try {
            $count = count($parser->messagesFromSearchApi($entry));
            $unloaded = $parser->unloadedEmails - $before;
            $outcome = match (true) {
                $count === 0 => 'NOT SHOWN (no message built)',
                $unloaded > 0 => "placeholder ({$unloaded} email unreadable)",
                default => $count === 1 ? 'shown' : "shown ({$count} messages)",
            };
        } catch (Throwable $e) {
            $outcome = 'NOT SHOWN (error: '.class_basename($e).')';
        } finally {
            $parser->keepUnloadedEmails = false;
        }

        return [
            $page,
            (string) ($entry['id'] ?? '?'),
            (string) ($entry['messageType'] ?? $entry['type'] ?? '?'),
            (string) ($entry['direction'] ?? '?'),
            (string) ($entry['dateAdded'] ?? '?'),
            $hasBody ? 'yes' : 'no',
            count($emailIds),
            $outcome,
        ];
    }
}

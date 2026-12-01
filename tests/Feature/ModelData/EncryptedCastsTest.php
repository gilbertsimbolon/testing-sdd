<?php

use Illuminate\Support\Facades\Schema;

test('ai configuration is not stored in the database', function () {
    expect(Schema::hasTable('ai_models'))->toBeFalse()
        ->and(Schema::hasTable('ai_settings'))->toBeFalse()
        ->and(Schema::hasColumn('ai_logs', 'ai_model_id'))->toBeFalse()
        ->and(Schema::hasColumns('ai_logs', ['provider', 'model']))->toBeTrue();
});

test('there are no gmail tables or columns', function () {
    expect(Schema::hasTable('gmail_accounts'))->toBeFalse()
        ->and(Schema::hasTable('gmail_settings'))->toBeFalse()
        ->and(Schema::hasColumn('conversations', 'gmail_account_id'))->toBeFalse()
        ->and(Schema::hasColumn('conversations', 'gmail_thread_id'))->toBeFalse()
        ->and(Schema::hasColumn('messages', 'gmail_message_id'))->toBeFalse();
});

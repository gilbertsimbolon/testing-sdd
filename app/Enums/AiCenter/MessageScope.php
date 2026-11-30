<?php

namespace App\Enums\AiCenter;

enum MessageScope: string
{
    case EntireThread = 'entire_thread';
    case CustomerOnly = 'customer_only';
    case LatestN = 'latest_n';
    case RelevantOnly = 'relevant_only';
    case SelectedMessages = 'selected_messages';
    case SinceDate = 'since_date';
}

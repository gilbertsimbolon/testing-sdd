<?php

namespace App\Enums\AiCenter;

enum ConditionField: string
{
    case Intent = 'intent';
    case Priority = 'priority';
    case Sentiment = 'sentiment';
    case CustomerStatus = 'customer_status';
    case RefundRequested = 'refund_requested';
    case EscalationRequired = 'escalation_required';
    case Channel = 'channel';
    case ConfidenceScore = 'confidence_score';
    case Plan = 'plan';
    case Country = 'country';
    case IsVip = 'is_vip';
    case SubscriptionStatus = 'subscription_status';
    case OrderCompleted = 'order_completed';
    case InvoiceExists = 'invoice_exists';
    case DaysSincePurchase = 'days_since_purchase';
}

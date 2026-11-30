<?php

namespace App\Enums\AiCenter;

enum KnowledgeBaseType: string
{
    case Faq = 'faq';
    case Policy = 'policy';
    case RefundPolicy = 'refund_policy';
    case CompanyPolicy = 'company_policy';
    case BillingPolicy = 'billing_policy';
    case AccountPolicy = 'account_policy';
    case Sop = 'sop';
    case Terms = 'terms';
    case ProductDocumentation = 'product_documentation';
    case Technical = 'technical';
    case Troubleshooting = 'troubleshooting';
    case InternalGuide = 'internal_guide';
    case Product = 'product';
    case BusinessRule = 'business_rule';
    case General = 'general';
    case Escalation = 'escalation';
    case Template = 'template';
    case Procedure = 'procedure';
    case Communication = 'communication';
    case Pricing = 'pricing';
    case Documentation = 'documentation';
}

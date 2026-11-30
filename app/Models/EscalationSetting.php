<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'resolved_email_subject', 'resolved_email_body', 'reminder_email_subject', 'reminder_email_body', 'whatsapp_template', 'sheet_template', 'in_progress_email_subject', 'in_progress_email_body', 'approved_email_subject', 'approved_email_body', 'rejected_email_subject', 'rejected_email_body',
])]
class EscalationSetting extends Model
{
    //
}

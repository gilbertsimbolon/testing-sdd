<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workflow_execution_id', 'node_id', 'node_type', 'label', 'status', 'step_order', 'started_at', 'completed_at', 'input_summary', 'output_summary', 'token_usage', 'error', 'completed_by_type', 'completed_by_id', 'completed_by_name',
])]
class WorkflowExecutionStep extends Model
{
    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function workflowExecution(): BelongsTo
    {
        return $this->belongsTo(WorkflowExecution::class);
    }
}

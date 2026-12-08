<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'payload' => 'object',
    ];

    const TIMEOUT_PROCESSING_SECONDS = 60;

    const STATUS_PENDING = 'PENDING';
    const STATUS_PROCESSING = 'PROCESSING';
    const STATUS_COMPLETED = 'COMPLETED';
    const STATUS_FAILED = 'FAILED';

    public function markAsProcessing()
    {
        $this->update(['status' => self::STATUS_PROCESSING]);
    }

    public function markAsFailed($err)
    {
        $this->update(['status' => self::STATUS_FAILED, 'last_error' => $err]);
    }

    public function markAsCompleted($eventType)
    {
        $this->update(['status' => self::STATUS_COMPLETED, 'event_type' => $eventType]);
    }
}

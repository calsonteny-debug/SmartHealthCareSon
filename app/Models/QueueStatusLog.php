<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QueueStatusLog extends Model
{
    protected $guarded = [];

    public function queue()
    {
        return $this->belongsTo(Queue::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}

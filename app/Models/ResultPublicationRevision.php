<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultPublicationRevision extends Model
{
    protected $fillable = [
        'result_publication_id',
        'revision_number',
        'previous_status',
        'captured_by',
        'captured_at',
        'reason',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'captured_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function publication(): BelongsTo
    {
        return $this->belongsTo(ResultPublication::class, 'result_publication_id');
    }

    public function capturedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captured_by');
    }
}

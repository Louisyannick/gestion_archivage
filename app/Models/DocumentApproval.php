<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;

class DocumentApproval extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentApprovalFactory> */
    use HasFactory, LogsActivity;
    protected $fillable = [
    'document_id', 'user_id', 'status',
    'comment', 'signature_token', 'signed_at'
];

    public function document() {
        return $this->belongsTo(Document::class);
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function activities()
{
    return $this->morphMany(ActivityLog::class, 'loggable');
}
public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('document_approvals')
            ->setDescriptionForEvent(fn(string $eventName) => "Approbation de document {$eventName}");
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DocumentWorkflow extends Model
{
    use LogsActivity;
    protected $fillable = [
        'document_id',
        'user_id',
        'step_order',
        'status',
        'comment',
        'actioned_at'
    ];

    protected $casts = [
        'actioned_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('document_workflows')
            ->setDescriptionForEvent(fn(string $eventName) => "Étape {$this->step_order} du circuit de validation {$eventName}");
    }
    // Liaison vers le document lié
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    // Liaison vers l'acteur qui doit valider (le responsable)
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

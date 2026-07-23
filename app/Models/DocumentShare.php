<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DocumentShare extends Model

{
    use LogsActivity;

    protected $fillable = [
        'document_id',
        'shared_with_department_id',
        'shared_with_service_id',
        'shared_with_user_id',
        'permission',
        'shared_by'
    ];

    // Liaison vers le document partagé
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    // Liaison vers l'utilisateur cible (si partagé avec une personne précise)
    public function sharedWithUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shared_with_user_id');
    }

    // Liaison vers la direction cible
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'shared_with_department_id');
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
            ->useLogName('document_shares')
            ->setDescriptionForEvent(fn(string $eventName) => "Partage de document {$eventName}");
    }
}

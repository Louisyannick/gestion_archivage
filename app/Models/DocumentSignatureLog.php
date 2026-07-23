<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DocumentSignatureLog extends Model
{
    use LogsActivity;
    protected $table = 'document_signatures_logs';
    protected $fillable = [
        'document_id', 'user_id', 'department_id', 'action_type', 'signed_at', 'ip_address', 'user_agent'
    ];

    // Dates à traiter comme des instances Carbon
    protected $casts = [
        'signed_at' => 'datetime',
    ];
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->useLogName('signatures')
            ->setDescriptionForEvent(fn(string $eventName) => "Action de signature enregistrée ({$eventName})");
    }
    public function document() {
        return $this->belongsTo(Document::class)->withTrashed();
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function department() {
        return $this->belongsTo(Department::class);
    }
}

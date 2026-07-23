<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\SoftDeletes;

class Configuration extends Model
{
    use LogsActivity;
    protected $fillable = [
        'app_name',
        'app_logo',
        'app_url',
        'contact_email',
        'version_app',
        'footer_text'
    ];

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'loggable');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('configurations')
            ->setDescriptionForEvent(fn(string $eventName) => "Paramètre système '{$this->key}' {$eventName}");
    }
}

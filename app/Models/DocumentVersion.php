<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DocumentVersion extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentVersionFactory> */
    use HasFactory;
    use SoftDeletes;
    use LogsActivity;
    protected $fillable = ['document_id', 'file_path', 'version_number', 'user_id', 'deleted_at'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('document_versions')
            ->setDescriptionForEvent(fn(string $eventName) => "Version v{$this->version_number} {$eventName}");
    }
    public function document() {
        return $this->belongsTo(Document::class);
    }
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

class Document extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFactory> */
    use HasFactory;
    use SoftDeletes;
    protected $fillable = [
    'reference',
    'title',
    'description',
    'file_path',
    'file_extension',
    'file_size',
    'category',
    'status',
    'user_id',
    'department_id',
    'service_id',
    'current_version'
];

    protected static function booted()
    {
        // 1. Génération de la référence unique (Norme Administrative)
        static::creating(function ($document) {
        // Correction ici : on cherche le département manuellement pour être sûr d'avoir le code
        $dept = \App\Models\Department::find($document->department_id);
        $deptCode = $dept ? $dept->code : 'GEN';

        $year = date('Y');

        // On compte les docs existants pour ce département cette année
        $count = self::where('department_id', $document->department_id)
            ->whereYear('created_at', $year)
            ->count() + 1;

        // On assigne la référence
        $document->reference = 'ARC-' . strtoupper($deptCode) . '-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    });
        // 2. Log après création
        static::created(function ($document) {
            self::logAction($document, 'created', "Archivage initial du document : {$document->title}");
        });

        // 3. Log après modification (en stockant les changements dans 'properties')
        static::updated(function ($document) {
            $changes = [
                'old' => array_intersect_key($document->getOriginal(), $document->getDirty()),
                'new' => $document->getDirty()
            ];
            self::logAction($document, 'updated', "Mise à jour des informations du document", $changes);
        });

        // 4. Log avant suppression
        static::deleted(function ($document) {
            self::logAction($document, 'deleted', "Suppression (Soft Delete) du document référence {$document->reference}");
        });
    }

    // Fonction Helper pour centraliser la création de logs
    protected static function logAction($document, $action, $description, $properties = null)
    {
        // Si on est en mode console (Seeder), on peut mettre un ID par défaut ou null
    $userId = Auth::id() ?? 1; // 1 étant souvent l'ID de ton SuperAdmin

        ActivityLog::create([
            'user_id' => Auth::id() ?? 1,
            'action' => $action,
            'loggable_type' => get_class($document),
            'loggable_id' => $document->id,
            'description' => $description,
            'properties' => json_encode($properties), // Important pour stocker les changements
            'ip_address' => request()->ip() ?? '127.0.0.1',
            'user_agent' => request()->userAgent() ?? 'System/Console',
        ]);
    }


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function versions()
    {
        return $this->hasMany(DocumentVersion::class);
    }
    public function approvals()
    {
        return $this->hasMany(DocumentApproval::class);
    }

    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'loggable');
    }
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}

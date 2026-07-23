<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;

class Document extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFactory> */
    use HasFactory;
    use SoftDeletes;
    use LogsActivity;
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
    'current_version',
    'is_internal',
    'content',

    'signed_by',
    'signature_path',

    'is_signed',
    'signed_at',
];


    protected static function booted()
{
    // 1. Génération de la référence unique (Prise en compte du Soft Delete)
    static::creating(function ($document) {
        $dept = \App\Models\Department::find($document->department_id);
        $deptCode = $dept ? $dept->code : 'GEN';
        $year = date('Y');

        // 🌟 CORRECTION ICI : 'withTrashed()' pour compter aussi les documents masqués/supprimés
        $count = self::withTrashed()
            ->where('department_id', $document->department_id)
            ->whereYear('created_at', $year)
            ->count() + 1;

        $document->reference = 'ARC-' . strtoupper($deptCode) . '-' . $year . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        // Si c'est une création interne, on s'assure que le chemin du fichier est nul au début
        if ($document->is_internal) {
            $document->file_extension = 'pdf';
        }
    });

    // 2. Log après création
    static::created(function ($document) {
        $type = $document->is_internal ? 'Rédaction interne' : 'Upload';
        self::logAction($document, 'created', "[$type] Archivage initial : {$document->title}");
    });

    // 3. Log après modification + Logique de génération PDF
    static::updated(function ($document) {
        // Logique de traçabilité
        $changes = [
            'old' => array_intersect_key($document->getOriginal(), $document->getDirty()),
            'new' => $document->getDirty()
        ];
        self::logAction($document, 'updated', "Mise à jour du document", $changes);

        // LOGIQUE DE GÉNÉRATION AUTOMATIQUE :
        // Si le document interne passe à 'validated', on génère le PDF physique
        if (
            $document->is_internal &&
            $document->isDirty('status') &&
            $document->status === 'validated' &&
            empty($document->file_path)
        ) {
            $document->generatePhysicalPdf();
        }
    });

    // 4. Log après suppression (Soft Delete)
    static::deleted(function ($document) {
        self::logAction($document, 'deleted', "Suppression du document {$document->reference}");
    });
}

    /**
     * Transforme le contenu HTML en fichier PDF réel
     */
    public function generatePhysicalPdf()
{
    $document = self::with([
        'user',
        'department',
        'service',
        'signer'
    ])->findOrFail($this->id);

    $pdf = Pdf::loadView(
        'documents.document_template',
        ['document' => $document]
    )->setOptions([
        'isRemoteEnabled' => true,
        'isHtml5ParserEnabled' => true,
        'defaultFont' => 'Arial'
    ]);

    $fileName = 'private/documents/' . $document->reference . '.pdf';

    // NETTOYAGE : Si un ancien PDF existait déjà sous ce nom, on le supprime du disque
    if (Storage::disk('local')->exists($fileName)) {
        Storage::disk('local')->delete($fileName);
    }

    // On écrit le tout nouveau PDF mis à jour
    Storage::disk('local')->put(
        $fileName,
        $pdf->output()
    );

    $document->updateQuietly([
        'file_path' => $fileName,
        'file_size' => Storage::disk('local')->size($fileName)
    ]);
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
    public function signer()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    /**
 * Récupérer tous les partages de ce document.
 */
public function shares(): HasMany
{
    return $this->hasMany(DocumentShare::class);
}

/**
 * Récupérer toutes les étapes du circuit de validation de ce document.
 */
public function workflows(): HasMany
{
    return $this->hasMany(DocumentWorkflow::class)->orderBy('step_order', 'asc');
}

/**
 * Liaison vers l'utilisateur qui verrouille actuellement le document (s'il y en a un).
 */
    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('documents')
            ->setDescriptionForEvent(fn(string $eventName) => "Document {$this->reference} ({$this->title}) {$eventName}");
    }
}

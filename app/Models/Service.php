<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;

class Service extends Model
{
    /** @use HasFactory<\Database\Factories\ServiceFactory> */
    use HasFactory;
    use LogsActivity;
    protected $fillable = ['name', 'code', 'department_id'];

public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('services')
            ->setDescriptionForEvent(fn(string $eventName) => "Service {$this->name} ({$this->code}) {$eventName}");
    }

protected static function booted()
{
    static::creating(function ($service) {
        if (empty($service->code)) {
            // 1. Nettoyer le nom du service
            $cleanName = Str::slug($service->name, ' ');
            $words = explode(' ', strtoupper($cleanName));

            $code = '';
            // 2. Générer l'acronyme
            if (count($words) >= 2) {
                foreach ($words as $word) {
                    if (!in_array($word, ['DE', 'LA', 'LE', 'LES', 'ET', 'DU', 'D\'', 'POUR', 'AU'])) {
                        $code .= substr($word, 0, 1);
                    }
                }
            }

            // Si le nom n'a qu'un seul mot (ex: "Achats"), on prend les 3 premières lettres
            if (strlen($code) < 2) {
                $code = substr(str_replace(' ', '', strtoupper($cleanName)), 0, 3);
            }

            // 3. Gestion des doublons pour la table services
            $originalCode = $code;
            $counter = 1;

            while (self::where('code', $code)->exists()) {
                $code = $originalCode . $counter;
                $counter++;
            }

            $service->code = $code;
        }
    });
}
    public function department() {
    return $this->belongsTo(Department::class, 'department_id');
    }

    public function companies() {
        return $this->hasOneThrough(Companie::class, Department::class, 'id', 'id', 'department_id', 'company_id');
    }
    // public function activities()
    // {
    //     return $this->morphMany(ActivityLog::class, 'loggable');
    // }

}

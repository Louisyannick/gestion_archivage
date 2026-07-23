<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;

class Department extends Model
{
    /** @use HasFactory<\Database\Factories\DepartmentFactory> */
    use HasFactory,LogsActivity;
    protected $fillable = ['name', 'code', 'company_id'];

protected static function booted()
{
    static::creating(function ($department) {
        if (empty($department->code)) {
            // 1. Nettoyer le nom (enlever les accents, mettre en majuscules)
            $cleanName = Str::slug($department->name, ' '); // ex: "Ressources Humaines" -> "ressources humaines"
            $words = explode(' ', strtoupper($cleanName));

            $code = '';
            // 2. Générer l'acronyme basé sur les premières lettres des mots
            if (count($words) >= 2) {
                foreach ($words as $word) {
                    // On ignore les petits mots de liaison comme "DE", "LA", "ET"
                    if (!in_array($word, ['DE', 'LA', 'LE', 'LES', 'ET', 'DU', 'D\''])) {
                        $code .= substr($word, 0, 1);
                    }
                }
            }

            // Si le nom n'a qu'un seul mot (ex: "Finances"), on prend les 3 premières lettres
            if (strlen($code) < 2) {
                $code = substr(str_replace(' ', '', strtoupper($cleanName)), 0, 3);
            }

            // 3. Gestion des doublons en base de données
            $originalCode = $code;
            $counter = 1;

            while (self::where('code', $code)->exists()) {
                $code = $originalCode . $counter;
                $counter++;
            }

            $department->code = $code;
        }
    });
}
    public function users() {
        return $this->hasMany(User::class);
        }

    public function documents() {
        return $this->hasMany(Document::class);
        }

    public function companies() {
        return $this->belongsTo(Companie::class, 'company_id', 'id');
        }

    public function services() {
        return $this->hasMany(Service::class);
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
            ->useLogName('departments')
            ->setDescriptionForEvent(fn(string $eventName) => "Département {$this->name} ({$this->code}) {$eventName}");
    }
}

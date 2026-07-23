<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;
class Companie extends Model
{
    /** @use HasFactory<\Database\Factories\CompanieFactory> */
    use HasFactory, LogsActivity;
    protected $fillable = ['name', 'registration_number', 'email', 'address', 'phone'];

    protected static function booted()
    {
        static::creating(function ($company) {
            $currentYear = date('Y'); // Utilise l'année en cours (ex: 2026)

            // 1. On compte combien d'entreprises ont été créées cette année
            $currentYearCount = DB::table('companies')
                ->whereYear('created_at', $currentYear)
                ->count();

            $nextNumber = $currentYearCount + 1;

            // 2. On formate le numéro sur 4 chiffres (ex: 0001, 0015, 1234)
            $sequence = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            // 3. On attribue automatiquement la valeur au modèle avant l'enregistrement
            $company->registration_number = "RG-LBV-{$currentYear}-B-{$sequence}";
        });
    }
    public function departments() {
        return $this->hasMany(Department::class, 'company_id');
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
            ->useLogName('companies')
            ->setDescriptionForEvent(fn(string $eventName) => "Entreprise {$this->name} ({$this->code}) {$eventName}");
    }

}

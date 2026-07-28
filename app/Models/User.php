<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Activitylog\Traits\LogsActivity; // 1. Importer le Trait Spatie
use Spatie\Activitylog\LogOptions;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;
    use SoftDeletes;
    use HasRoles;
    use LogsActivity;


    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'address',
        'number',
        'date_naiss',
        'photo',
        'role',
        'department_id',
        'service_id',
        'job_title'
    ];
    protected $casts = [
        'date_naiss' => 'date',
    ];
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept(['password', 'remember_token']) // Sécurité : Ne jamais logger le mot de passe
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('users')
            ->setDescriptionForEvent(fn(string $eventName) => "Utilisateur {$this->name} ({$this->email}) {$eventName}");
    }
    public function isOnline()
    {
        return DB::table('sessions')
            ->where('user_id', $this->id)
            ->where('last_activity', '>', now()->subMinutes(15)->getTimestamp())
            ->exists();
    }
    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class);
    }
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
    public function activities()
    {
        return $this->morphMany(ActivityLog::class, 'loggable');
    }

    // Accès indirect à l'Entreprise (via le département)
    public function company()
    {
        // On passe par le modèle Department pour atteindre Companie
        return $this->hasOneThrough(Companie::class, Department::class, 'id', 'id', 'department_id', 'company_id');
    }
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}

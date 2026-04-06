<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;
    use SoftDeletes;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'service_id',
        'job_title'
    ];
    public function isOnline()
        {
            return DB::table('sessions')
                ->where('user_id', $this->id)
                ->where('last_activity', '>', now()->subMinutes(5)->getTimestamp())
                ->exists();
        }
    public function department() {
        return $this->belongsTo(Department::class, 'department_id');
        }

    public function documents() {
        return $this->hasMany(Document::class);
        }
        public function service() {
    return $this->belongsTo(Service::class, 'service_id');
}

// Accès indirect à l'Entreprise (via le département)
public function company() {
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

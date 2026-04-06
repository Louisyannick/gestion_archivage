<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    /** @use HasFactory<\Database\Factories\ServiceFactory> */
    use HasFactory;
    protected $fillable = ['name', 'code', 'department_id'];

    public function department() {
    return $this->belongsTo(Department::class, 'department_id');
    }

    // Relation "Through" pour obtenir l'entreprise directement
    public function companies() {
        return $this->hasOneThrough(Companie::class, Department::class, 'id', 'id', 'department_id', 'company_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    /** @use HasFactory<\Database\Factories\DepartmentFactory> */
    use HasFactory;
    protected $fillable = ['name', 'code', 'company_id'];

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

}

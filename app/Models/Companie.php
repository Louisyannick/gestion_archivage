<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Companie extends Model
{
    /** @use HasFactory<\Database\Factories\CompanieFactory> */
    use HasFactory;
    protected $fillable = ['name', 'registration_number', 'email', 'address', 'phone'];

    public function departments() {
        return $this->hasMany(Department::class, 'company_id');
        }


}

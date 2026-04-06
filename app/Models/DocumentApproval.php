<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DocumentApproval extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentApprovalFactory> */
    use HasFactory;
    protected $fillable = [
    'document_id', 'user_id', 'status',
    'comment', 'signature_token', 'signed_at'
];

    public function document() {
        return $this->belongsTo(Document::class);
    }

    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
}

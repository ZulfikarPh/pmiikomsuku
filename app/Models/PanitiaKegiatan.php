<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PanitiaKegiatan extends Model
{
    use HasFactory;

    protected $table = 'panitia_kegiatan';

    protected $fillable = [
        'kegiatan_id',
        'user_id',
        'jabatan_panitia',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(KegiatanKaderisasi::class, 'kegiatan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

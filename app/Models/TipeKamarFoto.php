<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TipeKamarFoto extends Model
{
    use HasFactory;

    protected $table = 'tipe_kamar_fotos';
    protected $primaryKey = 'id_foto';

    protected $fillable = [
        'id_tipe_kamar',
        'foto_url',
        'caption',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function tipeKamar(): BelongsTo
    {
        return $this->belongsTo(TipeKamar::class, 'id_tipe_kamar', 'id_tipe_kamar');
    }
}

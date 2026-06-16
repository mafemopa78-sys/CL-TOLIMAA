<?php
// app/Models/UbicacionGuia.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UbicacionGuia extends Model
{
    use HasFactory;

    protected $table = 'ubicaciones_guia';

    protected $fillable = ['guia_id', 'latitud', 'longitud', 'descripcion'];

    protected $casts = [
        'latitud'  => 'float',
        'longitud' => 'float',
    ];

    public function guia()
    {
        return $this->belongsTo(Guia::class, 'guia_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class cliente extends Model
{
    protected $fillable =[
        'nombre',
        'cedula',
        'telefono',
        'correo',
        'direccion',
        'descripcion',
        'id_ciudad',
    ];

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad');
    }
}

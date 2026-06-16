<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Guia extends Model
{
    use HasFactory;

    protected $table = 'guias';
    protected $primaryKey = 'id'; 

    protected $fillable = [
        'id_tipo_entrega',
        'id_cliente_origen',
        'id_cliente_destino',
        'unidades',
        'peso',
        'largo',
        'ancho',
        'alto',
        'precio_envio',
        'valor_declarado',
        'observacion',
        'activo',
    ];

    protected $casts = [
        'activo'          => 'boolean',
        'peso'            => 'decimal:2',
        'precio_envio'    => 'decimal:2',
        'valor_declarado' => 'decimal:2',
    ];

    // Relación clave: Vincula la guía con el cliente que envía
    public function clienteOrigen()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente_origen');
    }

    public function clienteDestino()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente_destino');
    }

    public function tipoEntrega()
    {
        return $this->belongsTo(TipoEntrega::class, 'id_tipo_entrega');
    }

    /* ── Historial de estados (timeline de seguimiento) ─────────────── */
    public function estados()
    {
        return $this->hasMany(EstadoGuia::class, 'id_guia')->orderBy('fecha_estado');
    }

    public function ultimoEstado()
    {
        return $this->hasOne(EstadoGuia::class, 'id_guia')->latestOfMany('fecha_estado');
    }

    /* ── Ubicaciones GPS (mapa de seguimiento) ──────────────────────── */
    public function ubicaciones()
    {
        return $this->hasMany(UbicacionGuia::class, 'guia_id')->orderBy('created_at');
    }

    public function ultimaUbicacion()
    {
        return $this->hasOne(UbicacionGuia::class, 'guia_id')->latestOfMany();
    }
}
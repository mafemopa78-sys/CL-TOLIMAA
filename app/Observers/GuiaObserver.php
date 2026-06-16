<?php

namespace App\Observers;

use App\Models\Guia;
use App\Models\EstadoGuia;
use App\Models\Usuario;
use Illuminate\Support\Facades\Log;

class GuiaObserver
{

    public function created(Guia $guia): void
    {
        // La columna estado_guias.id_usuario es una FK hacia la tabla `usuarios`
        // (NO hacia `users`, que es la de autenticación). Por eso resolvemos
        // siempre un id válido de `usuarios`; si no existe ninguno, dejamos null.
        $usuarioId = Usuario::query()->value('id');

        // El estado inicial es parte del historial de seguimiento. Si por
        // cualquier motivo no se puede crear, NO debe impedir el alta de la guía.
        try {
            EstadoGuia::create([
                'fecha_estado' => now(),
                'estado'       => 'Generada',
                'descripcion'  => 'Guía creada en el sistema correctamente.',
                'id_guia'      => $guia->getKey(),
                'id_usuario'   => $usuarioId,
            ]);
        } catch (\Throwable $e) {
            Log::warning('No se pudo crear el estado inicial de la guía #'
                . $guia->getKey() . ': ' . $e->getMessage());
        }
    }

  
    public function updated(Guia $guia): void
    {
        //
    }

    /**
     * Handle the Guia "deleted" event.
     */
    public function deleted(Guia $guia): void
    {
        //
    }

    /**
     * Handle the Guia "restored" event.
     */
    public function restored(Guia $guia): void
    {
        //
    }

    /**
     * Handle the Guia "force deleted" event.
     */
    public function forceDeleted(Guia $guia): void
    {
        //
    }
}

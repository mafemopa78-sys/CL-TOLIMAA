<?php

namespace App\Http\Controllers;

use App\Models\Guia;
use App\Models\UbicacionGuia;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    /**
     * Página pública de búsqueda de guía ("Rastrea tu envío").
     */
    public function index(Request $request)
    {
        // Si llega un número de guía por la URL, redirigimos directo al detalle.
        $numero = $request->query('guia');

        if ($numero !== null && $numero !== '') {
            if (! ctype_digit((string) $numero) || ! Guia::whereKey($numero)->exists()) {
                return view('tracking.index', [
                    'error'  => 'No encontramos ninguna guía con el número ' . e($numero) . '.',
                    'numero' => $numero,
                ]);
            }

            return redirect()->route('tracking.show', $numero);
        }

        return view('tracking.index', ['error' => null, 'numero' => null]);
    }

    /**
     * Vista de seguimiento de una guía (timeline de estados + mapa opcional).
     */
    public function show($guiaId)
    {
        // Validamos que el identificador sea numérico antes de tocar la BD.
        if (! ctype_digit((string) $guiaId)) {
            abort(404);
        }

        $guia = Guia::with([
            'clienteOrigen.ciudad',
            'clienteDestino.ciudad',
            'tipoEntrega',
            'estados',
            'ubicaciones',
        ])->findOrFail($guiaId);

        return view('tracking.show', compact('guia'));
    }

    /**
     * API: retorna todas las ubicaciones GPS de la guía (para el mapa).
     */
    public function ubicaciones($guiaId)
    {
        if (! ctype_digit((string) $guiaId)) {
            abort(404);
        }

        $ubicaciones = UbicacionGuia::where('guia_id', $guiaId)
            ->orderBy('created_at')
            ->get(['latitud', 'longitud', 'descripcion', 'created_at']);

        return response()->json($ubicaciones);
    }

    /**
     * El conductor/admin registra la posición actual de la guía.
     * Sólo accesible con sesión iniciada (ver routes/web.php).
     */
    public function actualizar(Request $request, $guiaId)
    {
        $guia = Guia::findOrFail($guiaId);

        $datos = $request->validate([
            'latitud'     => ['required', 'numeric', 'between:-90,90'],
            'longitud'    => ['required', 'numeric', 'between:-180,180'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'latitud.required'  => 'La latitud es obligatoria.',
            'latitud.between'   => 'La latitud debe estar entre -90 y 90.',
            'longitud.required' => 'La longitud es obligatoria.',
            'longitud.between'  => 'La longitud debe estar entre -180 y 180.',
        ]);

        UbicacionGuia::create([
            'guia_id'     => $guia->getKey(),
            'latitud'     => $datos['latitud'],
            'longitud'    => $datos['longitud'],
            'descripcion' => $datos['descripcion'] ?? 'En camino',
        ]);

        return response()->json(['ok' => true, 'mensaje' => 'Ubicación guardada']);
    }
}

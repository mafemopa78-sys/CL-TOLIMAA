<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ciudad;
use App\Models\Cliente;
use App\Models\Ruta;
use App\Support\SimpleSheetReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ImportController extends Controller
{
    public function index()
    {
        return view('admin.importar.index');
    }

    /* ── Descarga de plantillas ─────────────────────────────────────── */
    public function plantillaClientes()
    {
        return $this->descargarPlantilla('plantilla-clientes.xlsx');
    }

    public function plantillaRutas()
    {
        return $this->descargarPlantilla('plantilla-rutas.xlsx');
    }

    private function descargarPlantilla(string $archivo)
    {
        $ruta = public_path('plantillas/' . $archivo);
        abort_unless(is_file($ruta), 404, 'Plantilla no encontrada.');
        return response()->download($ruta);
    }

    /* ── Importar Clientes ──────────────────────────────────────────── */
    public function clientes(Request $request)
    {
        $filas = $this->leerArchivo($request);
        if ($filas instanceof \Illuminate\Http\RedirectResponse) {
            return $filas;
        }

        $mapa = $this->mapaColumnas($filas[0] ?? [], ['cedula', 'nombre', 'telefono', 'correo', 'direccion', 'ciudad', 'descripcion']);
        foreach (['cedula', 'nombre', 'telefono', 'correo', 'direccion', 'ciudad'] as $req) {
            if (!array_key_exists($req, $mapa)) {
                return back()->with('error', "Falta la columna obligatoria '{$req}' en el archivo. Descarga la plantilla y úsala como base.");
            }
        }

        $insertados = 0;
        $errores    = [];
        $cedulas    = [];
        $correos    = [];
        $cacheCiudad = [];

        foreach (array_slice($filas, 1) as $i => $fila) {
            $nLinea = $i + 2; // +2: cabecera + base 1
            if ($this->filaVacia($fila)) {
                continue;
            }

            $d = $this->valores($fila, $mapa);

            $v = Validator::make($d, [
                'cedula'    => 'required|string|max:20|unique:clientes,cedula',
                'nombre'    => 'required|string|max:100',
                'telefono'  => 'required|string|max:20',
                'correo'    => 'required|email|max:100|unique:clientes,correo',
                'direccion' => 'required|string|max:200',
                'ciudad'    => 'required|string',
            ]);

            if ($v->fails()) {
                $errores[] = "Fila {$nLinea}: " . implode(' ', $v->errors()->all());
                continue;
            }

            // Duplicados dentro del mismo archivo
            if (isset($cedulas[$d['cedula']])) {
                $errores[] = "Fila {$nLinea}: cédula '{$d['cedula']}' repetida en el archivo.";
                continue;
            }
            if (isset($correos[strtolower($d['correo'])])) {
                $errores[] = "Fila {$nLinea}: correo '{$d['correo']}' repetido en el archivo.";
                continue;
            }

            // Resolver ciudad por nombre
            $idCiudad = $this->resolverCiudad($d['ciudad'], $cacheCiudad);
            if (!$idCiudad) {
                $errores[] = "Fila {$nLinea}: ciudad '{$d['ciudad']}' no encontrada en el sistema.";
                continue;
            }

            Cliente::create([
                'cedula'      => $d['cedula'],
                'nombre'      => $d['nombre'],
                'telefono'    => $d['telefono'],
                'correo'      => $d['correo'],
                'direccion'   => $d['direccion'],
                'descripcion' => $d['descripcion'] ?? '',
                'id_ciudad'   => $idCiudad,
            ]);

            $cedulas[$d['cedula']] = true;
            $correos[strtolower($d['correo'])] = true;
            $insertados++;
        }

        return $this->resumen('clientes', $insertados, $errores);
    }

    /* ── Importar Rutas ─────────────────────────────────────────────── */
    public function rutas(Request $request)
    {
        $filas = $this->leerArchivo($request);
        if ($filas instanceof \Illuminate\Http\RedirectResponse) {
            return $filas;
        }

        $mapa = $this->mapaColumnas($filas[0] ?? [], ['zona', 'guia', 'direccion', 'sector', 'ciudad']);
        foreach (['zona', 'guia', 'direccion', 'sector', 'ciudad'] as $req) {
            if (!array_key_exists($req, $mapa)) {
                return back()->with('error', "Falta la columna obligatoria '{$req}' en el archivo. Descarga la plantilla y úsala como base.");
            }
        }

        $insertados = 0;
        $errores    = [];

        foreach (array_slice($filas, 1) as $i => $fila) {
            $nLinea = $i + 2;
            if ($this->filaVacia($fila)) {
                continue;
            }

            $d = $this->valores($fila, $mapa);

            $v = Validator::make($d, [
                'zona'      => 'required|string|max:255',
                'guia'      => 'required|string|max:255',
                'direccion' => 'required|string|max:255',
                'sector'    => 'required|string|max:255',
                'ciudad'    => 'required|string|max:255',
            ]);

            if ($v->fails()) {
                $errores[] = "Fila {$nLinea}: " . implode(' ', $v->errors()->all());
                continue;
            }

            Ruta::create([
                'zona'        => $d['zona'],
                'guia'        => $d['guia'],
                'direccion'   => $d['direccion'],
                'sector'      => $d['sector'],
                'ciudad'      => $d['ciudad'],
                'descripcion' => '',
            ]);
            $insertados++;
        }

        return $this->resumen('rutas', $insertados, $errores);
    }

    /* ── Helpers ────────────────────────────────────────────────────── */

    /** Valida y lee el archivo subido. Devuelve array de filas o un redirect con error. */
    private function leerArchivo(Request $request)
    {
        $request->validate([
            'archivo' => 'required|file|max:5120',
        ], [
            'archivo.required' => 'Debes seleccionar un archivo.',
            'archivo.max'      => 'El archivo no puede superar 5 MB.',
        ]);

        $file = $request->file('archivo');
        $ext  = strtolower($file->getClientOriginalExtension());

        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', 'Formato no soportado. Sube un archivo .xlsx o .csv.');
        }

        try {
            $filas = SimpleSheetReader::read($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo leer el archivo: ' . $e->getMessage());
        }

        if (count($filas) < 2) {
            return back()->with('error', 'El archivo no tiene filas de datos (solo cabecera o está vacío).');
        }

        return $filas;
    }

    /** Mapea nombre-de-columna → índice, normalizando acentos/mayúsculas. */
    private function mapaColumnas(array $cabecera, array $esperadas): array
    {
        $norm = fn ($s) => strtr(
            mb_strtolower(trim((string) $s)),
            ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']
        );

        $mapa = [];
        foreach ($cabecera as $idx => $nombre) {
            $n = $norm($nombre);
            foreach ($esperadas as $e) {
                if ($n === $e) {
                    $mapa[$e] = $idx;
                }
            }
        }
        return $mapa;
    }

    private function valores(array $fila, array $mapa): array
    {
        $d = [];
        foreach ($mapa as $campo => $idx) {
            $d[$campo] = isset($fila[$idx]) ? trim((string) $fila[$idx]) : '';
        }
        return $d;
    }

    private function filaVacia(array $fila): bool
    {
        foreach ($fila as $c) {
            if (trim((string) $c) !== '') {
                return false;
            }
        }
        return true;
    }

    private function resolverCiudad(string $nombre, array &$cache): ?int
    {
        $clave = mb_strtolower(trim($nombre));
        if (array_key_exists($clave, $cache)) {
            return $cache[$clave];
        }
        $id = Ciudad::where('nombre', $nombre)
            ->orWhere('nombre', 'like', '%' . $nombre . '%')
            ->value('id');
        return $cache[$clave] = $id ? (int) $id : null;
    }

    private function resumen(string $entidad, int $insertados, array $errores)
    {
        $msg = "Se importaron {$insertados} {$entidad} correctamente.";
        if (count($errores)) {
            $msg .= ' ' . count($errores) . ' fila(s) con problemas (ver detalle abajo).';
        }

        return redirect()->route('admin.importar.index')
            ->with($insertados > 0 ? 'success' : 'error', $msg)
            ->with('import_errores', array_slice($errores, 0, 30));
    }
}

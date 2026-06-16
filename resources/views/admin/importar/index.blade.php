@extends('adminlte::page')

@section('title', 'Importar datos')

@section('content_header')
    <h1><i class="fas fa-file-import mr-2"></i>Importar datos</h1>
@stop

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    @if (session('import_errores') && count(session('import_errores')))
        <div class="card card-outline card-warning">
            <div class="card-header"><h3 class="card-title"><i class="fas fa-triangle-exclamation mr-1"></i>Filas no importadas</h3></div>
            <div class="card-body p-2" style="max-height: 260px; overflow:auto;">
                <ul class="mb-0 small">
                    @foreach (session('import_errores') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="callout callout-info">
        <p class="mb-1"><i class="fas fa-circle-info mr-1"></i>
            Sube un archivo <strong>.xlsx</strong> o <strong>.csv</strong>. Lo más seguro es
            <strong>descargar la plantilla</strong>, rellenarla y volver a subirla.</p>
        <p class="mb-0 small text-muted">La primera fila debe ser la de los títulos de columna. Las filas con errores se omiten y se reportan; el resto se importa.</p>
    </div>

    <div class="row">
        {{-- ── CLIENTES ─────────────────────────────────────────── --}}
        <div class="col-md-6">
            <div class="card card-primary card-outline h-100">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-users mr-1"></i>Clientes</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">Columnas esperadas:</p>
                    <p><code>cedula</code> · <code>nombre</code> · <code>telefono</code> · <code>correo</code> ·
                       <code>direccion</code> · <code>ciudad</code> · <code>descripcion</code> (opcional)</p>
                    <p class="small text-muted">La <strong>ciudad</strong> se busca por nombre (ej. «Ibagué» o «IBAGUÉ - Tolima»).</p>

                    <a href="{{ route('admin.importar.plantilla.clientes') }}" class="btn btn-outline-secondary btn-sm mb-3">
                        <i class="fas fa-download mr-1"></i> Descargar plantilla de clientes
                    </a>

                    <form action="{{ route('admin.importar.clientes') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" name="archivo" id="archivoClientes" class="custom-file-input" accept=".xlsx,.csv,.txt" required>
                                <label class="custom-file-label" for="archivoClientes">Elegir archivo…</label>
                            </div>
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-upload mr-1"></i>Importar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- ── RUTAS ────────────────────────────────────────────── --}}
        <div class="col-md-6">
            <div class="card card-success card-outline h-100">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-route mr-1"></i>Rutas</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted small mb-2">Columnas esperadas:</p>
                    <p><code>zona</code> · <code>guia</code> · <code>direccion</code> · <code>sector</code> · <code>ciudad</code></p>
                    <p class="small text-muted">Todas las columnas son obligatorias.</p>

                    <a href="{{ route('admin.importar.plantilla.rutas') }}" class="btn btn-outline-secondary btn-sm mb-3">
                        <i class="fas fa-download mr-1"></i> Descargar plantilla de rutas
                    </a>

                    <form action="{{ route('admin.importar.rutas') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="input-group">
                            <div class="custom-file">
                                <input type="file" name="archivo" id="archivoRutas" class="custom-file-input" accept=".xlsx,.csv,.txt" required>
                                <label class="custom-file-label" for="archivoRutas">Elegir archivo…</label>
                            </div>
                            <div class="input-group-append">
                                <button type="submit" class="btn btn-success"><i class="fas fa-upload mr-1"></i>Importar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
<script>
    // Mostrar el nombre del archivo elegido en el label de Bootstrap
    document.querySelectorAll('.custom-file-input').forEach(function (input) {
        input.addEventListener('change', function () {
            var label = this.nextElementSibling;
            if (label && this.files.length) { label.textContent = this.files[0].name; }
        });
    });
</script>
@endpush

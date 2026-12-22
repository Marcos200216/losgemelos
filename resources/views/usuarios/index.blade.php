@extends('layouts.modulo')
@section('modulo', 'Usuarios')

@include('layouts.estilos-app')

@push('estilos')
<style>
    .lista { display: grid; gap: 6px; align-content: start; overflow-y: auto; padding: 3px; }
    .fila { display: grid; grid-template-columns: 1fr auto; gap: 0 12px; align-items: center; width: 100%; min-width: 0; text-align: left; border: 0; border-radius: 12px; background: #fff; padding: 8px 14px; color: #1B2A38; font: inherit; cursor: pointer; box-shadow: 0 4px 14px rgba(11,79,138,.10); transition: box-shadow .15s; animation: subir .3s ease both; }
    .fila:hover { box-shadow: 0 8px 20px rgba(11,79,138,.18); }
    .fila strong, .fila small { overflow-wrap: anywhere; }
    .fila.inactivo { opacity: .6; }
    @keyframes subir { from { opacity: 0; transform: translateY(10px); } }
    .etq { display: inline-block; justify-self: end; border-radius: 999px; padding: 1px 10px; font-size: .75rem; font-weight: 800; background: #D6EEFC; color: #0B4F8A; }
    .prod .acciones { margin-top: 0; margin-bottom: 6px; }
    .marca { display: flex; align-items: center; gap: 10px; min-height: 44px; font-weight: 700; }
    .marca input { width: 22px; height: 22px; }
    #grupo-permisos { border: 2px solid #D6EEFC; border-radius: 12px; margin: 8px 0 0; }
    .tabs[data-activa="inactivos"] .tab-indicador { transform: translateX(100%); }
    #zona-borrar { margin-top: 22px; }
    #zona-borrar .pb { width: 100%; }
    @media (max-width: 699px) {
        .lista { padding-bottom: 72px; }
    }
</style>
@endpush

@section('contenido')
@php
    $reabrir = null;
    if ($errors->any()) {
        $reabrir = [
            'id' => old('usuario_id'),
            'name' => old('name'),
            'email' => old('email'),
            'role' => old('role'),
            'activo' => (bool) old('is_active'),
            'descuento' => (bool) old('can_discount'),
            'permisos' => old('permissions', []),
        ];
    }
@endphp

<div class="prod" id="usuarios" data-reabrir="{{ json_encode($reabrir) }}">
    @if (session('ok'))
        <div class="toast ok">✓ {{ session('ok') }}</div>
    @endif

    @if (session('error'))
        <div class="toast err">{{ session('error') }}</div>
    @endif

    <div class="acciones">
        <button type="button" class="pb pb-nar pb-fab" id="nuevo">+ Nuevo usuario</button>
    </div>

    <div class="tabs" data-activa="activos">
        <span class="tab-indicador"></span>
        <button type="button" class="tab" data-filtro="activos" aria-selected="true">Activos <span class="n">{{ $usuarios->where('is_active', true)->count() }}</span></button>
        <button type="button" class="tab" data-filtro="inactivos" aria-selected="false">Inactivos <span class="n">{{ $usuarios->where('is_active', false)->count() }}</span></button>
    </div>
    <p class="nota" id="vacio" hidden>No hay usuarios en esta lista.</p>

    <div class="lista">
        @foreach ($usuarios as $u)
            @php
                $datos = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->role,
                    'activo' => (bool) $u->is_active,
                    'descuento' => (bool) $u->can_discount,
                    'permisos' => $u->permissions ?? array_keys($modulos),
                    'propio' => (int) $u->id === (int) auth()->id(),
                    'historial' => in_array((int) $u->id, $conHistorial, true),
                ];
            @endphp
            <button type="button" class="fila {{ $u->is_active ? '' : 'inactivo' }}" data-estado="{{ $u->is_active ? 'activos' : 'inactivos' }}" data-usuario="{{ json_encode($datos) }}">
                <strong>{{ $u->name }}</strong>
                <span class="etq">{{ $u->role === 'admin' ? 'Administradora' : 'Cajera' }}</span>
                <small>{{ $u->email }}</small>
                <span class="etq">{{ $u->is_active ? 'Activo' : 'Inactivo' }}</span>
            </button>
        @endforeach
    </div>
</div>

<div class="hoja-wrap" id="hoja-usuario" hidden>
    <form class="hoja" method="POST" action="{{ route('users.store') }}" data-url="{{ route('users.store') }}">
        @csrf
        <input type="hidden" name="_method" id="metodo-form" value="PUT">
        <input type="hidden" name="usuario_id" id="usuario-id">

        <div class="hoja-cab"><h2 id="titulo-hoja">Nuevo usuario</h2><button type="button" class="cerrar" data-cerrar aria-label="Cerrar">✕</button></div>

        <div class="hoja-cuerpo">
            @if ($errors->any())
                <div class="errores" id="errores">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
            @endif

            <div class="campo-grupo"><label>Nombre</label><input class="campo" name="name" id="nombre" maxlength="100" required></div>
            <div class="campo-grupo"><label>Usuario</label><input class="campo" type="text" autocapitalize="none" name="email" id="correo" maxlength="150" required></div>
            <div class="campo-grupo"><label>Contraseña</label><input class="campo" type="password" name="password" id="clave" autocomplete="new-password"></div>
            <div class="campo-grupo"><label>Rol</label><select class="campo" name="role" id="rol">
                <option value="cajero">Cajero</option>
                <option value="admin">Administrador</option>
            </select></div>
            <label class="marca"><input type="checkbox" name="is_active" id="activo" value="1"> Activo</label>

            <fieldset id="grupo-permisos">
                <legend>Permisos de la cajera</legend>
                <label class="marca"><input type="checkbox" name="can_discount" id="descuento" value="1"> Puede dar descuentos</label>
                @foreach ($modulos as $clave => $nombre)
                    <label class="marca"><input type="checkbox" name="permissions[]" value="{{ $clave }}"> {{ $nombre }}</label>
                @endforeach
            </fieldset>

            <div id="zona-borrar" hidden>
                <button type="submit" form="form-eliminar" class="pb pb-cor" id="eliminar">Eliminar usuario</button>
                <p class="nota" id="nota-historial" hidden>Tiene registros, no se puede eliminar. Para quitarle el acceso, desmarque Activo y guarde.</p>
            </div>
        </div>

        <div class="hoja-pie"><button type="submit" class="pb pb-nar">Guardar usuario</button></div>
    </form>
</div>
<form id="form-eliminar" method="POST" hidden>
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
(() => {
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const hoja = $('#hoja-usuario'), form = $('form', hoja), rol = $('#rol'), permisos = $('#grupo-permisos');

    $$('.toast').forEach((t) => setTimeout(() => t.remove(), 5000));

    const verPermisos = () => {
        const esAdmin = rol.value === 'admin';
        permisos.hidden = esAdmin;
        permisos.disabled = esAdmin;
    };

    const abrir = (u, conErrores = false) => {
        const editar = Boolean(u.id);
        form.action = editar ? form.dataset.url + '/' + u.id : form.dataset.url;
        $('#metodo-form').disabled = !editar;
        $('#usuario-id').value = u.id || '';
        $('#titulo-hoja').textContent = editar ? 'Editar usuario' : 'Nuevo usuario';
        $('#nombre').value = u.name || '';
        $('#correo').value = u.email || '';
        $('#clave').value = '';
        $('#clave').required = !editar;
        $('#clave').placeholder = editar ? 'Vacía = no cambia' : 'Escriba la contraseña';
        rol.value = u.role || 'cajero';
        $('#activo').checked = u.activo;
        $('#descuento').checked = u.descuento;
        $$('[name="permissions[]"]').forEach((c) => c.checked = (u.permisos || []).includes(c.value));
        if ($('#errores')) $('#errores').hidden = !conErrores;
        verPermisos();
        pintarBorrado(u);
        hoja.hidden = false;
        document.documentElement.classList.add('sin-scroll');
        setTimeout(() => hoja.classList.add('abierta'), 20);
    };

    const cerrar = () => {
        hoja.classList.remove('abierta');
        document.documentElement.classList.remove('sin-scroll');
        setTimeout(() => hoja.hidden = true, 320);
    };

    $$('[data-cerrar]').forEach((b) => b.onclick = cerrar);
    $('#nuevo').onclick = () => abrir({ activo: true, permisos: ['sell'] });
    $$('[data-usuario]').forEach((b) => b.onclick = () => abrir(JSON.parse(b.dataset.usuario)));
    rol.onchange = verPermisos;

    form.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. No cierre la ventana e intente de nuevo.'); return; }
        $('button[type="submit"]', form).disabled = true;
    };

    const borrar = $('#eliminar'), formBorrar = $('#form-eliminar');
    let espera;

    const desarmar = () => {
        clearTimeout(espera);
        borrar.classList.remove('armado');
        borrar.textContent = 'Eliminar usuario';
    };

    function pintarBorrado(u) {
        const original = $$('[data-usuario]').map((b) => JSON.parse(b.dataset.usuario)).find((x) => String(x.id) === String(u.id));
        desarmar();
        borrar.disabled = false;
        $('#zona-borrar').hidden = !original || original.propio;
        if (!original) return;
        borrar.hidden = original.historial;
        $('#nota-historial').hidden = !original.historial;
        formBorrar.action = form.dataset.url + '/' + original.id;
    }

    borrar.onclick = (e) => {
        if (!borrar.classList.contains('armado')) {
            e.preventDefault();
            borrar.classList.add('armado');
            borrar.textContent = 'Toque otra vez para eliminar';
            espera = setTimeout(desarmar, 4000);
        }
    };

    formBorrar.onsubmit = (e) => {
        if (!navigator.onLine) { e.preventDefault(); alert('Sin internet. Intente de nuevo.'); return; }
        borrar.disabled = true;
    };

    const filtrar = (estado) => {
        $('.tabs').dataset.activa = estado;
        $$('[data-filtro]').forEach((t) => t.setAttribute('aria-selected', t.dataset.filtro === estado));
        $$('.fila').forEach((f) => f.hidden = f.dataset.estado !== estado);
        $('#vacio').hidden = $$('.fila').some((f) => !f.hidden);
    };
    $$('[data-filtro]').forEach((t) => t.onclick = () => filtrar(t.dataset.filtro));
    filtrar('activos');

    const reabrir = JSON.parse($('#usuarios').dataset.reabrir);
    if (reabrir) abrir(reabrir, true);
})();
</script>
@endpush
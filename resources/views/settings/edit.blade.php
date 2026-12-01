@extends('layouts.app')

@section('title', 'Configuración del Emisor · Facturación Electrónica SV')
@section('header', 'Configuración del Emisor y Seguridad')
@section('subheader', 'Tus datos fiscales de El Salvador que aparecerán en cada comprobante DTE')

@section('content')
    <div class="space-y-6">
        <form method="POST" action="{{ route('settings.update') }}" class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-5">
            @csrf
            @method('PUT')
            <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-2">Datos del Emisor (Ministerio de Hacienda SV)</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre o Razón Social *</label>
                    <input type="text" name="nombre" value="{{ old('nombre', $issuer->nombre) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nombre Comercial</label>
                    <input type="text" name="nombre_comercial" value="{{ old('nombre_comercial', $issuer->nombre_comercial) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">NIT (o DUI homologado) *</label>
                    <input type="text" name="nit" value="{{ old('nit', $issuer->nit) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-blue-600 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">NRC</label>
                    <input type="text" name="nrc" value="{{ old('nrc', $issuer->nrc) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-blue-600 outline-none">
                </div>

                <div class="md:col-span-2 relative">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Actividad Económica (CAT-019 · {{ count($actividades) }} actividades) *</label>
                    <input type="text" id="emisor-actividad-search" autocomplete="off"
                           placeholder="Buscar por código o nombre (ej. 62010, programación, ferretería, servicios)..."
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm mb-2 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                    <div id="emisor-actividad-results" class="hidden absolute z-30 left-0 right-0 top-[68px] max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-lg shadow-lg divide-y divide-slate-100 text-xs"></div>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                        <input type="text" id="emisor_cod_actividad" name="cod_actividad" value="{{ old('cod_actividad', $issuer->cod_actividad) }}" required
                               placeholder="Código" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                        <input type="text" id="emisor_desc_actividad" name="desc_actividad" value="{{ old('desc_actividad', $issuer->desc_actividad) }}" required
                               placeholder="Descripción de actividad económica" class="md:col-span-3 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Departamento *</label>
                    <select id="emisor_departamento" name="departamento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($departamentos as $cod => $nombre)
                            <option value="{{ $cod }}" @selected(old('departamento', $issuer->departamento) == $cod)>{{ $cod }} - {{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Municipio *</label>
                    <select id="emisor_municipio" name="municipio" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Dirección (Complemento) *</label>
                    <input type="text" name="complemento_direccion" value="{{ old('complemento_direccion', $issuer->complemento_direccion) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Teléfono</label>
                    <input type="text" name="telefono" value="{{ old('telefono', $issuer->telefono) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Correo Electrónico</label>
                    <input type="email" name="correo" value="{{ old('correo', $issuer->correo) }}"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tipo Establecimiento *</label>
                    <select name="tipo_establecimiento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($tiposEstablecimiento as $cod => $label)
                            <option value="{{ $cod }}" @selected(old('tipo_establecimiento', $issuer->tipo_establecimiento) == $cod)>{{ $cod }} - {{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Cód. Estab. *</label>
                        <input type="text" name="cod_estable_mh" value="{{ old('cod_estable_mh', $issuer->cod_estable_mh) }}" required maxlength="4"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">P. Venta *</label>
                        <input type="text" name="cod_punto_venta_mh" value="{{ old('cod_punto_venta_mh', $issuer->cod_punto_venta_mh) }}" required maxlength="4"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Ambiente *</label>
                        <select name="ambiente" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm">
                            @foreach ($ambientes as $cod => $label)
                                <option value="{{ $cod }}" @selected(old('ambiente', $issuer->ambiente) == $cod)>{{ $cod }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-200 flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    Guardar Datos del Emisor
                </button>
            </div>
        </form>

        {{-- Cambio de contraseña --}}
        <form method="POST" action="{{ route('settings.password') }}" class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-2">Cambiar Contraseña de Acceso</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña Actual *</label>
                    <input type="password" name="current_password" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nueva Contraseña *</label>
                    <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Confirmar Nueva Contraseña *</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold cursor-pointer">
                    Actualizar Contraseña
                </button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    const municipios = @json($municipios);
    const deptoSel = document.getElementById('emisor_departamento');
    const munSel = document.getElementById('emisor_municipio');
    const initialMun = @json(old('municipio', $issuer->municipio));

    function loadMuns(d, sel = null) {
        const list = municipios[d] || {};
        munSel.innerHTML = '';
        Object.entries(list).forEach(([cod, nom]) => {
            const opt = document.createElement('option');
            opt.value = cod;
            opt.textContent = `${cod} - ${nom}`;
            if (sel && sel === cod) opt.selected = true;
            munSel.appendChild(opt);
        });
    }

    loadMuns(deptoSel.value, initialMun);
    deptoSel.addEventListener('change', () => loadMuns(deptoSel.value));

    const emisorActividades = @json($actividades);
    const emSearch = document.getElementById('emisor-actividad-search');
    const emResults = document.getElementById('emisor-actividad-results');

    function normEm(s) {
        return String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function renderEmResults(query) {
        const q = normEm(query.trim());
        const entries = Object.entries(emisorActividades).filter(([cod, desc]) =>
            q === '' || cod.includes(q) || normEm(desc).includes(q)
        ).slice(0, 40);

        if (entries.length === 0) {
            emResults.innerHTML = '<div class="px-3 py-2 text-slate-400">Sin resultados</div>';
        } else {
            emResults.innerHTML = entries.map(([cod, desc]) =>
                `<button type="button" data-cod="${cod}" data-desc="${desc.replace(/"/g, '&quot;')}" class="w-full text-left px-3 py-2 hover:bg-blue-50 cursor-pointer flex gap-2">
                    <span class="font-mono font-bold text-blue-700">${cod}</span>
                    <span class="text-slate-700">${desc}</span>
                </button>`
            ).join('');
            emResults.querySelectorAll('button').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('emisor_cod_actividad').value = btn.dataset.cod;
                    document.getElementById('emisor_desc_actividad').value = btn.dataset.desc;
                    emSearch.value = `${btn.dataset.cod} - ${btn.dataset.desc}`;
                    emResults.classList.add('hidden');
                });
            });
        }
        emResults.classList.remove('hidden');
    }

    emSearch?.addEventListener('focus', () => renderEmResults(emSearch.value));
    emSearch?.addEventListener('input', () => renderEmResults(emSearch.value));
    document.addEventListener('click', (e) => {
        if (emResults && !emResults.contains(e.target) && e.target !== emSearch) {
            emResults.classList.add('hidden');
        }
    });
</script>
@endpush

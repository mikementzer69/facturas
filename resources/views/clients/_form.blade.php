@php
    $isEdit = isset($client);
    $selectedDepto = old('departamento', $client->departamento ?? '06');
    $selectedMun = old('municipio', $client->municipio ?? '14');
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="md:col-span-2">
        <label class="block text-sm font-medium text-slate-700 mb-1">Nombre o Razón Social *</label>
        <input type="text" name="nombre" value="{{ old('nombre', $client->nombre ?? '') }}" required
               placeholder="Ej. Juan Carlos Pérez o Empresa S.A. de C.V."
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nombre Comercial (opcional)</label>
        <input type="text" name="nombre_comercial" value="{{ old('nombre_comercial', $client->nombre_comercial ?? '') }}"
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
    </div>

    <div class="grid grid-cols-3 gap-3">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tipo Doc. *</label>
            <select name="tipo_documento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                @foreach ($tiposDocumento as $cod => $label)
                    <option value="{{ $cod }}" @selected(old('tipo_documento', $client->tipo_documento ?? '13') == $cod)>
                        {{ $cod }} - {{ $label }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">Número de Documento (DUI / NIT) *</label>
            <input type="text" name="num_documento" value="{{ old('num_documento', $client->num_documento ?? '') }}" required
                   placeholder="00000000-0 o 0614-000000-000-0"
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-blue-600 outline-none">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">NRC (Requerido para CCF 03)</label>
        <input type="text" name="nrc" value="{{ old('nrc', $client->nrc ?? '') }}"
               placeholder="Ej. 123456-7"
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-blue-600 outline-none">
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Actividad Económica (CAT-019)</label>
        <select id="actividad-preset" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 mb-2 focus:border-blue-600 outline-none">
            <option value="">— Seleccionar sugerencia rápida (opcional) —</option>
            @foreach ($actividades as $cod => $desc)
                <option value="{{ $cod }}|{{ $desc }}">{{ $cod }} - {{ $desc }}</option>
            @endforeach
        </select>
        <div class="grid grid-cols-3 gap-2">
            <input type="text" id="cod_actividad" name="cod_actividad" value="{{ old('cod_actividad', $client->cod_actividad ?? '') }}"
                   placeholder="Código"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-blue-600 outline-none">
            <input type="text" id="desc_actividad" name="desc_actividad" value="{{ old('desc_actividad', $client->desc_actividad ?? '') }}"
                   placeholder="Descripción de actividad"
                   class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Departamento *</label>
        <select id="departamento" name="departamento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
            @foreach ($departamentos as $cod => $nombre)
                <option value="{{ $cod }}" @selected($selectedDepto == $cod)>{{ $cod }} - {{ $nombre }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Municipio *</label>
        <select id="municipio" name="municipio" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none"></select>
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-medium text-slate-700 mb-1">Complemento de Dirección</label>
        <input type="text" name="complemento_direccion" value="{{ old('complemento_direccion', $client->complemento_direccion ?? '') }}"
               placeholder="Colonia, calle, número de casa/local..."
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Teléfono</label>
        <input type="text" name="telefono" value="{{ old('telefono', $client->telefono ?? '') }}"
               placeholder="7000-0000"
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">
    </div>

    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Correo Electrónico</label>
        <input type="email" name="correo" value="{{ old('correo', $client->correo ?? '') }}"
               placeholder="cliente@correo.com"
               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">
    </div>

    <div class="md:col-span-2">
        <label class="block text-sm font-medium text-slate-700 mb-1">Notas Internas</label>
        <textarea name="notas" rows="2" class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">{{ old('notas', $client->notas ?? '') }}</textarea>
    </div>
</div>

@push('scripts')
<script>
    const municipiosPorDepto = @json($municipios);
    const deptoSelect = document.getElementById('departamento');
    const munSelect = document.getElementById('municipio');
    const initialMun = @json($selectedMun);

    function renderMunicipios(depto, selected = null) {
        const list = municipiosPorDepto[depto] || {};
        munSelect.innerHTML = '';
        Object.entries(list).forEach(([cod, nombre]) => {
            const opt = document.createElement('option');
            opt.value = cod;
            opt.textContent = `${cod} - ${nombre}`;
            if (selected && selected === cod) opt.selected = true;
            munSelect.appendChild(opt);
        });
    }

    renderMunicipios(deptoSelect.value, initialMun);
    deptoSelect.addEventListener('change', () => renderMunicipios(deptoSelect.value));

    document.getElementById('actividad-preset')?.addEventListener('change', function () {
        if (!this.value) return;
        const [cod, desc] = this.value.split('|');
        document.getElementById('cod_actividad').value = cod;
        document.getElementById('desc_actividad').value = desc;
    });
</script>
@endpush

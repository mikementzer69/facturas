@php
    $isEdit = isset($client);
    $dirResuelta = \App\Services\CatalogoTerritorialV2::resolverDireccion(
        old('departamento', $client->departamento ?? '06'),
        old('municipio', $client->municipio ?? '23'),
        old('distrito', $client->distrito ?? null),
        old('complemento_direccion', $client->complemento_direccion ?? null)
    );
    $selectedDepto = $dirResuelta['departamento'];
    $selectedMun = $dirResuelta['municipio'];
    $selectedDist = $dirResuelta['distrito'];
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

    <div class="relative">
        <label class="block text-sm font-medium text-slate-700 mb-1">Actividad Económica (CAT-019 · {{ count($actividades) }} actividades)</label>
        <input type="text" id="actividad-search" autocomplete="off"
               placeholder="Buscar por código o nombre (ej. acero, 24100, ferretería, software)..."
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-700 mb-2 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
        <div id="actividad-results" class="hidden absolute z-30 left-0 right-0 top-[68px] max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-lg shadow-lg divide-y divide-slate-100 text-xs"></div>
        <div class="grid grid-cols-3 gap-2">
            <input type="text" id="cod_actividad" name="cod_actividad" value="{{ old('cod_actividad', $client->cod_actividad ?? '') }}"
                   placeholder="Código"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-blue-600 outline-none">
            <input type="text" id="desc_actividad" name="desc_actividad" value="{{ old('desc_actividad', $client->desc_actividad ?? '') }}"
                   placeholder="Descripción de actividad"
                   class="col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
        </div>
    </div>

    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Departamento (CAT-012) *</label>
            <select id="departamento" name="departamento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                @foreach ($departamentos as $cod => $nombre)
                    <option value="{{ $cod }}" @selected($selectedDepto == $cod)>{{ $cod }} - {{ $nombre }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Municipio (CAT-013) *</label>
            <select id="municipio" name="municipio" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none"></select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Distrito (CAT-008) *</label>
            <select id="distrito" name="distrito" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none"></select>
        </div>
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
    const territorioV2 = @json($territorioV2);
    const deptoSelect = document.getElementById('departamento');
    const munSelect = document.getElementById('municipio');
    const distSelect = document.getElementById('distrito');
    const initialMun = @json($selectedMun);
    const initialDist = @json($selectedDist);

    function renderDistritos(deptoCod, munCod, selectedDist = null) {
        const deptoObj = territorioV2.find(d => d.codigo === deptoCod);
        const munObj = deptoObj?.municipios.find(m => m.codigo === munCod);
        const dists = munObj?.distritos || [];
        distSelect.innerHTML = '';
        dists.forEach(dist => {
            const opt = document.createElement('option');
            opt.value = dist.codigo;
            opt.textContent = `${dist.codigo} - ${dist.nombre}`;
            if (selectedDist && selectedDist === dist.codigo) opt.selected = true;
            distSelect.appendChild(opt);
        });
    }

    function renderMunicipios(deptoCod, selectedMun = null, selectedDist = null) {
        const deptoObj = territorioV2.find(d => d.codigo === deptoCod);
        const munis = deptoObj?.municipios || [];
        munSelect.innerHTML = '';
        munis.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.codigo;
            opt.textContent = `${m.codigo} - ${m.nombre}`;
            if (selectedMun && selectedMun === m.codigo) opt.selected = true;
            munSelect.appendChild(opt);
        });
        renderDistritos(deptoCod, munSelect.value, selectedDist);
    }

    renderMunicipios(deptoSelect.value, initialMun, initialDist);
    deptoSelect.addEventListener('change', () => renderMunicipios(deptoSelect.value));
    munSelect.addEventListener('change', () => renderDistritos(deptoSelect.value, munSelect.value));

    const actividadesCat019 = @json($actividades);
    const actSearch = document.getElementById('actividad-search');
    const actResults = document.getElementById('actividad-results');

    function normText(s) {
        return String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function renderActResults(query) {
        const q = normText(query.trim());
        const entries = Object.entries(actividadesCat019).filter(([cod, desc]) =>
            q === '' || cod.includes(q) || normText(desc).includes(q)
        ).slice(0, 40);

        if (entries.length === 0) {
            actResults.innerHTML = '<div class="px-3 py-2 text-slate-400">Sin resultados</div>';
        } else {
            actResults.innerHTML = entries.map(([cod, desc]) =>
                `<button type="button" data-cod="${cod}" data-desc="${desc.replace(/"/g, '&quot;')}" class="w-full text-left px-3 py-2 hover:bg-blue-50 cursor-pointer flex gap-2">
                    <span class="font-mono font-bold text-blue-700">${cod}</span>
                    <span class="text-slate-700">${desc}</span>
                </button>`
            ).join('');
            actResults.querySelectorAll('button').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('cod_actividad').value = btn.dataset.cod;
                    document.getElementById('desc_actividad').value = btn.dataset.desc;
                    actSearch.value = `${btn.dataset.cod} - ${btn.dataset.desc}`;
                    actResults.classList.add('hidden');
                });
            });
        }
        actResults.classList.remove('hidden');
    }

    actSearch?.addEventListener('focus', () => renderActResults(actSearch.value));
    actSearch?.addEventListener('input', () => renderActResults(actSearch.value));
    document.addEventListener('click', (e) => {
        if (actResults && !actResults.contains(e.target) && e.target !== actSearch) {
            actResults.classList.add('hidden');
        }
    });
</script>
@endpush

@extends('layouts.app')

@section('title', 'Configuración del Emisor · Facturación Electrónica SV')
@section('header', 'Configuración del Emisor y Seguridad')
@section('subheader', 'Datos fiscales, credenciales API de Hacienda, certificado digital (.crt) y correo saliente SMTP')

@section('header_actions')
    <form method="POST" action="{{ route('settings.test-mh') }}">
        @csrf
        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
            Probar Conexión con Hacienda
        </button>
    </form>
@endsection

@section('content')
    <div class="space-y-6">
        @if (session('mh_test_result'))
            @php $res = session('mh_test_result'); @endphp
            <div class="rounded-xl border {{ $res['ok'] ? 'bg-emerald-50 border-emerald-300' : 'bg-amber-50 border-amber-300' }} p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="font-bold text-sm {{ $res['ok'] ? 'text-emerald-900' : 'text-amber-900' }}">
                        {{ $res['ok'] ? '✓ Diagnóstico Hacienda: TODO LISTO PARA TRANSMITIR EN VIVO' : '⚠ Diagnóstico Hacienda: Revisa los detalles abajo' }}
                    </h3>
                    <span class="text-xs text-slate-500">Probado: {{ $res['probado_en'] }}</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <div class="bg-white rounded-lg border {{ $res['certificado']['ok'] ? 'border-emerald-200' : 'border-rose-200' }} p-3.5 space-y-1">
                        <div class="font-bold {{ $res['certificado']['ok'] ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $res['certificado']['ok'] ? '✓' : '✕' }} 1. Certificado Digital (.crt) y Firma RS512
                        </div>
                        <div class="text-slate-700">{{ $res['certificado']['mensaje'] }}</div>
                        @if (! empty($res['certificado']['archivo']))
                            <div class="text-slate-500 font-mono">Archivo: {{ $res['certificado']['archivo'] }} @if(!empty($res['certificado']['nit_crt'])) · NIT CRT: {{ $res['certificado']['nit_crt'] }} @endif</div>
                        @endif
                    </div>

                    <div class="bg-white rounded-lg border {{ $res['autenticacion']['ok'] ? 'border-emerald-200' : 'border-rose-200' }} p-3.5 space-y-1">
                        <div class="font-bold {{ $res['autenticacion']['ok'] ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $res['autenticacion']['ok'] ? '✓' : '✕' }} 2. Autenticación API Ministerio de Hacienda
                        </div>
                        <div class="text-slate-700">{{ $res['autenticacion']['mensaje'] }}</div>
                        <div class="text-slate-500 font-mono truncate">{{ $res['autenticacion']['url'] ?? '' }}</div>
                        @if (! empty($res['autenticacion']['token_valido_hasta']))
                            <div class="text-emerald-700 font-medium">Token válido hasta: {{ $res['autenticacion']['token_valido_hasta'] }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data"
              class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-8">
            @csrf
            @method('PUT')

            {{-- 1. Datos Generales y Fiscales --}}
            <div class="space-y-4">
                <h2 class="font-semibold text-blue-700 border-b border-slate-200 pb-2">
                    1. Datos Generales y Fiscales del Emisor
                </h2>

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
                               placeholder="06140302870017"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-blue-600 outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">NRC</label>
                        <input type="text" name="nrc" value="{{ old('nrc', $issuer->nrc) }}"
                               placeholder="Ej. 123456-7"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono focus:border-blue-600 outline-none">
                    </div>

                    <div class="md:col-span-2 relative">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Actividad Económica (CAT-019 · {{ count($actividades) }} actividades) *</label>
                        <input type="text" id="emisor-actividad-search" autocomplete="off"
                               placeholder="Buscar por código o nombre (ej. 62010, programación, acero, ferretería, servicios)..."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm mb-2 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none">
                        <div id="emisor-actividad-results" class="hidden absolute z-30 left-0 right-0 top-[68px] max-h-60 overflow-y-auto bg-white border border-slate-300 rounded-lg shadow-lg divide-y divide-slate-100 text-xs"></div>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                            <input type="text" id="emisor_cod_actividad" name="cod_actividad" value="{{ old('cod_actividad', $issuer->cod_actividad) }}" required
                                   placeholder="Código" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono">
                            <input type="text" id="emisor_desc_actividad" name="desc_actividad" value="{{ old('desc_actividad', $issuer->desc_actividad) }}" required
                                   placeholder="Descripción de actividad económica" class="md:col-span-3 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            {{-- 2. Ubicación, Contacto y Códigos de Establecimiento --}}
            @php
                $emisorDir = \App\Services\CatalogoTerritorialV2::resolverDireccion(
                    old('departamento', $issuer->departamento),
                    old('municipio', $issuer->municipio),
                    old('distrito', $issuer->distrito),
                    old('complemento_direccion', $issuer->complemento_direccion)
                );
            @endphp
            <div class="space-y-4">
                <h2 class="font-semibold text-blue-700 border-b border-slate-200 pb-2">
                    2. Ubicación, Contacto y Códigos de Establecimiento
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Departamento (CAT-012) *</label>
                        <select id="emisor_departamento" name="departamento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($departamentos as $cod => $nombre)
                                <option value="{{ $cod }}" @selected($emisorDir['departamento'] == $cod)>{{ $cod }} — {{ strtoupper($nombre) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Municipio (CAT-013) *</label>
                        <select id="emisor_municipio" name="municipio" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Distrito (CAT-008) *</label>
                        <select id="emisor_distrito" name="distrito" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Teléfono *</label>
                        <input type="text" name="telefono" value="{{ old('telefono', $issuer->telefono) }}" required
                               placeholder="2222-0000"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Correo Electrónico Emisor *</label>
                        <input type="email" name="correo" value="{{ old('correo', $issuer->correo) }}" required
                               placeholder="dte@midominio.com"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Dirección Complemento *</label>
                        <input type="text" name="complemento_direccion" value="{{ old('complemento_direccion', $issuer->complemento_direccion) }}" required
                               placeholder="Calle, colonia, número de local, distrito..."
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tipo Establecimiento *</label>
                        <select name="tipo_establecimiento" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($tiposEstablecimiento as $cod => $label)
                                <option value="{{ $cod }}" @selected(old('tipo_establecimiento', $issuer->tipo_establecimiento) == $cod)>{{ $cod }} - {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Cód. Establecimiento Local *</label>
                        <input type="text" name="cod_estable" value="{{ old('cod_estable', $issuer->cod_estable ?? 'M001') }}" required maxlength="4"
                               placeholder="M001"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Cód. Punto Venta Local *</label>
                        <input type="text" name="cod_punto_venta" value="{{ old('cod_punto_venta', $issuer->cod_punto_venta ?? 'P001') }}" required maxlength="4"
                               placeholder="P001"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Cód. Establecimiento MH (Opcional)</label>
                        <input type="text" name="cod_estable_mh" value="{{ old('cod_estable_mh', $issuer->cod_estable_mh) }}" maxlength="4"
                               placeholder="DEJAR VACÍO SI ES NULL"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Cód. Punto Venta MH (Opcional)</label>
                        <input type="text" name="cod_punto_venta_mh" value="{{ old('cod_punto_venta_mh', $issuer->cod_punto_venta_mh) }}" maxlength="4"
                               placeholder="DEJAR VACÍO SI ES NULL"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono uppercase">
                    </div>
                </div>
            </div>

            {{-- 3. Ambiente, Credenciales API de Hacienda y Certificado Digital (.crt) --}}
            <div class="space-y-4">
                <h2 class="font-semibold text-blue-700 border-b border-slate-200 pb-2">
                    3. Ambiente, Credenciales API de Hacienda y Certificado Digital (.crt)
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Ambiente Ministerio de Hacienda *</label>
                        <select name="ambiente" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            @foreach ($ambientes as $cod => $label)
                                <option value="{{ $cod }}" @selected(old('ambiente', $issuer->ambiente) == $cod)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Usuario API MH (NIT sin guiones)</label>
                        <input type="text" name="mh_user" value="{{ old('mh_user', $issuer->mh_user) }}"
                               placeholder="06140302870017"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Contraseña API Hacienda (mh_password)
                            @if ($issuer->mh_password)
                                <span class="text-xs font-semibold text-emerald-600 ml-1">(Configurada ✓)</span>
                            @endif
                        </label>
                        <input type="password" name="mh_password" autocomplete="new-password"
                               placeholder="Dejar vacío para mantener la actual"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Archivo Certificado Digital (.crt XML de Hacienda)
                            @if ($issuer->certificado_filename)
                                <span class="text-xs font-semibold text-emerald-600 ml-1">(Cargado: {{ $issuer->certificado_filename }} ✓)</span>
                            @endif
                        </label>
                        <input type="file" name="certificado_file" accept=".crt,.xml,.cer,.pem"
                               class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        <p class="mt-1 text-xs text-slate-500">
                            Se guarda de forma privada en <code class="font-mono">storage/app/private/certificates/{NIT}.crt</code> (fuera de Git y fuera de <code class="font-mono">public/</code>).
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Contraseña Privada del Certificado (passwordPri)
                            @if ($issuer->certificado_password)
                                <span class="text-xs font-semibold text-emerald-600 ml-1">(Configurada ✓)</span>
                            @endif
                        </label>
                        <input type="password" name="certificado_password" autocomplete="new-password"
                               placeholder="Dejar vacío para mantener la actual"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>
            </div>

            {{-- 4. Correo Saliente Corporativo (SMTP propio por Emisor - Opcional) --}}
            <div class="space-y-4">
                <h2 class="font-semibold text-blue-700 border-b border-slate-200 pb-2">
                    4. Correo Saliente Corporativo (SMTP propio por Emisor — Opcional)
                </h2>

                <div class="rounded-lg bg-blue-50 border border-blue-200 px-4 py-2.5 text-xs text-blue-800">
                    Si configura estos datos, los DTE (PDF + JSON) de esta empresa se enviarán desde su propio correo corporativo. Si se dejan vacíos, el sistema usará el SMTP global del <code class="font-mono">.env</code> como respaldo.
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Servidor SMTP (Host)</label>
                        <input type="text" name="smtp_host" value="{{ old('smtp_host', $issuer->smtp_host) }}"
                               placeholder="smtp.hostinger.com"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Puerto SMTP</label>
                        <input type="number" name="smtp_port" value="{{ old('smtp_port', $issuer->smtp_port) }}"
                               placeholder="465 o 587"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Cifrado</label>
                        <select name="smtp_encryption" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">— Seleccionar —</option>
                            @foreach ($smtpEncryptions as $cod => $label)
                                <option value="{{ $cod }}" @selected(old('smtp_encryption', $issuer->smtp_encryption) === $cod)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Usuario SMTP (Correo de autenticación)</label>
                        <input type="text" name="smtp_username" value="{{ old('smtp_username', $issuer->smtp_username) }}"
                               placeholder="dte@midominio.com"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">
                            Contraseña SMTP / Clave de Aplicación
                            @if ($issuer->smtp_password)
                                <span class="text-xs font-semibold text-emerald-600 ml-1">(Configurada ✓)</span>
                            @endif
                        </label>
                        <input type="password" name="smtp_password" autocomplete="new-password"
                               placeholder="Dejar vacío para mantener la actual"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Correo Remitente (From Address)</label>
                        <input type="email" name="smtp_from_address" value="{{ old('smtp_from_address', $issuer->smtp_from_address) }}"
                               placeholder="dte@midominio.com"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nombre Visible del Remitente (From Name)</label>
                        <input type="text" name="smtp_from_name" value="{{ old('smtp_from_name', $issuer->smtp_from_name) }}"
                               placeholder="Mi Empresa, Facturación Electrónica"
                               class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    Guardar Configuración del Emisor
                </button>
            </div>
        </form>

        {{-- Cambio de contraseña --}}
        <form method="POST" action="{{ route('settings.password') }}" class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
            @csrf
            @method('PUT')
            <h2 class="font-semibold text-slate-900 border-b border-slate-100 pb-2">Cambiar Contraseña de Acceso al Sistema</h2>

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
    const territorioEmisor = @json($territorioV2);
    const deptoSel = document.getElementById('emisor_departamento');
    const munSel = document.getElementById('emisor_municipio');
    const distSel = document.getElementById('emisor_distrito');
    const initialMun = @json($emisorDir['municipio']);
    const initialDist = @json($emisorDir['distrito']);

    function loadEmDists(dCod, mCod, selDist = null) {
        const dObj = territorioEmisor.find(d => d.codigo === dCod);
        const mObj = dObj?.municipios.find(m => m.codigo === mCod);
        const dists = mObj?.distritos || [];
        distSel.innerHTML = '';
        dists.forEach(dist => {
            const opt = document.createElement('option');
            opt.value = dist.codigo;
            opt.textContent = `${dist.codigo} — ${dist.nombre.toUpperCase()}`;
            if (selDist && selDist === dist.codigo) opt.selected = true;
            distSel.appendChild(opt);
        });
    }

    function loadMuns(dCod, selMun = null, selDist = null) {
        const dObj = territorioEmisor.find(d => d.codigo === dCod);
        const munis = dObj?.municipios || [];
        munSel.innerHTML = '';
        munis.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.codigo;
            opt.textContent = `${m.codigo} — ${m.nombre.toUpperCase()}`;
            if (selMun && selMun === m.codigo) opt.selected = true;
            munSel.appendChild(opt);
        });
        loadEmDists(dCod, munSel.value, selDist);
    }

    loadMuns(deptoSel.value, initialMun, initialDist);
    deptoSel.addEventListener('change', () => loadMuns(deptoSel.value));
    munSel.addEventListener('change', () => loadEmDists(deptoSel.value, munSel.value));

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

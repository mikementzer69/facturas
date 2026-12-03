@php
    $isEdit = isset($invoice);
    $tipoDteActual = old('tipo_dte', $invoice->tipo_dte ?? ($tipoDteInicial ?? '01'));
    $clientIdActual = old('client_id', $invoice->client_id ?? ($clientIdInicial ?? ''));
    $numeroControlActual = old('numero_control', $invoice->numero_control ?? ($numeroControlSugerido ?? ''));
    $codigoGeneracionActual = old('codigo_generacion', $invoice->codigo_generacion ?? ($codigoGeneracionSugerido ?? ''));
    $fecEmiActual = old('fec_emi', isset($invoice) ? $invoice->fec_emi->format('Y-m-d') : now()->format('Y-m-d'));
    $horEmiActual = old('hor_emi', isset($invoice) ? substr((string)$invoice->hor_emi, 0, 8) : now()->format('H:i:s'));
    $ambienteActual = old('ambiente', $invoice->ambiente ?? $issuer->ambiente);

    $initialItems = old('items');
    if (!$initialItems && isset($invoice)) {
        $initialItems = $invoice->items->map(fn($it) => [
            'tipo_item' => $it->tipo_item,
            'codigo' => $it->codigo,
            'uni_medida' => $it->uni_medida,
            'descripcion' => $it->descripcion,
            'cantidad' => (float) $it->cantidad,
            'precio_uni' => (float) $it->precio_uni,
            'monto_descu' => (float) $it->monto_descu,
            'tipo_venta' => $it->tipo_venta,
        ])->toArray();
    }
    if (empty($initialItems)) {
        $initialItems = [[
            'tipo_item' => 2,
            'codigo' => '',
            'uni_medida' => '99',
            'descripcion' => '',
            'cantidad' => 1,
            'precio_uni' => 0,
            'monto_descu' => 0,
            'tipo_venta' => 'gravada',
        ]];
    }
@endphp

<div class="space-y-6">
    {{-- Identificación DTE y Cliente --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <h2 class="font-semibold text-slate-900">1. Identificación del Comprobante (DTE)</h2>
            <span id="fiscal-hint" class="text-xs font-medium px-3 py-1 rounded-full bg-blue-50 text-blue-700"></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tipo de Comprobante (DTE) *</label>
                <select id="tipo_dte" name="tipo_dte" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium focus:border-blue-600 outline-none">
                    @foreach ($tiposDte as $cod => $info)
                        <option value="{{ $cod }}" @selected($tipoDteActual === $cod)>{{ $cod }} - {{ $info['nombre_largo'] }}</option>
                    @endforeach
                </select>
            </div>

            <div class="md:col-span-2">
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-sm font-medium text-slate-700">Cliente (Receptor) *</label>
                    <a href="{{ route('clients.create') }}" target="_blank" class="text-xs text-blue-600 hover:underline font-medium">+ Nuevo cliente</a>
                </div>
                <select id="client_id" name="client_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                    <option value="">— Selecciona un cliente —</option>
                    @foreach ($clients as $c)
                        <option value="{{ $c->id }}" data-nrc="{{ $c->nrc }}" @selected((string)$clientIdActual === (string)$c->id)>
                            {{ $c->nombre }} ({{ $c->tipo_documento_nombre }}: {{ $c->num_documento }}{{ $c->nrc ? ' · NRC: ' . $c->nrc : '' }})
                        </option>
                    @endforeach
                </select>
                <p id="ccf-warning" class="hidden mt-1 text-xs text-amber-700 bg-amber-50 px-2.5 py-1 rounded">
                    Atención: Para CCF (03) el cliente seleccionado debe tener NRC registrado.
                </p>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Número de Control (31 car.) *</label>
                <input type="text" id="numero_control" name="numero_control" value="{{ $numeroControlActual }}" required maxlength="31"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Código de Generación (UUID v4) *</label>
                <input type="text" name="codigo_generacion" value="{{ $codigoGeneracionActual }}" required maxlength="36"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Sello de Recepción (opcional)</label>
                <input type="text" name="sello_recibido" value="{{ old('sello_recibido', $invoice->sello_recibido ?? '') }}"
                       placeholder="Digitar si ya cuenta con sello MH"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Fecha de Emisión *</label>
                <input type="date" name="fec_emi" value="{{ $fecEmiActual }}" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Hora de Emisión *</label>
                <input type="text" name="hor_emi" value="{{ $horEmiActual }}" required placeholder="HH:MM:SS"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono focus:border-blue-600 outline-none">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Ambiente DTE *</label>
                <select name="ambiente" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                    @foreach ($ambientes as $cod => $label)
                        <option value="{{ $cod }}" @selected($ambienteActual === $cod)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Condición de Operación *</label>
                <select name="condicion_operacion" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                    @foreach ($condicionesOperacion as $cod => $label)
                        <option value="{{ $cod }}" @selected((int)old('condicion_operacion', $invoice->condicion_operacion ?? 1) === (int)$cod)>{{ $cod }} - {{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Forma de Pago *</label>
                <select name="forma_pago" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                    @foreach ($formasPago as $cod => $label)
                        <option value="{{ $cod }}" @selected(old('forma_pago', $invoice->forma_pago ?? '01') === $cod)>{{ $cod }} - {{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Estado *</label>
                @php
                    $estadoForm = old('estado', $invoice->estado ?? 'Pendiente');
                    if ($estadoForm === 'Emitido') $estadoForm = 'Pendiente';
                @endphp
                <select name="estado" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-blue-600 outline-none">
                    <option value="Pendiente" @selected($estadoForm === 'Pendiente')>Pendiente de transmitir</option>
                    <option value="Transmitido" @selected($estadoForm === 'Transmitido')>Transmitido</option>
                    <option value="Pagado" @selected($estadoForm === 'Pagado')>Pagado</option>
                    <option value="Anulado" @selected($estadoForm === 'Anulado')>Anulado</option>
                </select>
            </div>
        </div>

        {{-- Documento relacionado (Nota de Crédito 05) --}}
        <div id="doc-relacionado-box" class="hidden pt-4 border-t border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tipo Doc. Relacionado</label>
                <select name="doc_relacionado_tipo" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">— Ninguno —</option>
                    <option value="03" @selected(old('doc_relacionado_tipo', $invoice->doc_relacionado_tipo ?? '') === '03')>03 - CCF</option>
                    <option value="01" @selected(old('doc_relacionado_tipo', $invoice->doc_relacionado_tipo ?? '') === '01')>01 - Factura</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">UUID / N° Doc. Relacionado</label>
                <input type="text" name="doc_relacionado_numero" value="{{ old('doc_relacionado_numero', $invoice->doc_relacionado_numero ?? '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Fecha Doc. Relacionado</label>
                <input type="date" name="doc_relacionado_fecha" value="{{ old('doc_relacionado_fecha', isset($invoice) && $invoice->doc_relacionado_fecha ? $invoice->doc_relacionado_fecha->format('Y-m-d') : '') }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    {{-- Detalle de ítems --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6 shadow-xs space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="font-semibold text-slate-900">2. Detalle del Comprobante (Cuerpo del Documento)</h2>
            <button type="button" id="add-item-btn" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                + Agregar Línea
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left" id="items-table">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-1.5 py-2.5 w-20">Tipo</th>
                        <th class="px-1.5 py-2.5 w-24">Unidad</th>
                        <th class="px-1.5 py-2.5 min-w-[320px]">Descripción *</th>
                        <th class="px-1.5 py-2.5 w-20 text-right">Cant. *</th>
                        <th class="px-1.5 py-2.5 w-24 text-right">P. Unit. *</th>
                        <th class="px-1.5 py-2.5 w-20 text-right">Desc.</th>
                        <th class="px-1.5 py-2.5 w-24">Venta</th>
                        <th class="px-1.5 py-2.5 w-24 text-right">Subtotal</th>
                        <th class="px-1 py-2.5 w-8"></th>
                    </tr>
                </thead>
                <tbody id="items-tbody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>

        {{-- Resumen y Retenciones --}}
        <div class="pt-4 border-t border-slate-200 grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <div class="space-y-4">
                <div class="flex flex-wrap gap-5 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" id="aplicar_retencion_iva" name="aplicar_retencion_iva" value="1"
                               @checked(old('aplicar_retencion_iva', isset($invoice) && $invoice->iva_rete1 > 0))
                               class="rounded border-slate-300 text-blue-600">
                        Aplicar Retención IVA (1%)
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="checkbox" id="aplicar_retencion_renta" name="aplicar_retencion_renta" value="1"
                               @checked(old('aplicar_retencion_renta', isset($invoice) && $invoice->rete_renta > 0))
                               class="rounded border-slate-300 text-blue-600">
                        Aplicar Retención Renta (10%)
                    </label>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Notas / Observaciones (aparecen en la factura y PDF)</label>
                    <textarea name="observaciones" rows="3" placeholder="Escribe aquí notas para el cliente, número de orden de compra, referencia de pago o detalles del proyecto..."
                              class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:border-blue-600 outline-none">{{ old('observaciones', $invoice->observaciones ?? '') }}</textarea>
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl border border-slate-200 p-4 space-y-2 text-sm">
                <div class="flex justify-between text-slate-600">
                    <span>Ventas No Sujetas:</span>
                    <span id="sum-no-suj" class="font-mono">$0.00</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ventas Exentas:</span>
                    <span id="sum-exenta" class="font-mono">$0.00</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Ventas Gravadas:</span>
                    <span id="sum-gravada" class="font-mono">$0.00</span>
                </div>
                <div class="flex justify-between text-slate-600 border-t border-slate-200 pt-2">
                    <span>Sub-Total Ventas:</span>
                    <span id="sum-subtotal" class="font-mono font-medium">$0.00</span>
                </div>
                <div class="flex justify-between text-blue-700">
                    <span id="label-iva">IVA (13%):</span>
                    <span id="sum-iva" class="font-mono font-medium">$0.00</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>(-) IVA Retenido (1%):</span>
                    <span id="sum-rete-iva" class="font-mono">$0.00</span>
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>(-) Retención Renta (10%):</span>
                    <span id="sum-rete-renta" class="font-mono">$0.00</span>
                </div>
                <div class="flex justify-between text-base font-bold text-slate-900 border-t border-slate-300 pt-2.5">
                    <span>TOTAL A PAGAR (USD):</span>
                    <span id="sum-total" class="font-mono text-blue-700">$0.00</span>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const isEditMode = @json($isEdit);
    const nextControlUrl = @json(route('invoices.next-control'));
    const tiposItem = @json($tiposItem);
    const unidadesMedida = @json($unidadesMedida);
    const initialItems = @json(array_values($initialItems));

    const tbody = document.getElementById('items-tbody');
    const tipoDteEl = document.getElementById('tipo_dte');
    const clientEl = document.getElementById('client_id');
    const numControlEl = document.getElementById('numero_control');
    const fiscalHintEl = document.getElementById('fiscal-hint');
    const ccfWarningEl = document.getElementById('ccf-warning');
    const docRelBox = document.getElementById('doc-relacionado-box');
    const retIvaEl = document.getElementById('aplicar_retencion_iva');
    const retRentaEl = document.getElementById('aplicar_retencion_renta');

    let rowIndex = 0;

    function buildOptions(obj, selectedVal) {
        return Object.entries(obj).map(([k, v]) =>
            `<option value="${k}" ${String(k) === String(selectedVal) ? 'selected' : ''}>${v}</option>`
        ).join('');
    }

    function addRow(item = {}) {
        const idx = rowIndex++;
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td class="px-1.5 py-2">
                <select name="items[${idx}][tipo_item]" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                    ${buildOptions(tiposItem, item.tipo_item ?? 2)}
                </select>
            </td>
            <td class="px-1.5 py-2">
                <select name="items[${idx}][uni_medida]" class="w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                    ${buildOptions(unidadesMedida, item.uni_medida ?? ((item.tipo_item ?? 2) == 2 ? '99' : '59'))}
                </select>
            </td>
            <td class="px-1.5 py-2 align-top">
                <textarea name="items[${idx}][descripcion]" rows="2" required
                          placeholder="Descripción detallada del servicio o producto..."
                          class="w-full min-w-[300px] rounded border border-slate-300 px-2.5 py-1.5 text-sm leading-snug resize-y focus:border-blue-600 outline-none">${(item.descripcion ?? '').replace(/</g, '&lt;').replace(/>/g, '&gt;')}</textarea>
            </td>
            <td class="px-1.5 py-2">
                <input type="number" step="0.01" min="0.01" name="items[${idx}][cantidad]" value="${item.cantidad ?? 1}" required
                       class="calc-field w-full rounded border border-slate-300 px-2 py-1.5 text-xs text-right font-mono">
            </td>
            <td class="px-1.5 py-2">
                <input type="number" step="0.0001" min="0" name="items[${idx}][precio_uni]" value="${item.precio_uni ?? 0}" required
                       class="calc-field w-full rounded border border-slate-300 px-2 py-1.5 text-xs text-right font-mono">
            </td>
            <td class="px-1.5 py-2">
                <input type="number" step="0.01" min="0" name="items[${idx}][monto_descu]" value="${item.monto_descu ?? 0}"
                       class="calc-field w-full rounded border border-slate-300 px-2 py-1.5 text-xs text-right font-mono">
            </td>
            <td class="px-1.5 py-2">
                <select name="items[${idx}][tipo_venta]" class="calc-field w-full rounded border border-slate-300 px-2 py-1.5 text-xs">
                    <option value="gravada" ${(item.tipo_venta ?? 'gravada') === 'gravada' ? 'selected' : ''}>Gravada</option>
                    <option value="exenta" ${item.tipo_venta === 'exenta' ? 'selected' : ''}>Exenta</option>
                    <option value="no_sujeta" ${item.tipo_venta === 'no_sujeta' ? 'selected' : ''}>No Sujeta</option>
                </select>
            </td>
            <td class="px-1.5 py-2 text-right font-mono text-xs font-semibold text-slate-800 row-subtotal">$0.00</td>
            <td class="px-1.5 py-2 text-center">
                <button type="button" class="remove-row text-rose-500 hover:text-rose-700 font-bold text-base cursor-pointer" title="Quitar">×</button>
            </td>
        `;
        tbody.appendChild(tr);

        tr.querySelectorAll('.calc-field').forEach(el => el.addEventListener('input', recalculate));
        tr.querySelector('[name*="[tipo_item]"]')?.addEventListener('change', function () {
            const uniSel = tr.querySelector('[name*="[uni_medida]"]');
            if (!uniSel) return;
            if (this.value === '2') uniSel.value = '99';
            else if (this.value === '1' && uniSel.value === '99') uniSel.value = '59';
        });
        tr.querySelector('.remove-row').addEventListener('click', () => {
            if (tbody.querySelectorAll('.item-row').length > 1) {
                tr.remove();
                recalculate();
            }
        });
        recalculate();
    }

    function updateDteHints() {
        const tipo = tipoDteEl.value;
        const hints = {
            '01': 'Factura 01: El precio unitario incluye IVA 13% (desglose informativo)',
            '03': 'CCF 03: El precio unitario es neto y se suma IVA 13% al subtotal',
            '05': 'Nota de Crédito 05: Precio neto + IVA 13% (puedes vincular documento relacionado)',
            '14': 'Sujeto Excluido 14: Sin IVA (opción de Retención de Renta 10%)'
        };
        fiscalHintEl.textContent = hints[tipo] || '';
        document.getElementById('label-iva').textContent = tipo === '01' ? 'IVA 13% (Incluido):' : 'IVA (13%):';
        docRelBox.classList.toggle('hidden', tipo !== '05');

        const selectedOpt = clientEl.options[clientEl.selectedIndex];
        const hasNrc = selectedOpt && selectedOpt.dataset.nrc && selectedOpt.dataset.nrc.trim() !== '';
        ccfWarningEl.classList.toggle('hidden', !(tipo === '03' && clientEl.value && !hasNrc));
    }

    function fmt(n) {
        return '$' + (Math.round(n * 100) / 100).toFixed(2);
    }

    function recalculate() {
        const tipo = tipoDteEl.value;
        let totalNoSuj = 0, totalExenta = 0, totalGravada = 0, totalIvaItems = 0;

        tbody.querySelectorAll('.item-row').forEach(tr => {
            const cant = Math.max(0, parseFloat(tr.querySelector('[name*="[cantidad]"]').value) || 0);
            const precio = Math.max(0, parseFloat(tr.querySelector('[name*="[precio_uni]"]').value) || 0);
            const descu = Math.max(0, parseFloat(tr.querySelector('[name*="[monto_descu]"]').value) || 0);
            const tipoVenta = tipo === '14' ? 'gravada' : tr.querySelector('[name*="[tipo_venta]"]').value;

            const bruto = Math.round(cant * precio * 100) / 100;
            const neto = Math.max(0, Math.round((bruto - Math.min(descu, bruto)) * 100) / 100);
            tr.querySelector('.row-subtotal').textContent = fmt(neto);

            if (tipoVenta === 'no_sujeta') totalNoSuj += neto;
            else if (tipoVenta === 'exenta') totalExenta += neto;
            else {
                totalGravada += neto;
                if (tipo === '01') {
                    totalIvaItems += Math.round((neto - (neto / 1.13)) * 100) / 100;
                }
            }
        });

        const subTotal = totalNoSuj + totalExenta + totalGravada;
        let totalIva = 0;
        let montoOperacion = subTotal;

        if (tipo === '01') {
            totalIva = totalIvaItems;
            montoOperacion = subTotal;
        } else if (tipo === '03' || tipo === '05') {
            totalIva = Math.round(totalGravada * 0.13 * 100) / 100;
            montoOperacion = subTotal + totalIva;
        }

        let reteIva = 0;
        if (retIvaEl.checked && (tipo === '01' || tipo === '03')) {
            const base = tipo === '01' ? (totalGravada / 1.13) : totalGravada;
            reteIva = Math.round(base * 0.01 * 100) / 100;
        }

        let reteRenta = 0;
        if (retRentaEl.checked) {
            const base = tipo === '01' ? (totalGravada / 1.13) : subTotal;
            reteRenta = Math.round(base * 0.10 * 100) / 100;
        }

        const totalPagar = Math.max(0, montoOperacion - reteIva - reteRenta);

        document.getElementById('sum-no-suj').textContent = fmt(totalNoSuj);
        document.getElementById('sum-exenta').textContent = fmt(totalExenta);
        document.getElementById('sum-gravada').textContent = fmt(totalGravada);
        document.getElementById('sum-subtotal').textContent = fmt(subTotal);
        document.getElementById('sum-iva').textContent = fmt(totalIva);
        document.getElementById('sum-rete-iva').textContent = fmt(reteIva);
        document.getElementById('sum-rete-renta').textContent = fmt(reteRenta);
        document.getElementById('sum-total').textContent = fmt(totalPagar);
    }

    document.getElementById('add-item-btn').addEventListener('click', () => addRow());
    tipoDteEl.addEventListener('change', async () => {
        updateDteHints();
        recalculate();
        if (!isEditMode) {
            try {
                const res = await fetch(`${nextControlUrl}?tipo_dte=${tipoDteEl.value}`);
                const data = await res.json();
                if (data.numero_control) numControlEl.value = data.numero_control;
            } catch (e) {}
        }
    });
    clientEl.addEventListener('change', updateDteHints);
    retIvaEl.addEventListener('change', recalculate);
    retRentaEl.addEventListener('change', recalculate);

    initialItems.forEach(item => addRow(item));
    updateDteHints();
</script>
@endpush

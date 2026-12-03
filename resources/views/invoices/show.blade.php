@extends('layouts.app')

@section('title', $invoice->numero_control . ' · Comprobante DTE')
@section('header', $invoice->tipo_dte_nombre_largo)
@section('subheader', 'Número de Control: ' . $invoice->numero_control)

@section('header_actions')
    @php
        $telWa = preg_replace('/[^0-9]/', '', (string) ($invoice->client->telefono ?? ''));
        if (strlen($telWa) === 8) {
            $telWa = '503' . $telWa;
        }
        $textoWa = "Hola {$invoice->client->nombre}, le comparto su {$invoice->tipo_dte_nombre} electrónica:\n"
            . "N° Control: {$invoice->numero_control}\n"
            . "Código Generación: {$invoice->codigo_generacion}\n"
            . ($invoice->sello_recibido ? "Sello MH: {$invoice->sello_recibido}\n" : '')
            . "Total: $" . number_format($invoice->total_pagar, 2) . " USD\n"
            . "Consulta MH: {$urlConsulta}";
        $waUrl = ($telWa ? "https://wa.me/{$telWa}?text=" : 'https://wa.me/?text=') . rawurlencode($textoWa);
    @endphp
    <a href="{{ route('invoices.pdf', $invoice) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold shadow-sm">
        Descargar PDF
    </a>
    <a href="{{ route('invoices.json', $invoice) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm">
        Descargar JSON
    </a>
    <button type="button" id="toggle-email-box" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
        Enviar Correo
    </button>
    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm">
        WhatsApp
    </a>
    <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 text-sm font-medium cursor-pointer">
        Imprimir
    </button>
    <a href="{{ route('invoices.edit', $invoice) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium">
        Editar
    </a>
@endsection

@section('content')
    {{-- Barra de estado MH e interno (no imprimir) --}}
    <div class="no-print mb-5 bg-white rounded-xl border border-slate-200 p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <span class="text-slate-500">Hacienda (MH):</span>
                @php
                    $mhEstado = $invoice->estado_mh ?: 'PENDIENTE';
                    $mhBadge = match($mhEstado) {
                        'PROCESADO' => 'bg-emerald-100 text-emerald-800 border border-emerald-300',
                        'RECHAZADO' => 'bg-rose-100 text-rose-800 border border-rose-300',
                        'CONTINGENCIA' => 'bg-orange-100 text-orange-800 border border-orange-300',
                        default => 'bg-slate-100 text-slate-700 border border-slate-300',
                    };
                @endphp
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $mhBadge }}">{{ $mhEstado }}</span>
                @if ($invoice->fh_procesamiento)
                    <span class="text-xs text-slate-500">({{ $invoice->fh_procesamiento }})</span>
                @endif

                <span class="text-slate-300">|</span>
                <span class="text-slate-500">Estado:</span>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $invoice->estado_badge_class }}">{{ $invoice->estado_label }}</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($mhEstado !== 'PROCESADO')
                    <form method="POST" action="{{ route('invoices.transmit', $invoice) }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                            {{ $mhEstado === 'RECHAZADO' ? 'Reintentar Transmisión a Hacienda' : 'Transmitir a Hacienda' }}
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('invoices.consult-mh', $invoice) }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-blue-300 bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold cursor-pointer">
                        Consultar en Hacienda
                    </button>
                </form>

                @foreach (['Pagado', 'Anulado'] as $est)
                    @if ($invoice->estado !== $est)
                        <form method="POST" action="{{ route('invoices.status', $invoice) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="{{ $est }}">
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                                Marcar {{ $est }}
                            </button>
                        </form>
                    @endif
                @endforeach

                <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" onsubmit="return confirm('¿Eliminar permanentemente este comprobante?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                        Eliminar
                    </button>
                </form>
            </div>
        </div>

        @if ($mhEstado === 'RECHAZADO' || (! empty($invoice->observaciones_mh) && is_array($invoice->observaciones_mh)))
            <div class="rounded-lg {{ $mhEstado === 'RECHAZADO' ? 'bg-rose-50 border border-rose-200 text-rose-800' : 'bg-amber-50 border border-amber-200 text-amber-800' }} p-3 text-xs space-y-1">
                <div class="font-bold">
                    Respuesta Ministerio de Hacienda: {{ $invoice->respuesta_mh['descripcionMsg'] ?? $mhEstado }}
                    @if (! empty($invoice->respuesta_mh['codigoMsg']))
                        (Código {{ $invoice->respuesta_mh['codigoMsg'] }})
                    @endif
                </div>
                @if (! empty($invoice->observaciones_mh))
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($invoice->observaciones_mh as $obs)
                            <li>{{ is_string($obs) ? $obs : json_encode($obs, JSON_UNESCAPED_UNICODE) }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        {{-- Panel rápido para enviar PDF + JSON por correo --}}
        <form id="email-send-box" method="POST" action="{{ route('invoices.send-email', $invoice) }}"
              class="hidden pt-3 border-t border-slate-200 flex flex-wrap items-center gap-3">
            @csrf
            <label for="destinatario_email" class="text-xs font-semibold text-slate-700">Enviar PDF + JSON a:</label>
            <input id="destinatario_email" type="email" name="email" value="{{ old('email', $invoice->client->correo) }}" required
                   placeholder="correo@cliente.com"
                   class="flex-1 min-w-[240px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-blue-600 outline-none">
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold cursor-pointer">
                Enviar Ahora (PDF + JSON)
            </button>
        </form>
    </div>

    {{-- Representación Gráfica DTE --}}
    <div class="bg-white rounded-xl border border-slate-200 shadow-xs p-8 max-w-4xl mx-auto">
        {{-- Encabezado oficial --}}
        <div class="flex flex-col md:flex-row justify-between gap-6 border-b-2 border-slate-800 pb-6">
            <div>
                @if (! empty($logoDataUri))
                    <div class="mb-3">
                        <img src="{{ $logoDataUri }}" alt="Logo Emisor" class="h-12 w-auto object-contain">
                    </div>
                @endif
                <div class="text-xs font-bold uppercase tracking-wider text-blue-700">DOCUMENTO TRIBUTARIO ELECTRONICO (DTE)</div>
                <h2 class="text-xl font-bold text-slate-900 mt-1">{{ str_replace(['Á','É','Í','Ó','Ú'], ['A','E','I','O','U'], mb_strtoupper($invoice->tipo_dte_nombre_largo, 'UTF-8')) }}</h2>
                <div class="mt-3 text-xs text-slate-600 space-y-1">
                    <div><span class="font-semibold text-slate-800">Código de Generación:</span> <span class="font-mono">{{ $invoice->codigo_generacion }}</span></div>
                    <div><span class="font-semibold text-slate-800">Número de Control:</span> <span class="font-mono">{{ $invoice->numero_control }}</span></div>
                    <div><span class="font-semibold text-slate-800">Sello de Recepción:</span> <span class="font-mono">{{ $invoice->sello_recibido ?: 'Pendiente / Registro Personal' }}</span></div>
                    <div><span class="font-semibold text-slate-800">Fecha y Hora de Emisión:</span> {{ $invoice->fec_emi->format('d/m/Y') }} {{ substr((string)$invoice->hor_emi, 0, 8) }}</div>
                    <div><span class="font-semibold text-slate-800">Modelo / Operación:</span> {{ $invoice->tipo_modelo == 1 ? 'Previo' : 'Diferido' }} · {{ $invoice->tipo_operacion == 1 ? 'Transmisión Normal' : 'Contingencia' }} · Moneda: {{ $invoice->tipo_moneda }}</div>
                </div>
            </div>

            <div class="flex flex-col items-center justify-center border border-slate-200 rounded-lg p-3 bg-slate-50 self-start">
                <img src="{{ $qrDataUri }}" alt="QR Consulta Pública MH" class="w-28 h-28">
                <span class="text-[10px] text-slate-500 mt-1">Consulta Pública MH</span>
            </div>
        </div>

        {{-- Emisor y Receptor --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 py-6 border-b border-slate-200 text-xs">
            <div class="bg-slate-50 rounded-lg p-4 border border-slate-200 space-y-1">
                <div class="font-bold text-slate-900 uppercase text-[11px] tracking-wide border-b border-slate-200 pb-1 mb-2">Emisor</div>
                <div class="font-bold text-sm text-slate-900">{{ $issuer->nombre }}</div>
                @if ($issuer->nombre_comercial)
                    <div class="text-slate-600">{{ $issuer->nombre_comercial }}</div>
                @endif
                <div><span class="font-semibold">NIT:</span> <span class="font-mono">{{ $issuer->nit }}</span> · <span class="font-semibold">NRC:</span> <span class="font-mono">{{ $issuer->nrc ?: 'N/A' }}</span></div>
                <div><span class="font-semibold">Actividad:</span> {{ $issuer->cod_actividad }} - {{ $issuer->desc_actividad }}</div>
                <div><span class="font-semibold">Dirección:</span> {{ $issuer->complemento_direccion }}, {{ \App\Services\ElSalvadorCatalogs::nombreDistrito($issuer->departamento, $issuer->municipio, $issuer->distrito) }}, {{ \App\Services\ElSalvadorCatalogs::nombreMunicipio($issuer->departamento, $issuer->municipio) }}, {{ \App\Services\ElSalvadorCatalogs::nombreDepartamento($issuer->departamento) }}</div>
                @if ($issuer->telefono || $issuer->correo)
                    <div><span class="font-semibold">Contacto:</span> {{ $issuer->telefono }} {{ $issuer->correo ? '· ' . $issuer->correo : '' }}</div>
                @endif
            </div>

            <div class="bg-slate-50 rounded-lg p-4 border border-slate-200 space-y-1">
                <div class="font-bold text-slate-900 uppercase text-[11px] tracking-wide border-b border-slate-200 pb-1 mb-2">
                    {{ $invoice->tipo_dte === '14' ? 'Sujeto Excluido' : 'Receptor (Cliente)' }}
                </div>
                <div class="font-bold text-sm text-slate-900">{{ $invoice->client->nombre }}</div>
                @if ($invoice->client->nombre_comercial)
                    <div class="text-slate-600">{{ $invoice->client->nombre_comercial }}</div>
                @endif
                <div>
                    <span class="font-semibold">{{ $invoice->client->tipo_documento_nombre }}:</span> <span class="font-mono">{{ $invoice->client->num_documento }}</span>
                    @if ($invoice->client->nrc)
                        · <span class="font-semibold">NRC:</span> <span class="font-mono">{{ $invoice->client->nrc }}</span>
                    @endif
                </div>
                @if ($invoice->client->desc_actividad)
                    <div><span class="font-semibold">Actividad:</span> {{ $invoice->client->cod_actividad }} - {{ $invoice->client->desc_actividad }}</div>
                @endif
                <div><span class="font-semibold">Dirección:</span> {{ $invoice->client->direccion_completa }}</div>
                @if ($invoice->client->telefono || $invoice->client->correo)
                    <div><span class="font-semibold">Contacto:</span> {{ $invoice->client->telefono }} {{ $invoice->client->correo ? '· ' . $invoice->client->correo : '' }}</div>
                @endif
            </div>
        </div>

        {{-- Tabla de ítems --}}
        <div class="py-6">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="bg-slate-800 text-white">
                        <th class="px-3 py-2 text-center w-10">N°</th>
                        <th class="px-3 py-2 text-right w-16">Cant.</th>
                        <th class="px-3 py-2 w-20">Unidad</th>
                        <th class="px-3 py-2">Descripción</th>
                        <th class="px-3 py-2 text-right w-24">Precio Unit.</th>
                        <th class="px-3 py-2 text-right w-20">Desc.</th>
                        <th class="px-3 py-2 text-right w-24">No Suj.</th>
                        <th class="px-3 py-2 text-right w-24">Exenta</th>
                        <th class="px-3 py-2 text-right w-24">Gravada</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 border-b border-slate-300">
                    @foreach ($invoice->items as $item)
                        <tr>
                            <td class="px-3 py-2 text-center">{{ $item->num_item }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ rtrim(rtrim(number_format($item->cantidad, 4), '0'), '.') }}</td>
                            <td class="px-3 py-2">{{ $item->unidad_nombre }}</td>
                            <td class="px-3 py-2 font-medium text-slate-900">{{ $item->descripcion }}</td>
                            <td class="px-3 py-2 text-right font-mono">${{ number_format($item->precio_uni, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono">${{ number_format($item->monto_descu, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono">${{ number_format($item->venta_no_suj, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono">${{ number_format($item->venta_exenta, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono font-semibold">${{ number_format($item->venta_gravada, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Resumen y Total en Letras --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2 text-xs">
            <div class="space-y-3">
                <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Valor en Letras</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $invoice->total_letras }}</div>
                </div>
                <div class="space-y-1 text-slate-600">
                    <div><span class="font-semibold text-slate-800">Condición de Operación:</span> {{ $invoice->condicion_nombre }}</div>
                    <div><span class="font-semibold text-slate-800">Forma de Pago:</span> {{ $invoice->forma_pago_nombre }}</div>
                    @if ($invoice->doc_relacionado_numero)
                        <div><span class="font-semibold text-slate-800">Doc. Relacionado:</span> {{ $invoice->doc_relacionado_tipo }} - {{ $invoice->doc_relacionado_numero }}</div>
                    @endif
                </div>
                @if ($invoice->observaciones)
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3">
                        <div class="text-[10px] font-bold uppercase text-slate-500">Notas / Observaciones</div>
                        <div class="text-slate-800 mt-1 whitespace-pre-line">{{ $invoice->observaciones }}</div>
                    </div>
                @endif
            </div>

            <div class="border border-slate-200 rounded-lg p-4 space-y-1.5">
                <div class="flex justify-between"><span>Sumas Ventas No Sujetas:</span><span class="font-mono">${{ number_format($invoice->total_no_suj, 2) }}</span></div>
                <div class="flex justify-between"><span>Sumas Ventas Exentas:</span><span class="font-mono">${{ number_format($invoice->total_exenta, 2) }}</span></div>
                <div class="flex justify-between"><span>Sumas Ventas Gravadas:</span><span class="font-mono">${{ number_format($invoice->total_gravada, 2) }}</span></div>
                <div class="flex justify-between border-t border-slate-200 pt-1.5 font-medium"><span>Sub-Total:</span><span class="font-mono">${{ number_format($invoice->sub_total, 2) }}</span></div>
                <div class="flex justify-between text-blue-700">
                    <span>{{ $invoice->tipo_dte === '01' ? 'IVA 13% (Incluido):' : 'IVA 13%:' }}</span>
                    <span class="font-mono">${{ number_format($invoice->total_iva, 2) }}</span>
                </div>
                @if ($invoice->iva_rete1 > 0)
                    <div class="flex justify-between text-rose-700"><span>(-) IVA Retenido 1%:</span><span class="font-mono">-${{ number_format($invoice->iva_rete1, 2) }}</span></div>
                @endif
                @if ($invoice->rete_renta > 0)
                    <div class="flex justify-between text-rose-700"><span>(-) Retención Renta 10%:</span><span class="font-mono">-${{ number_format($invoice->rete_renta, 2) }}</span></div>
                @endif
                <div class="flex justify-between text-sm font-bold text-slate-900 border-t-2 border-slate-800 pt-2">
                    <span>TOTAL A PAGAR (USD):</span>
                    <span class="font-mono">${{ number_format($invoice->total_pagar, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('toggle-email-box')?.addEventListener('click', function () {
        const box = document.getElementById('email-send-box');
        box.classList.toggle('hidden');
        if (!box.classList.contains('hidden')) {
            document.getElementById('destinatario_email')?.focus();
        }
    });
</script>
@endpush

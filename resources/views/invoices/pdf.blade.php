<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->numero_control }}</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.35;
        }
        table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .title-tag { font-size: 8.5px; font-weight: bold; color: #1d4ed8; text-transform: uppercase; letter-spacing: 0.5px; }
        .doc-title { font-size: 13px; font-weight: bold; color: #0f172a; margin: 2px 0 6px 0; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 8.5px; }
        .box { border: 1px solid #cbd5e1; border-radius: 4px; padding: 8px; background: #f8fafc; }
        .box-title { font-size: 8.5px; font-weight: bold; text-transform: uppercase; color: #0f172a; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; margin-bottom: 5px; }
        .items-table th { background: #0f172a; color: #ffffff; font-size: 8.5px; padding: 5px 4px; text-align: left; }
        .items-table td { border-bottom: 1px solid #e2e8f0; padding: 5px 4px; font-size: 8.8px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-table td { padding: 3px 5px; font-size: 9px; }
        .total-row td { border-top: 2px solid #0f172a; font-weight: bold; font-size: 10.5px; padding-top: 5px; color: #0f172a; }
        .qr-box { border: 1px solid #cbd5e1; padding: 5px; text-align: center; background: #ffffff; }
        .divider { border-top: 2px solid #0f172a; margin: 10px 0; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 78%; padding-right: 12px;">
                @if (! empty($logoDataUri))
                    <div style="margin-bottom: 6px;">
                        <img src="{{ $logoDataUri }}" alt="Logo Emisor" style="max-height: 46px; width: auto;">
                    </div>
                @endif
                <div class="title-tag">DOCUMENTO TRIBUTARIO ELECTRONICO (DTE) · EL SALVADOR</div>
                <div class="doc-title">{{ str_replace(['Á','É','Í','Ó','Ú'], ['A','E','I','O','U'], mb_strtoupper($invoice->tipo_dte_nombre_largo, 'UTF-8')) }}</div>
                <div><strong>Código de Generación:</strong> <span class="mono">{{ $invoice->codigo_generacion }}</span></div>
                <div><strong>Número de Control:</strong> <span class="mono">{{ $invoice->numero_control }}</span></div>
                <div><strong>Sello de Recepción:</strong> <span class="mono">{{ $invoice->sello_recibido ?: 'Pendiente de transmisión MH' }}</span></div>
                <div><strong>Fecha y Hora de Emisión:</strong> {{ $invoice->fec_emi->format('d/m/Y') }} {{ substr((string)$invoice->hor_emi, 0, 8) }}@if($invoice->fh_procesamiento) &nbsp;|&nbsp; <strong>Procesado MH:</strong> {{ $invoice->fh_procesamiento }}@endif</div>
                <div><strong>Modelo:</strong> {{ $invoice->tipo_modelo == 1 ? 'Previo' : 'Diferido' }} &nbsp;|&nbsp; <strong>Operación:</strong> {{ $invoice->tipo_operacion == 1 ? 'Normal' : 'Contingencia' }} &nbsp;|&nbsp; <strong>Moneda:</strong> {{ $invoice->tipo_moneda }} &nbsp;|&nbsp; <strong>Ambiente:</strong> {{ $invoice->ambiente === '01' ? 'Producción' : 'Pruebas' }}</div>
            </td>
            <td style="width: 22%;">
                <div class="qr-box">
                    <img src="{{ $qrDataUri }}" alt="QR" style="width: 92px; height: 92px;">
                    <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">Consulta Pública MH</div>
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <table>
        <tr>
            <td style="width: 49%; vertical-align: top;">
                <div class="box">
                    <div class="box-title">Emisor</div>
                    <div style="font-weight: bold; font-size: 10px;">{{ $issuer->nombre }}</div>
                    @if ($issuer->nombre_comercial)
                        <div class="muted">{{ $issuer->nombre_comercial }}</div>
                    @endif
                    <div><strong>NIT:</strong> {{ $issuer->nit }} &nbsp;|&nbsp; <strong>NRC:</strong> {{ $issuer->nrc ?: 'N/A' }}</div>
                    <div><strong>Actividad:</strong> {{ $issuer->cod_actividad }} - {{ $issuer->desc_actividad }}</div>
                    <div><strong>Dirección:</strong> {{ $issuer->complemento_direccion }}, {{ \App\Services\ElSalvadorCatalogs::nombreDistrito($issuer->departamento, $issuer->municipio, $issuer->distrito) }}, {{ \App\Services\ElSalvadorCatalogs::nombreMunicipio($issuer->departamento, $issuer->municipio) }}, {{ \App\Services\ElSalvadorCatalogs::nombreDepartamento($issuer->departamento) }}</div>
                    @if ($issuer->telefono || $issuer->correo)
                        <div><strong>Tel:</strong> {{ $issuer->telefono ?: '—' }} &nbsp;|&nbsp; <strong>Correo:</strong> {{ $issuer->correo ?: '—' }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 2%;"></td>
            <td style="width: 49%; vertical-align: top;">
                <div class="box">
                    <div class="box-title">{{ $invoice->tipo_dte === '14' ? 'Sujeto Excluido' : 'Receptor (Cliente)' }}</div>
                    <div style="font-weight: bold; font-size: 10px;">{{ $invoice->client->nombre }}</div>
                    @if ($invoice->client->nombre_comercial)
                        <div class="muted">{{ $invoice->client->nombre_comercial }}</div>
                    @endif
                    <div>
                        <strong>{{ $invoice->client->tipo_documento_nombre }}:</strong> {{ $invoice->client->num_documento }}
                        @if ($invoice->client->nrc)
                            &nbsp;|&nbsp; <strong>NRC:</strong> {{ $invoice->client->nrc }}
                        @endif
                    </div>
                    @if ($invoice->client->desc_actividad)
                        <div><strong>Actividad:</strong> {{ $invoice->client->cod_actividad }} - {{ $invoice->client->desc_actividad }}</div>
                    @endif
                    <div><strong>Dirección:</strong> {{ $invoice->client->direccion_completa }}</div>
                    @if ($invoice->client->telefono || $invoice->client->correo)
                        <div><strong>Tel:</strong> {{ $invoice->client->telefono ?: '—' }} &nbsp;|&nbsp; <strong>Correo:</strong> {{ $invoice->client->correo ?: '—' }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div style="margin-top: 12px;">
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 5%;">N°</th>
                    <th class="text-right" style="width: 8%;">Cant.</th>
                    <th style="width: 10%;">Unidad</th>
                    <th style="width: 33%;">Descripción</th>
                    <th class="text-right" style="width: 11%;">P. Unit.</th>
                    <th class="text-right" style="width: 8%;">Desc.</th>
                    <th class="text-right" style="width: 8%;">No Suj.</th>
                    <th class="text-right" style="width: 8%;">Exenta</th>
                    <th class="text-right" style="width: 9%;">Gravada</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $item)
                    <tr>
                        <td class="text-center">{{ $item->num_item }}</td>
                        <td class="text-right mono">{{ rtrim(rtrim(number_format($item->cantidad, 4), '0'), '.') }}</td>
                        <td>{{ $item->unidad_nombre }}</td>
                        <td>{{ $item->descripcion }}</td>
                        <td class="text-right mono">${{ number_format($item->precio_uni, 2) }}</td>
                        <td class="text-right mono">${{ number_format($item->monto_descu, 2) }}</td>
                        <td class="text-right mono">${{ number_format($item->venta_no_suj, 2) }}</td>
                        <td class="text-right mono">${{ number_format($item->venta_exenta, 2) }}</td>
                        <td class="text-right mono"><strong>${{ number_format($item->venta_gravada, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <table style="margin-top: 12px;">
        <tr>
            <td style="width: 56%; vertical-align: top; padding-right: 12px;">
                <div class="box" style="margin-bottom: 8px;">
                    <div style="font-size: 7.5px; font-weight: bold; text-transform: uppercase; color: #64748b;">Valor en Letras</div>
                    <div style="font-weight: bold; margin-top: 2px;">{{ $invoice->total_letras }}</div>
                </div>
                <div><strong>Condición de Operación:</strong> {{ $invoice->condicion_nombre }}</div>
                <div><strong>Forma de Pago:</strong> {{ $invoice->forma_pago_nombre }}</div>
                @if ($invoice->doc_relacionado_numero)
                    <div><strong>Doc. Relacionado:</strong> {{ $invoice->doc_relacionado_tipo }} - {{ $invoice->doc_relacionado_numero }}</div>
                @endif
                @if ($invoice->observaciones)
                    <div class="box" style="margin-top: 8px;">
                        <div style="font-size: 7.5px; font-weight: bold; text-transform: uppercase; color: #64748b;">Notas / Observaciones</div>
                        <div style="margin-top: 2px;">{!! nl2br(e($invoice->observaciones)) !!}</div>
                    </div>
                @endif
            </td>
            <td style="width: 44%; vertical-align: top;">
                <div class="box">
                    <table class="summary-table">
                        <tr>
                            <td>Ventas No Sujetas:</td>
                            <td class="text-right mono">${{ number_format($invoice->total_no_suj, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Ventas Exentas:</td>
                            <td class="text-right mono">${{ number_format($invoice->total_exenta, 2) }}</td>
                        </tr>
                        <tr>
                            <td>Ventas Gravadas:</td>
                            <td class="text-right mono">${{ number_format($invoice->total_gravada, 2) }}</td>
                        </tr>
                        <tr>
                            <td><strong>Sub-Total:</strong></td>
                            <td class="text-right mono"><strong>${{ number_format($invoice->sub_total, 2) }}</strong></td>
                        </tr>
                        <tr>
                            <td style="color: #1d4ed8;">{{ $invoice->tipo_dte === '01' ? 'IVA 13% (Incluido):' : 'IVA 13%:' }}</td>
                            <td class="text-right mono" style="color: #1d4ed8;">${{ number_format($invoice->total_iva, 2) }}</td>
                        </tr>
                        @if ($invoice->iva_rete1 > 0)
                            <tr>
                                <td>(-) IVA Retenido 1%:</td>
                                <td class="text-right mono">-${{ number_format($invoice->iva_rete1, 2) }}</td>
                            </tr>
                        @endif
                        @if ($invoice->rete_renta > 0)
                            <tr>
                                <td>(-) Retención Renta 10%:</td>
                                <td class="text-right mono">-${{ number_format($invoice->rete_renta, 2) }}</td>
                            </tr>
                        @endif
                        <tr class="total-row">
                            <td>TOTAL A PAGAR (USD):</td>
                            <td class="text-right mono">${{ number_format($invoice->total_pagar, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>

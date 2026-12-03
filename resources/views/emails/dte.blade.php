<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $invoice->numero_control }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc; color: #1e293b; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
        <div style="background: #0f172a; color: #ffffff; padding: 20px 24px;">
            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; color: #93c5fd;">
                Documento Tributario Electrónico (DTE) · El Salvador
            </div>
            <h1 style="margin: 6px 0 0 0; font-size: 18px;">
                {{ $issuer->nombre_comercial ?: $issuer->nombre }}
            </h1>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.55;">
            <p style="margin-top: 0;">Estimado(a) <strong>{{ $invoice->client->nombre }}</strong>,</p>
            <p>
                Adjunto encontrará la representación gráfica (<strong>PDF</strong>) y el archivo electrónico (<strong>JSON</strong>) de su comprobante tributario:
            </p>

            <table style="width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px; background: #f8fafc; border: 1px solid #e2e8f0;">
                <tr>
                    <td style="padding: 8px 12px; color: #64748b; border-bottom: 1px solid #e2e8f0;">Tipo de Documento</td>
                    <td style="padding: 8px 12px; font-weight: bold; border-bottom: 1px solid #e2e8f0;">{{ $invoice->tipo_dte_nombre_largo }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; color: #64748b; border-bottom: 1px solid #e2e8f0;">Número de Control</td>
                    <td style="padding: 8px 12px; font-family: monospace; border-bottom: 1px solid #e2e8f0;">{{ $invoice->numero_control }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; color: #64748b; border-bottom: 1px solid #e2e8f0;">Código de Generación</td>
                    <td style="padding: 8px 12px; font-family: monospace; font-size: 12px; border-bottom: 1px solid #e2e8f0;">{{ $invoice->codigo_generacion }}</td>
                </tr>
                @if ($invoice->sello_recibido)
                    <tr>
                        <td style="padding: 8px 12px; color: #64748b; border-bottom: 1px solid #e2e8f0;">Sello de Recepción MH</td>
                        <td style="padding: 8px 12px; font-family: monospace; font-size: 12px; border-bottom: 1px solid #e2e8f0;">{{ $invoice->sello_recibido }}</td>
                    </tr>
                @endif
                <tr>
                    <td style="padding: 8px 12px; color: #64748b; border-bottom: 1px solid #e2e8f0;">Fecha de Emisión</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e2e8f0;">{{ $invoice->fec_emi->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <td style="padding: 8px 12px; color: #64748b;">Total a Pagar</td>
                    <td style="padding: 8px 12px; font-weight: bold; font-size: 15px; color: #1d4ed8;">${{ number_format($invoice->total_pagar, 2) }} USD</td>
                </tr>
            </table>

            <p style="text-align: center; margin: 22px 0;">
                <a href="{{ $urlConsulta }}" target="_blank" style="display: inline-block; background: #1d4ed8; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-weight: bold; font-size: 13px;">
                    Consultar DTE en Ministerio de Hacienda
                </a>
            </p>

            <p style="font-size: 12px; color: #64748b; margin-bottom: 0;">
                Emitido por {{ $issuer->nombre }} (NIT: {{ $issuer->nit }}).
            </p>
        </div>
    </div>
</body>
</html>

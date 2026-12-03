<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\IssuerSetting;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;

class DteService
{
    public static function generarCodigoGeneracion(): string
    {
        return strtoupper((string) Str::uuid());
    }

    /**
     * Formato oficial MH (31 caracteres):
     * DTE-{tipoDte:2}-{estable:4}{pv:4}-{correlativo:15}
     */
    public static function generarNumeroControl(string $tipoDte, ?IssuerSetting $issuer = null): string
    {
        $issuer ??= IssuerSetting::current();
        $rawEstable = $issuer->cod_estable_mh ?: ($issuer->cod_estable ?: 'M001');
        $rawPv = $issuer->cod_punto_venta_mh ?: ($issuer->cod_punto_venta ?: 'P001');
        $estable = strtoupper(str_pad(substr(preg_replace('/[^A-Za-z0-9]/', '', $rawEstable), 0, 4), 4, '0'));
        $pv = strtoupper(str_pad(substr(preg_replace('/[^A-Za-z0-9]/', '', $rawPv), 0, 4), 4, '0'));
        $prefijo = sprintf('DTE-%02d-%s%s-', (int) $tipoDte, $estable, $pv);

        $ultimo = Invoice::where('tipo_dte', $tipoDte)
            ->where('numero_control', 'like', $prefijo . '%')
            ->orderByDesc('numero_control')
            ->value('numero_control');

        $correlativo = 1;
        if ($ultimo) {
            $partes = explode('-', $ultimo);
            $correlativo = ((int) end($partes)) + 1;
        }

        return $prefijo . str_pad((string) $correlativo, 15, '0', STR_PAD_LEFT);
    }

    /**
     * Calcula los montos de cada ítem y del resumen según la normativa de El Salvador:
     * - 01 (Factura Consumidor Final): precio unitario incluye IVA 13%.
     * - 03 (CCF) y 05 (Nota de Crédito): precio unitario es neto y se suma IVA 13% sobre ventas gravadas.
     * - 14 (Factura Sujeto Excluido): sin IVA, con retención opcional de Renta 10%.
     */
    public static function calcularTotales(
        string $tipoDte,
        array $rawItems,
        bool $aplicarRetencionIva = false,
        bool $aplicarRetencionRenta = false
    ): array {
        $itemsCalculados = [];
        $totalNoSuj = 0.0;
        $totalExenta = 0.0;
        $totalGravada = 0.0;
        $totalDescu = 0.0;
        $totalIvaItems = 0.0;

        foreach (array_values($rawItems) as $idx => $item) {
            $cantidad = max(0, (float) ($item['cantidad'] ?? 1));
            $precioUni = max(0, (float) ($item['precio_uni'] ?? 0));
            $montoDescu = max(0, (float) ($item['monto_descu'] ?? 0));
            $bruto = round($cantidad * $precioUni, 2);
            $montoDescu = min($montoDescu, $bruto);
            $netoLinea = round($bruto - $montoDescu, 2);

            $tipoVenta = $item['tipo_venta'] ?? 'gravada';
            if ($tipoDte === '14') {
                // Sujeto Excluido se registra como compra/operación sin IVA
                $tipoVenta = 'gravada';
            }

            $ventaNoSuj = 0.0;
            $ventaExenta = 0.0;
            $ventaGravada = 0.0;
            $ivaItem = 0.0;

            if ($tipoVenta === 'no_sujeta') {
                $ventaNoSuj = $netoLinea;
            } elseif ($tipoVenta === 'exenta') {
                $ventaExenta = $netoLinea;
            } else {
                $ventaGravada = $netoLinea;
                if ($tipoDte === '01') {
                    // IVA 13% incluido en precio unitario
                    $ivaItem = round($ventaGravada - ($ventaGravada / (1 + ElSalvadorCatalogs::IVA_RATE)), 2);
                } elseif (in_array($tipoDte, ['03', '05'], true)) {
                    // IVA 13% adicional sobre neto
                    $ivaItem = round($ventaGravada * ElSalvadorCatalogs::IVA_RATE, 2);
                }
            }

            $totalNoSuj += $ventaNoSuj;
            $totalExenta += $ventaExenta;
            $totalGravada += $ventaGravada;
            $totalDescu += $montoDescu;
            $totalIvaItems += $ivaItem;

            $itemsCalculados[] = [
                'num_item' => $idx + 1,
                'tipo_item' => (int) ($item['tipo_item'] ?? 2),
                'codigo' => $item['codigo'] ?? null,
                'uni_medida' => (string) ($item['uni_medida'] ?? '59'),
                'descripcion' => trim((string) ($item['descripcion'] ?? '')),
                'cantidad' => $cantidad,
                'precio_uni' => $precioUni,
                'monto_descu' => $montoDescu,
                'tipo_venta' => $tipoVenta,
                'venta_no_suj' => round($ventaNoSuj, 2),
                'venta_exenta' => round($ventaExenta, 2),
                'venta_gravada' => round($ventaGravada, 2),
                'iva_item' => round($ivaItem, 2),
            ];
        }

        $totalNoSuj = round($totalNoSuj, 2);
        $totalExenta = round($totalExenta, 2);
        $totalGravada = round($totalGravada, 2);
        $subTotalVentas = round($totalNoSuj + $totalExenta + $totalGravada, 2);
        $totalDescu = round($totalDescu, 2);
        $subTotal = $subTotalVentas;

        if ($tipoDte === '01') {
            $totalIva = round($totalIvaItems, 2);
            $montoTotalOperacion = $subTotal;
        } elseif (in_array($tipoDte, ['03', '05'], true)) {
            $totalIva = round($totalGravada * ElSalvadorCatalogs::IVA_RATE, 2);
            $montoTotalOperacion = round($subTotal + $totalIva, 2);
        } else {
            // 14 - Sujeto Excluido
            $totalIva = 0.0;
            $montoTotalOperacion = $subTotal;
        }

        // Retención IVA 1% (opcional, aplica sobre venta gravada neta sin IVA)
        $ivaRete1 = 0.0;
        if ($aplicarRetencionIva && in_array($tipoDte, ['01', '03'], true)) {
            $baseRetencion = $tipoDte === '01'
                ? round($totalGravada / (1 + ElSalvadorCatalogs::IVA_RATE), 2)
                : $totalGravada;
            $ivaRete1 = round($baseRetencion * ElSalvadorCatalogs::IVA_RETENCION_RATE, 2);
        }

        // Retención Renta 10% (opcional en FSE 14 o servicios personales)
        $reteRenta = 0.0;
        if ($aplicarRetencionRenta) {
            $baseRenta = $tipoDte === '01'
                ? round($totalGravada / (1 + ElSalvadorCatalogs::IVA_RATE), 2)
                : $subTotal;
            $reteRenta = round($baseRenta * ElSalvadorCatalogs::RENTA_FSE_RATE, 2);
        }

        $totalPagar = round(max(0, $montoTotalOperacion - $ivaRete1 - $reteRenta), 2);

        return [
            'items' => $itemsCalculados,
            'resumen' => [
                'total_no_suj' => $totalNoSuj,
                'total_exenta' => $totalExenta,
                'total_gravada' => $totalGravada,
                'sub_total_ventas' => $subTotalVentas,
                'total_descu' => $totalDescu,
                'sub_total' => $subTotal,
                'total_iva' => $totalIva,
                'iva_rete1' => $ivaRete1,
                'rete_renta' => $reteRenta,
                'monto_total_operacion' => $montoTotalOperacion,
                'total_pagar' => $totalPagar,
                'total_letras' => NumeroALetras::convertir($totalPagar),
            ],
        ];
    }

    public static function urlConsultaPublica(Invoice $invoice): string
    {
        return sprintf(
            'https://admin.factura.gob.sv/consultaPublica?ambiente=%s&codGen=%s&fechaEmi=%s',
            $invoice->ambiente,
            $invoice->codigo_generacion,
            $invoice->fec_emi->format('Y-m-d')
        );
    }

    public static function generarQrDataUri(Invoice $invoice): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render(self::urlConsultaPublica($invoice));
    }

    public static function logoDataUri(): ?string
    {
        foreach (['images/logo-emisor.png', 'images/logo-emisor.jpg', 'images/logo-emisor.jpeg'] as $rel) {
            $full = public_path($rel);
            if (is_file($full)) {
                $mime = str_ends_with($rel, '.png') ? 'image/png' : 'image/jpeg';

                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($full));
            }
        }

        return null;
    }

    /**
     * Construye el JSON DTE ESTRICTO bajo Normativa de Cumplimiento V2.0 (Mayo 2026)
     * cumpliendo los esquemas oficiales fe-f-v2, fe-ccf-v4, fe-nc-v4 y fe-fse-v2.
     */
    public static function construirJsonDteParaFirma(Invoice $invoice, ?IssuerSetting $issuer = null): array
    {
        $invoice->loadMissing(['client', 'items']);
        $issuer ??= IssuerSetting::current();
        $tipo = $invoice->tipo_dte;
        $meta = ElSalvadorCatalogs::tiposDte()[$tipo] ?? ['version' => 2];

        $identificacion = [
            'version' => (int) $meta['version'],
            'ambiente' => (string) ($invoice->ambiente ?: $issuer->ambiente ?: '00'),
            'tipoDte' => $tipo,
            'numeroControl' => strtoupper($invoice->numero_control),
            'codigoGeneracion' => strtoupper($invoice->codigo_generacion),
            'tipoModelo' => (int) ($invoice->tipo_modelo ?: 1),
            'tipoOperacion' => (int) ($invoice->tipo_operacion ?: 1),
            'tipoContingencia' => null,
            'motivoContin' => null,
            'fecEmi' => $invoice->fec_emi->format('Y-m-d'),
            'horEmi' => substr((string) $invoice->hor_emi, 0, 8),
            'tipoMoneda' => 'USD',
        ];

        $dirEmisor = CatalogoTerritorialV2::resolverDireccion(
            $issuer->departamento,
            $issuer->municipio,
            $issuer->distrito ?? null,
            $issuer->complemento_direccion
        );

        $telEmisor = preg_replace('/[^0-9]/', '', (string) ($issuer->telefono ?: '22220000'));
        if (strlen($telEmisor) < 8) {
            $telEmisor = str_pad($telEmisor, 8, '0', STR_PAD_RIGHT);
        }

        // Bloque Emisor estándar V2.0 (elimina tipoEstablecimiento, codEstableMH y codPuntoVentaMH)
        $emisor = [
            'nit' => preg_replace('/\D/', '', (string) $issuer->nit),
            'nrc' => preg_replace('/\D/', '', (string) $issuer->nrc),
            'nombre' => mb_substr(trim((string) $issuer->nombre), 0, 250),
            'codActividad' => trim((string) $issuer->cod_actividad),
            'descActividad' => mb_substr(trim((string) $issuer->desc_actividad), 0, 150),
            'nombreComercial' => ! empty($issuer->nombre_comercial) ? mb_substr(trim((string) $issuer->nombre_comercial), 0, 150) : null,
            'direccion' => $dirEmisor,
            'telefono' => mb_substr($telEmisor, 0, 30),
            'correo' => mb_substr(trim((string) $issuer->correo), 0, 100),
            'codEstable' => strtoupper(substr(trim((string) ($issuer->cod_estable ?: 'M001')), 0, 4)),
            'codPuntoVenta' => strtoupper(substr(trim((string) ($issuer->cod_punto_venta ?: 'P001')), 0, 15)),
        ];

        $client = $invoice->client;
        $dirReceptor = CatalogoTerritorialV2::resolverDireccion(
            $client->departamento ?: $issuer->departamento,
            $client->municipio ?: $issuer->municipio,
            $client->distrito ?? null,
            $client->complemento_direccion ?: null
        );

        $telCliClean = $client->telefono ? preg_replace('/[^0-9]/', '', (string) $client->telefono) : '';
        $telCli = (strlen($telCliClean) >= 8 && strlen($telCliClean) <= 30) ? $telCliClean : null;
        $correoCli = ($client->correo && filter_var(trim($client->correo), FILTER_VALIDATE_EMAIL))
            ? mb_substr(trim($client->correo), 0, 100)
            : null;
        $obsLimpia = trim((string) ($invoice->observaciones ?? '')) !== ''
            ? mb_substr(trim((string) $invoice->observaciones), 0, 3000)
            : null;

        $condOp = (int) ($invoice->condicion_operacion ?: 1);
        $formaPago = $invoice->forma_pago ?: '01';
        $pagosV2 = $condOp === 2
            ? [[
                'codigo' => null,
                'montoPago' => 0.00,
                'referencia' => null,
                'plazo' => (string) ($invoice->plazo ?: '01'),
                'periodo' => max(1, (int) ($invoice->periodo ?: 30)),
            ]]
            : [[
                'codigo' => $formaPago,
                'montoPago' => round((float) $invoice->total_pagar, 2),
                'referencia' => null,
                'plazo' => null,
                'periodo' => null,
            ]];

        // --- DTE 14: Factura de Sujeto Excluido Electrónica (fe-fse-v2) ---
        if ($tipo === '14') {
            unset($emisor['nombreComercial']);

            $soloDig = preg_replace('/\D/', '', (string) $client->num_documento);
            $tipoDocFse = $client->tipo_documento ?: '13';
            if (strlen($soloDig) === 14) {
                $tipoDocFse = '36';
                $numDocFse = $soloDig;
            } elseif (strlen($soloDig) === 9) {
                $tipoDocFse = '13';
                $numDocFse = $soloDig;
            } else {
                $numDocFse = $soloDig !== '' ? substr($soloDig, 0, 20) : '000000000';
            }

            $receptorFse = [
                'tipoDocumento' => $tipoDocFse,
                'numDocumento' => $numDocFse,
                'nombre' => mb_substr(trim((string) $client->nombre), 0, 250),
                'codActividad' => ! empty($client->cod_actividad) ? trim((string) $client->cod_actividad) : null,
                'descActividad' => (! empty($client->desc_actividad) && strlen(trim($client->desc_actividad)) >= 5)
                    ? mb_substr(trim((string) $client->desc_actividad), 0, 150)
                    : null,
                'direccion' => $dirReceptor,
                'telefono' => $telCli,
                'correo' => $correoCli,
            ];

            $cuerpo = $invoice->items->map(fn ($item, $idx) => [
                'numItem' => (int) ($item->num_item ?: ($idx + 1)),
                'tipoItem' => in_array((int) $item->tipo_item, [1, 2, 3], true) ? (int) $item->tipo_item : 2,
                'cantidad' => (float) $item->cantidad,
                'codigo' => $item->codigo ? mb_substr((string) $item->codigo, 0, 25) : ('FSE-' . ($idx + 1)),
                'uniMedida' => (int) ($item->uni_medida ?: 59),
                'descripcion' => mb_substr((string) $item->descripcion, 0, 1500),
                'precioUni' => (float) $item->precio_uni,
                'montoDescu' => (float) $item->monto_descu,
                'compra' => round((float) $item->venta_gravada, 2),
            ])->values()->all();

            return [
                'identificacion' => $identificacion,
                'emisor' => $emisor,
                'receptor' => $receptorFse,
                'cuerpoDocumento' => $cuerpo,
                'resumen' => [
                    'totalCompra' => round((float) $invoice->sub_total_ventas, 2),
                    'descu' => 0.00,
                    'totalDescu' => round((float) $invoice->total_descu, 2),
                    'subTotal' => round((float) $invoice->sub_total, 2),
                    'reteRenta' => round((float) $invoice->rete_renta, 2),
                    'totalPagar' => round((float) $invoice->total_pagar, 2),
                    'totalLetras' => $invoice->total_letras,
                    'condicionOperacion' => $condOp,
                    'pagos' => $pagosV2,
                    'observaciones' => $obsLimpia,
                ],
                'apendice' => null,
            ];
        }

        // --- DTE 05: Nota de Crédito Electrónica (fe-nc-v4) ---
        if ($tipo === '05') {
            $identificacion['fusion'] = null;
            unset($emisor['codEstable'], $emisor['codPuntoVenta']);
            $numDocRel = strtoupper(trim((string) ($invoice->doc_relacionado_numero ?: '')));
            $nrcCli = $client->nrc ? preg_replace('/\D/', '', (string) $client->nrc) : null;
            if ($nrcCli !== null && strlen($nrcCli) < 2) {
                $nrcCli = null;
            }

            $receptor = [
                'tipoDocumento' => $client->tipo_documento ?: '36',
                'numDocumento' => mb_substr(preg_replace('/\D/', '', (string) $client->num_documento), 0, 20),
                'nrc' => $nrcCli,
                'nombre' => mb_substr(trim((string) $client->nombre), 0, 250),
                'codActividad' => ! empty($client->cod_actividad) ? trim((string) $client->cod_actividad) : '46631',
                'descActividad' => mb_substr(! empty($client->desc_actividad) ? trim((string) $client->desc_actividad) : 'Comercio al por mayor', 0, 150),
                'nombreComercial' => ! empty($client->nombre_comercial) ? mb_substr(trim((string) $client->nombre_comercial), 0, 150) : null,
                'direccion' => $dirReceptor,
                'telefono' => $telCli,
                'correo' => $correoCli,
            ];

            $aplicaRete = (float) $invoice->iva_rete1 > 0;
            $cuerpo = $invoice->items->map(function ($item, $idx) use ($numDocRel, $aplicaRete) {
                $vg = round((float) $item->venta_gravada, 2);

                return [
                    'numItem' => (int) ($item->num_item ?: ($idx + 1)),
                    'tipoItem' => (int) ($item->tipo_item ?: 1),
                    'numeroDocumento' => $numDocRel ?: null,
                    'cantidad' => (float) $item->cantidad,
                    'codigo' => $item->codigo ? mb_substr((string) $item->codigo, 0, 25) : ('ITEM-' . ($idx + 1)),
                    'codTributo' => null,
                    'uniMedida' => (int) ($item->uni_medida ?: 59),
                    'descripcion' => mb_substr((string) $item->descripcion, 0, 1500),
                    'precioUni' => (float) $item->precio_uni,
                    'montoDescu' => (float) $item->monto_descu,
                    'ventaNoSuj' => round((float) $item->venta_no_suj, 2),
                    'ventaExenta' => round((float) $item->venta_exenta, 2),
                    'ventaGravada' => $vg,
                    'tributos' => $vg > 0 ? ['20'] : null,
                    'noGravado' => 0.00,
                    'ivaPerci' => 0.00,
                    'totalIva' => 0.00,
                    'ivaRete' => ($aplicaRete && $vg > 0) ? round($vg * 0.01, 2) : 0.00,
                ];
            })->values()->all();

            $tributosResumen = ((float) $invoice->total_iva > 0) ? [[
                'codigo' => '20',
                'descripcion' => 'Impuesto al Valor Agregado 13%',
                'valor' => round((float) $invoice->total_iva, 2),
            ]] : null;

            return [
                'identificacion' => $identificacion,
                'documentoRelacionado' => $numDocRel ? [[
                    'tipoDocumento' => $invoice->doc_relacionado_tipo ?: '03',
                    'tipoGeneracion' => 2,
                    'numeroDocumento' => $numDocRel,
                    'fechaEmision' => $invoice->doc_relacionado_fecha?->format('Y-m-d') ?: $invoice->fec_emi->format('Y-m-d'),
                ]] : null,
                'emisor' => $emisor,
                'receptor' => $receptor,
                'ventaTercero' => null,
                'cuerpoDocumento' => $cuerpo,
                'resumen' => [
                    'totalNoSuj' => round((float) $invoice->total_no_suj, 2),
                    'totalExenta' => round((float) $invoice->total_exenta, 2),
                    'totalGravada' => round((float) $invoice->total_gravada, 2),
                    'subTotalVentas' => round((float) $invoice->sub_total_ventas, 2),
                    'totalDescu' => round((float) $invoice->total_descu, 2),
                    'tributos' => $tributosResumen,
                    'montoTotalOperacion' => round((float) $invoice->monto_total_operacion, 2),
                    'ivaPerci' => 0.00,
                    'totalIva' => 0.00,
                    'ivaRete' => round((float) $invoice->iva_rete1, 2),
                    'totalNoGravado' => 0.00,
                    'totalPagar' => round((float) $invoice->total_pagar, 2),
                    'totalLetras' => $invoice->total_letras,
                    'condicionOperacion' => $condOp,
                    'observaciones' => $obsLimpia,
                    'codigoRetencionMH' => null,
                ],
                'apendice' => null,
            ];
        }

        // --- DTE 03: Comprobante de Crédito Fiscal Electrónico (fe-ccf-v4) ---
        if ($tipo === '03') {
            $nrcCli = $client->nrc ? preg_replace('/\D/', '', (string) $client->nrc) : null;
            if ($nrcCli !== null && strlen($nrcCli) < 2) {
                $nrcCli = null;
            }

            $receptor = [
                'nit' => preg_replace('/\D/', '', (string) $client->num_documento),
                'nrc' => $nrcCli,
                'nombre' => mb_substr(trim((string) $client->nombre), 0, 250),
                'codActividad' => ! empty($client->cod_actividad) ? trim((string) $client->cod_actividad) : '46631',
                'descActividad' => mb_substr(! empty($client->desc_actividad) ? trim((string) $client->desc_actividad) : 'Comercio al por mayor', 0, 150),
                'nombreComercial' => ! empty($client->nombre_comercial) ? mb_substr(trim((string) $client->nombre_comercial), 0, 150) : null,
                'direccion' => $dirReceptor,
                'telefono' => $telCli,
                'correo' => $correoCli,
            ];

            $cuerpo = $invoice->items->map(fn ($item, $idx) => [
                'numItem' => (int) ($item->num_item ?: ($idx + 1)),
                'tipoItem' => (int) ($item->tipo_item ?: 1),
                'numeroDocumento' => null,
                'codigo' => $item->codigo ? mb_substr((string) $item->codigo, 0, 25) : ('ITEM-' . ($idx + 1)),
                'codTributo' => null,
                'descripcion' => mb_substr((string) $item->descripcion, 0, 1500),
                'cantidad' => (float) $item->cantidad,
                'uniMedida' => (int) ($item->uni_medida ?: 59),
                'precioUni' => (float) $item->precio_uni,
                'montoDescu' => (float) $item->monto_descu,
                'ventaNoSuj' => round((float) $item->venta_no_suj, 2),
                'ventaExenta' => round((float) $item->venta_exenta, 2),
                'ventaGravada' => round((float) $item->venta_gravada, 2),
                'tributos' => ((float) $item->venta_gravada > 0) ? ['20'] : null,
                'psv' => 0.00,
                'noGravado' => 0.00,
            ])->values()->all();

            $tributosResumen = ((float) $invoice->total_iva > 0) ? [[
                'codigo' => '20',
                'descripcion' => 'Impuesto al Valor Agregado 13%',
                'valor' => round((float) $invoice->total_iva, 2),
            ]] : null;

            return [
                'identificacion' => $identificacion,
                'documentoRelacionado' => null,
                'emisor' => $emisor,
                'receptor' => $receptor,
                'otrosDocumentos' => null,
                'ventaTercero' => null,
                'cuerpoDocumento' => $cuerpo,
                'resumen' => [
                    'totalNoSuj' => round((float) $invoice->total_no_suj, 2),
                    'totalExenta' => round((float) $invoice->total_exenta, 2),
                    'totalGravada' => round((float) $invoice->total_gravada, 2),
                    'subTotalVentas' => round((float) $invoice->sub_total_ventas, 2),
                    'descuNoSuj' => 0.00,
                    'descuExenta' => 0.00,
                    'descuGravada' => 0.00,
                    'porcentajeDescuento' => 0.00,
                    'totalDescu' => round((float) $invoice->total_descu, 2),
                    'tributos' => $tributosResumen,
                    'subTotal' => round((float) $invoice->sub_total, 2),
                    'ivaPerci' => 0.00,
                    'ivaRete' => round((float) $invoice->iva_rete1, 2),
                    'montoTotalOperacion' => round((float) $invoice->monto_total_operacion, 2),
                    'totalNoGravado' => 0.00,
                    'totalPagar' => round((float) $invoice->total_pagar, 2),
                    'totalLetras' => $invoice->total_letras,
                    'saldoFavor' => 0.00,
                    'condicionOperacion' => $condOp,
                    'pagos' => $pagosV2,
                    'numPagoElectronico' => null,
                    'observaciones' => $obsLimpia,
                ],
                'apendice' => null,
            ];
        }

        // --- DTE 01: Factura Electrónica Consumidor Final (fe-f-v2) ---
        $numDocRaw = trim((string) ($client->num_documento ?: ''));
        $tipoDocFc = $numDocRaw !== '' ? ($client->tipo_documento ?: '13') : null;
        if ($numDocRaw !== '') {
            $soloDig = preg_replace('/\D/', '', $numDocRaw);
            // Normativa V2.0 pág. 106 regla 10: DUI 9 dígitos SIN guiones, NIT sin guiones
            if (in_array($tipoDocFc, ['13', '36'], true)) {
                $numDocFc = $soloDig;
            } else {
                $numDocFc = mb_substr($numDocRaw, 0, 20);
            }
        } else {
            $numDocFc = null;
        }

        $receptor = [
            'tipoDocumento' => $tipoDocFc,
            'numDocumento' => $numDocFc,
            'nrc' => null,
            'nombre' => mb_substr(trim((string) $client->nombre), 0, 250),
            'codActividad' => null,
            'descActividad' => null,
            'direccion' => $dirReceptor,
            'telefono' => $telCli,
            'correo' => $correoCli,
        ];

        $cuerpo = $invoice->items->map(fn ($item, $idx) => [
            'numItem' => (int) ($item->num_item ?: ($idx + 1)),
            'tipoItem' => (int) ($item->tipo_item ?: 2),
            'numeroDocumento' => null,
            'cantidad' => (float) $item->cantidad,
            'codigo' => $item->codigo ? mb_substr((string) $item->codigo, 0, 25) : ('ITEM-' . ($idx + 1)),
            'codTributo' => null,
            'uniMedida' => (int) ($item->uni_medida ?: 59),
            'descripcion' => mb_substr((string) $item->descripcion, 0, 1500),
            'precioUni' => (float) $item->precio_uni,
            'montoDescu' => (float) $item->monto_descu,
            'ventaNoSuj' => round((float) $item->venta_no_suj, 2),
            'ventaExenta' => round((float) $item->venta_exenta, 2),
            'ventaGravada' => round((float) $item->venta_gravada, 2),
            'tributos' => null,
            'psv' => 0.00,
            'noGravado' => 0.00,
            'ivaItem' => round((float) $item->iva_item, 2),
        ])->values()->all();

        return [
            'identificacion' => $identificacion,
            'documentoRelacionado' => null,
            'emisor' => $emisor,
            'receptor' => $receptor,
            'otrosDocumentos' => null,
            'ventaTercero' => null,
            'cuerpoDocumento' => $cuerpo,
            'resumen' => [
                'totalNoSuj' => round((float) $invoice->total_no_suj, 2),
                'totalExenta' => round((float) $invoice->total_exenta, 2),
                'totalGravada' => round((float) $invoice->total_gravada, 2),
                'subTotalVentas' => round((float) $invoice->sub_total_ventas, 2),
                'descuNoSuj' => 0.00,
                'descuExenta' => 0.00,
                'descuGravada' => 0.00,
                'porcentajeDescuento' => 0.00,
                'totalDescu' => round((float) $invoice->total_descu, 2),
                'tributos' => null,
                'subTotal' => round((float) $invoice->sub_total, 2),
                'ivaRete' => round((float) $invoice->iva_rete1, 2),
                'montoTotalOperacion' => round((float) $invoice->monto_total_operacion, 2),
                'totalNoGravado' => 0.00,
                'totalPagar' => round((float) $invoice->total_pagar, 2),
                'totalLetras' => $invoice->total_letras,
                'totalIva' => round((float) $invoice->total_iva, 2),
                'saldoFavor' => 0.00,
                'condicionOperacion' => $condOp,
                'pagos' => $pagosV2,
                'numPagoElectronico' => null,
                'observaciones' => $obsLimpia,
            ],
            'apendice' => null,
        ];
    }

    /**
     * Construye el JSON DTE de respaldo para descarga (incluye firma y sello si ya fue procesado).
     */
    public static function construirJsonDte(Invoice $invoice, ?IssuerSetting $issuer = null): array
    {
        $decoded = $invoice->dte_json ? json_decode($invoice->dte_json, true) : null;
        $dte = is_array($decoded) ? $decoded : self::construirJsonDteParaFirma($invoice, $issuer);

        if ($invoice->jws_firmado) {
            $dte['firmaElectronica'] = $invoice->jws_firmado;
        }
        if ($invoice->sello_recibido) {
            $dte['selloRecibido'] = $invoice->sello_recibido;
        }

        return $dte;
    }
}

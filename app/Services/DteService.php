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
     * Construye el JSON DTE ESTRICTO para firma JWS y transmisión a Hacienda
     * cumpliendo los esquemas oficiales fe-fc-v1, fe-ccf-v3, fe-nc-v3 y fe-fse-v1.
     */
    public static function construirJsonDteParaFirma(Invoice $invoice, ?IssuerSetting $issuer = null): array
    {
        $invoice->loadMissing(['client', 'items']);
        $issuer ??= IssuerSetting::current();
        $tipo = $invoice->tipo_dte;
        $meta = ElSalvadorCatalogs::tiposDte()[$tipo] ?? ['version' => 1];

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

        $emisor = [
            'nit' => preg_replace('/[^0-9]/', '', (string) $issuer->nit),
            'nrc' => preg_replace('/[^0-9]/', '', (string) $issuer->nrc),
            'nombre' => $issuer->nombre,
            'codActividad' => $issuer->cod_actividad,
            'descActividad' => $issuer->desc_actividad,
            'nombreComercial' => $issuer->nombre_comercial ?: $issuer->nombre,
            'tipoEstablecimiento' => $issuer->tipo_establecimiento ?: '02',
            'direccion' => [
                'departamento' => $issuer->departamento,
                'municipio' => $issuer->municipio,
                'complemento' => $issuer->complemento_direccion,
            ],
            'telefono' => $issuer->telefono,
            'correo' => $issuer->correo,
            'codEstableMH' => $issuer->cod_estable_mh ?: null,
            'codEstable' => $issuer->cod_estable ?: 'M001',
            'codPuntoVentaMH' => $issuer->cod_punto_venta_mh ?: null,
            'codPuntoVenta' => $issuer->cod_punto_venta ?: 'P001',
        ];

        $client = $invoice->client;
        $deptoCli = $client->departamento ?: $issuer->departamento;
        $muniCli = $client->municipio ?: $issuer->municipio;
        $dirCli = trim((string) ($client->complemento_direccion ?: 'El Salvador'));
        $condOp = (int) ($invoice->condicion_operacion ?: 1);

        // --- DTE 14: Factura de Sujeto Excluido (fe-fse-v1) ---
        if ($tipo === '14') {
            unset($emisor['nombreComercial'], $emisor['tipoEstablecimiento']);
            $emisor['telefono'] = preg_replace('/[^0-9]/', '', (string) $issuer->telefono);

            $soloDig = preg_replace('/[^0-9]/', '', (string) $client->num_documento);
            $tipoDocFse = $client->tipo_documento ?: '13';
            $numDocFse = in_array($tipoDocFse, ['13', '36'], true) ? $soloDig : trim((string) $client->num_documento);

            $sujetoExcluido = [
                'tipoDocumento' => $tipoDocFse,
                'numDocumento' => $numDocFse,
                'nombre' => $client->nombre,
                'codActividad' => $client->cod_actividad ?: null,
                'descActividad' => $client->desc_actividad ?: 'Servicios / Bienes Varios',
                'direccion' => [
                    'departamento' => $deptoCli,
                    'municipio' => $muniCli,
                    'complemento' => $dirCli,
                ],
                'telefono' => $client->telefono ? preg_replace('/[^0-9]/', '', $client->telefono) : null,
                'correo' => $client->correo ?: null,
            ];

            $cuerpo = $invoice->items->map(fn ($item, $idx) => [
                'numItem' => (int) ($item->num_item ?: ($idx + 1)),
                'tipoItem' => (int) ($item->tipo_item ?: 2),
                'cantidad' => (float) $item->cantidad,
                'codigo' => $item->codigo ?: ('FSE-' . ($idx + 1)),
                'uniMedida' => (int) ($item->uni_medida ?: 59),
                'descripcion' => $item->descripcion,
                'precioUni' => (float) $item->precio_uni,
                'montoDescu' => (float) $item->monto_descu,
                'compra' => round((float) $item->venta_gravada, 2),
            ])->values()->all();

            return [
                'identificacion' => $identificacion,
                'emisor' => $emisor,
                'sujetoExcluido' => $sujetoExcluido,
                'cuerpoDocumento' => $cuerpo,
                'resumen' => [
                    'totalCompra' => round((float) $invoice->sub_total_ventas, 2),
                    'descu' => 0.00,
                    'totalDescu' => round((float) $invoice->total_descu, 2),
                    'subTotal' => round((float) $invoice->sub_total, 2),
                    'ivaRete1' => 0.00,
                    'reteRenta' => round((float) $invoice->rete_renta, 2),
                    'totalPagar' => round((float) $invoice->total_pagar, 2),
                    'totalLetras' => $invoice->total_letras,
                    'condicionOperacion' => $condOp,
                    'pagos' => [[
                        'codigo' => $invoice->forma_pago ?: '01',
                        'montoPago' => round((float) $invoice->total_pagar, 2),
                        'referencia' => null,
                        'plazo' => $condOp === 2 ? ($invoice->plazo ?: '01') : null,
                        'periodo' => $condOp === 2 ? (int) ($invoice->periodo ?: 30) : null,
                    ]],
                    'observaciones' => $invoice->observaciones ?: null,
                ],
                'apendice' => null,
            ];
        }

        // --- DTE 05: Nota de Crédito (fe-nc-v3) ---
        if ($tipo === '05') {
            unset($emisor['codEstableMH'], $emisor['codEstable'], $emisor['codPuntoVentaMH'], $emisor['codPuntoVenta']);
            $numDocRel = strtoupper(trim((string) ($invoice->doc_relacionado_numero ?: '')));

            $receptor = [
                'nit' => preg_replace('/[^0-9]/', '', (string) $client->num_documento),
                'nrc' => preg_replace('/[^0-9]/', '', (string) ($client->nrc ?: '')),
                'nombre' => $client->nombre,
                'codActividad' => $client->cod_actividad ?: '46631',
                'descActividad' => $client->desc_actividad ?: 'Comercio al por mayor',
                'nombreComercial' => $client->nombre_comercial ?: null,
                'direccion' => [
                    'departamento' => $deptoCli,
                    'municipio' => $muniCli,
                    'complemento' => $dirCli,
                ],
                'telefono' => $client->telefono ?: null,
                'correo' => $client->correo ?: null,
            ];

            $cuerpo = $invoice->items->map(fn ($item, $idx) => [
                'numItem' => (int) ($item->num_item ?: ($idx + 1)),
                'tipoItem' => (int) ($item->tipo_item ?: 1),
                'numeroDocumento' => $numDocRel ?: null,
                'cantidad' => (float) $item->cantidad,
                'codigo' => $item->codigo ?: ('ITEM-' . ($idx + 1)),
                'codTributo' => null,
                'uniMedida' => (int) ($item->uni_medida ?: 59),
                'descripcion' => $item->descripcion,
                'precioUni' => (float) $item->precio_uni,
                'montoDescu' => (float) $item->monto_descu,
                'ventaNoSuj' => round((float) $item->venta_no_suj, 2),
                'ventaExenta' => round((float) $item->venta_exenta, 2),
                'ventaGravada' => round((float) $item->venta_gravada, 2),
                'tributos' => ((float) $item->venta_gravada > 0) ? ['20'] : null,
            ])->values()->all();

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
                    'descuNoSuj' => 0.00,
                    'descuExenta' => 0.00,
                    'descuGravada' => 0.00,
                    'totalDescu' => round((float) $invoice->total_descu, 2),
                    'tributos' => $tributosResumen,
                    'subTotal' => round((float) $invoice->sub_total, 2),
                    'ivaPerci1' => 0.00,
                    'ivaRete1' => round((float) $invoice->iva_rete1, 2),
                    'reteRenta' => round((float) $invoice->rete_renta, 2),
                    'montoTotalOperacion' => round((float) $invoice->monto_total_operacion, 2),
                    'totalLetras' => $invoice->total_letras,
                    'condicionOperacion' => $condOp,
                ],
                'extension' => [
                    'nombEntrega' => null,
                    'docuEntrega' => null,
                    'nombRecibe' => null,
                    'docuRecibe' => null,
                    'observaciones' => $invoice->observaciones ?: null,
                ],
                'apendice' => null,
            ];
        }

        // --- DTE 03: Comprobante de Crédito Fiscal (fe-ccf-v3) ---
        if ($tipo === '03') {
            $receptor = [
                'nit' => preg_replace('/[^0-9]/', '', (string) $client->num_documento),
                'nrc' => preg_replace('/[^0-9]/', '', (string) ($client->nrc ?: '')),
                'nombre' => $client->nombre,
                'codActividad' => $client->cod_actividad ?: '46631',
                'descActividad' => $client->desc_actividad ?: 'Comercio al por mayor',
                'nombreComercial' => $client->nombre_comercial ?: null,
                'direccion' => [
                    'departamento' => $deptoCli,
                    'municipio' => $muniCli,
                    'complemento' => $dirCli,
                ],
                'telefono' => $client->telefono ?: null,
                'correo' => $client->correo ?: null,
            ];

            $cuerpo = $invoice->items->map(fn ($item, $idx) => [
                'numItem' => (int) ($item->num_item ?: ($idx + 1)),
                'tipoItem' => (int) ($item->tipo_item ?: 1),
                'numeroDocumento' => null,
                'cantidad' => (float) $item->cantidad,
                'codigo' => $item->codigo ?: ('ITEM-' . ($idx + 1)),
                'codTributo' => null,
                'uniMedida' => (int) ($item->uni_medida ?: 59),
                'descripcion' => $item->descripcion,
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
                    'ivaPerci1' => 0.00,
                    'ivaRete1' => round((float) $invoice->iva_rete1, 2),
                    'reteRenta' => round((float) $invoice->rete_renta, 2),
                    'montoTotalOperacion' => round((float) $invoice->monto_total_operacion, 2),
                    'totalNoGravado' => 0.00,
                    'totalPagar' => round((float) $invoice->total_pagar, 2),
                    'totalLetras' => $invoice->total_letras,
                    'saldoFavor' => 0.00,
                    'condicionOperacion' => $condOp,
                    'pagos' => [[
                        'codigo' => $invoice->forma_pago ?: '01',
                        'montoPago' => round((float) $invoice->total_pagar, 2),
                        'referencia' => null,
                        'plazo' => $condOp === 2 ? ($invoice->plazo ?: '01') : null,
                        'periodo' => $condOp === 2 ? (int) ($invoice->periodo ?: 30) : null,
                    ]],
                    'numPagoElectronico' => null,
                ],
                'extension' => [
                    'nombEntrega' => null,
                    'docuEntrega' => null,
                    'nombRecibe' => null,
                    'docuRecibe' => null,
                    'observaciones' => $invoice->observaciones ?: null,
                    'placaVehiculo' => null,
                ],
                'apendice' => null,
            ];
        }

        // --- DTE 01: Factura Consumidor Final (fe-fc-v1) ---
        $numDocRaw = trim((string) ($client->num_documento ?: ''));
        $tipoDocFc = $numDocRaw !== '' ? ($client->tipo_documento ?: '13') : null;
        if ($numDocRaw !== '') {
            $soloDig = preg_replace('/[^0-9]/', '', $numDocRaw);
            if ($tipoDocFc === '13' && strlen($soloDig) === 9) {
                $numDocFc = substr($soloDig, 0, 8) . '-' . substr($soloDig, 8, 1);
            } elseif ($tipoDocFc === '36') {
                $numDocFc = $soloDig;
            } else {
                $numDocFc = $numDocRaw;
            }
        } else {
            $numDocFc = null;
        }

        $receptor = [
            'tipoDocumento' => $tipoDocFc,
            'numDocumento' => $numDocFc,
            'nrc' => null,
            'nombre' => $client->nombre,
            'codActividad' => null,
            'descActividad' => null,
            'direccion' => [
                'departamento' => $deptoCli,
                'municipio' => $muniCli,
                'complemento' => $dirCli,
            ],
            'telefono' => $client->telefono ?: null,
            'correo' => $client->correo ?: null,
        ];

        $cuerpo = $invoice->items->map(fn ($item, $idx) => [
            'numItem' => (int) ($item->num_item ?: ($idx + 1)),
            'tipoItem' => (int) ($item->tipo_item ?: 2),
            'numeroDocumento' => null,
            'cantidad' => (float) $item->cantidad,
            'codigo' => $item->codigo ?: ('ITEM-' . ($idx + 1)),
            'codTributo' => null,
            'uniMedida' => (int) ($item->uni_medida ?: 59),
            'descripcion' => $item->descripcion,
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
                'ivaRete1' => round((float) $invoice->iva_rete1, 2),
                'reteRenta' => round((float) $invoice->rete_renta, 2),
                'montoTotalOperacion' => round((float) $invoice->monto_total_operacion, 2),
                'totalNoGravado' => 0.00,
                'totalPagar' => round((float) $invoice->total_pagar, 2),
                'totalLetras' => $invoice->total_letras,
                'totalIva' => round((float) $invoice->total_iva, 2),
                'saldoFavor' => 0.00,
                'condicionOperacion' => $condOp,
                'pagos' => [[
                    'codigo' => $invoice->forma_pago ?: '01',
                    'montoPago' => round((float) $invoice->total_pagar, 2),
                    'referencia' => null,
                    'plazo' => $condOp === 2 ? ($invoice->plazo ?: '01') : null,
                    'periodo' => $condOp === 2 ? (int) ($invoice->periodo ?: 30) : null,
                ]],
                'numPagoElectronico' => null,
            ],
            'extension' => [
                'nombEntrega' => null,
                'docuEntrega' => null,
                'nombRecibe' => null,
                'docuRecibe' => null,
                'observaciones' => $invoice->observaciones ?: null,
                'placaVehiculo' => null,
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

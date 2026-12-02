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

    /**
     * Construye el JSON DTE conforme a la estructura oficial del Ministerio de Hacienda de El Salvador.
     */
    public static function construirJsonDte(Invoice $invoice, ?IssuerSetting $issuer = null): array
    {
        $invoice->loadMissing(['client', 'items']);
        $issuer ??= IssuerSetting::current();
        $meta = ElSalvadorCatalogs::tiposDte()[$invoice->tipo_dte] ?? ['version' => 1];

        $identificacion = [
            'version' => $meta['version'],
            'ambiente' => $invoice->ambiente,
            'tipoDte' => $invoice->tipo_dte,
            'numeroControl' => $invoice->numero_control,
            'codigoGeneracion' => $invoice->codigo_generacion,
            'tipoModelo' => (int) $invoice->tipo_modelo,
            'tipoOperacion' => (int) $invoice->tipo_operacion,
            'tipoContingencia' => null,
            'motivoContin' => null,
            'fecEmi' => $invoice->fec_emi->format('Y-m-d'),
            'horEmi' => substr((string) $invoice->hor_emi, 0, 8),
            'tipoMoneda' => $invoice->tipo_moneda,
        ];

        $emisor = [
            'nit' => preg_replace('/[^0-9]/', '', (string) $issuer->nit),
            'nrc' => preg_replace('/[^0-9]/', '', (string) $issuer->nrc),
            'nombre' => $issuer->nombre,
            'codActividad' => $issuer->cod_actividad,
            'descActividad' => $issuer->desc_actividad,
            'nombreComercial' => $issuer->nombre_comercial ?: $issuer->nombre,
            'tipoEstablecimiento' => $issuer->tipo_establecimiento,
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
        $receptor = [
            'tipoDocumento' => $client->tipo_documento,
            'numDocumento' => $client->num_documento,
            'nrc' => $client->nrc ?: null,
            'nombre' => $client->nombre,
            'nombreComercial' => $client->nombre_comercial ?: null,
            'codActividad' => $client->cod_actividad ?: null,
            'descActividad' => $client->desc_actividad ?: null,
            'direccion' => [
                'departamento' => $client->departamento,
                'municipio' => $client->municipio,
                'complemento' => $client->complemento_direccion ?: 'El Salvador',
            ],
            'telefono' => $client->telefono ?: null,
            'correo' => $client->correo ?: null,
        ];

        $cuerpoDocumento = $invoice->items->map(function ($item) use ($invoice) {
            $base = [
                'numItem' => (int) $item->num_item,
                'tipoItem' => (int) $item->tipo_item,
                'cantidad' => (float) $item->cantidad,
                'codigo' => $item->codigo ?: null,
                'uniMedida' => (int) $item->uni_medida,
                'descripcion' => $item->descripcion,
                'precioUni' => (float) $item->precio_uni,
                'montoDescu' => (float) $item->monto_descu,
            ];

            if ($invoice->tipo_dte === '14') {
                $base['compra'] = (float) $item->venta_gravada;
            } else {
                $base['ventaNoSuj'] = (float) $item->venta_no_suj;
                $base['ventaExenta'] = (float) $item->venta_exenta;
                $base['ventaGravada'] = (float) $item->venta_gravada;
                $base['tributos'] = ($invoice->tipo_dte === '03' || $invoice->tipo_dte === '05') && $item->venta_gravada > 0 ? ['20'] : null;
                if ($invoice->tipo_dte === '01') {
                    $base['ivaItem'] = (float) $item->iva_item;
                }
            }

            return $base;
        })->values()->all();

        $resumen = [
            'totalNoSuj' => (float) $invoice->total_no_suj,
            'totalExenta' => (float) $invoice->total_exenta,
            'totalGravada' => (float) $invoice->total_gravada,
            'subTotalVentas' => (float) $invoice->sub_total_ventas,
            'descuNoSuj' => (float) $invoice->descu_no_suj,
            'descuExenta' => (float) $invoice->descu_exenta,
            'descuGravada' => (float) $invoice->descu_gravada,
            'totalDescu' => (float) $invoice->total_descu,
            'subTotal' => (float) $invoice->sub_total,
            'ivaRete1' => (float) $invoice->iva_rete1,
            'reteRenta' => (float) $invoice->rete_renta,
            'montoTotalOperacion' => (float) $invoice->monto_total_operacion,
            'totalPagar' => (float) $invoice->total_pagar,
            'totalLetras' => $invoice->total_letras,
            'totalIva' => (float) $invoice->total_iva,
            'condicionOperacion' => (int) $invoice->condicion_operacion,
            'pagos' => [
                [
                    'codigo' => $invoice->forma_pago,
                    'montoPago' => (float) $invoice->total_pagar,
                    'referencia' => null,
                    'plazo' => $invoice->plazo,
                    'periodo' => $invoice->periodo,
                ],
            ],
        ];

        return [
            'identificacion' => $identificacion,
            'documentoRelacionado' => $invoice->doc_relacionado_numero ? [[
                'tipoDocumento' => $invoice->doc_relacionado_tipo,
                'tipoGeneracion' => 2,
                'numeroDocumento' => $invoice->doc_relacionado_numero,
                'fechaEmision' => $invoice->doc_relacionado_fecha?->format('Y-m-d'),
            ]] : null,
            'emisor' => $emisor,
            $invoice->tipo_dte === '14' ? 'sujetoExcluido' : 'receptor' => $receptor,
            'cuerpoDocumento' => $cuerpoDocumento,
            'resumen' => $resumen,
            'extension' => [
                'observaciones' => $invoice->observaciones,
            ],
            'selloRecibido' => $invoice->sello_recibido,
        ];
    }
}

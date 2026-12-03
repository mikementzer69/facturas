<?php

namespace App\Services\Mh;

use App\Models\Invoice;
use App\Models\IssuerSetting;
use App\Services\DteService;
use App\Services\ElSalvadorCatalogs;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MhTransmissionService
{
    public function __construct(
        protected FirmadorService $firmador,
        protected MhAuthService $authService
    ) {}

    /**
     * Construye el JSON oficial MH, lo firma en RS512 con el .crt del emisor
     * y lo transmite a /fesv/recepciondte del Ministerio de Hacienda.
     */
    public function firmarYTransmitir(Invoice $invoice, ?IssuerSetting $issuer = null): array
    {
        $issuer ??= IssuerSetting::current();
        $dteJson = DteService::construirJsonDteParaFirma($invoice, $issuer);
        $jwsFirmado = $this->firmador->firmarDocumento($issuer, $dteJson);

        $invoice->update([
            'dte_json' => json_encode($dteJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'jws_firmado' => $jwsFirmado,
        ]);

        return $this->transmitirDte($issuer, $invoice, $jwsFirmado);
    }

    public function transmitirDte(IssuerSetting $issuer, Invoice $invoice, string $jwsFirmado, int $reintento = 0): array
    {
        $token = $this->authService->getAuthToken($issuer);
        $ambiente = (string) ($invoice->ambiente ?: $issuer->ambiente ?: '00');
        $esProduccion = ($ambiente === '01');
        $endpoint = $this->authService->getBaseUrl($ambiente) . '/fesv/recepciondte';

        $meta = ElSalvadorCatalogs::tiposDte()[$invoice->tipo_dte] ?? ['version' => 1];

        $payload = [
            'ambiente' => $ambiente,
            'idEnvio' => (int) $invoice->id,
            'version' => (int) $meta['version'],
            'tipoDte' => $invoice->tipo_dte,
            'documento' => $jwsFirmado,
            'codigoGeneracion' => strtoupper($invoice->codigo_generacion),
        ];

        try {
            $response = Http::timeout(10)
                ->withOptions(['verify' => $esProduccion])
                ->withHeaders([
                    'Authorization' => $token,
                    'User-Agent' => 'FacturadorSV/2.0',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, $payload);

            // Si el token expiró (HTTP 401), renovar inmediatamente y reintentar 1 vez
            if ($response->status() === 401 && $reintento === 0) {
                Log::warning("MhTransmissionService: HTTP 401 en {$invoice->codigo_generacion}. Renovando token...");
                $this->authService->getAuthToken($issuer, true);

                return $this->transmitirDte($issuer, $invoice, $jwsFirmado, 1);
            }

            $data = $response->json();
            if (! is_array($data)) {
                $data = [
                    'estado' => 'RECHAZADO',
                    'statusCode' => $response->status(),
                    'descripcionMsg' => "Respuesta inesperada de Hacienda (HTTP {$response->status()})",
                    'observaciones' => [mb_substr($response->body(), 0, 500)],
                ];
            }

            return $this->procesarRespuestaHacienda($invoice, $data);
        } catch (ConnectionException $e) {
            Log::warning("MhTransmissionService: Timeout/red transmitiendo {$invoice->codigo_generacion}: " . $e->getMessage());

            if ($reintento < 1) {
                $consulta = $this->consultarEstadoDte($invoice, $issuer);
                if (! empty($consulta['selloRecibido'])) {
                    return $this->procesarRespuestaHacienda($invoice, $consulta);
                }

                return $this->transmitirDte($issuer, $invoice, $jwsFirmado, $reintento + 1);
            }

            $invoice->update([
                'estado_mh' => 'CONTINGENCIA',
                'respuesta_mh' => [
                    'estado' => 'CONTINGENCIA',
                    'descripcionMsg' => 'No hubo respuesta del servidor de Hacienda tras reintento.',
                    'observaciones' => [$e->getMessage()],
                ],
            ]);

            return [
                'ok' => false,
                'estado' => 'CONTINGENCIA',
                'descripcionMsg' => 'No hubo respuesta de Hacienda. El comprobante quedó guardado para reintentar.',
                'observaciones' => [$e->getMessage()],
            ];
        }
    }

    /**
     * Consulta el estado de un DTE directamente en Hacienda (/fesv/recepcion/consultadte).
     */
    public function consultarEstadoDte(Invoice $invoice, ?IssuerSetting $issuer = null): ?array
    {
        $issuer ??= IssuerSetting::current();
        $token = $this->authService->getAuthToken($issuer);
        $ambiente = (string) ($invoice->ambiente ?: $issuer->ambiente ?: '00');
        $esProduccion = ($ambiente === '01');
        $endpoint = $this->authService->getBaseUrl($ambiente) . '/fesv/recepcion/consultadte';

        try {
            $response = Http::timeout(10)
                ->withOptions(['verify' => $esProduccion])
                ->withHeaders([
                    'Authorization' => $token,
                    'User-Agent' => 'FacturadorSV/2.0',
                    'Accept' => 'application/json',
                ])
                ->post($endpoint, [
                    'nitEmisor' => preg_replace('/[^0-9]/', '', (string) $issuer->nit),
                    'tdte' => $invoice->tipo_dte,
                    'codigoGeneracion' => strtoupper($invoice->codigo_generacion),
                ]);

            $data = $response->json();
            if (is_array($data) && ! empty($data['selloRecibido'])) {
                $this->procesarRespuestaHacienda($invoice, $data);
            }

            return is_array($data) ? $data : null;
        } catch (\Throwable $e) {
            Log::warning("MhTransmissionService: Error consultando DTE {$invoice->codigo_generacion}: " . $e->getMessage());

            return null;
        }
    }

    protected function procesarRespuestaHacienda(Invoice $invoice, array $data): array
    {
        $estado = strtoupper((string) ($data['estado'] ?? 'RECHAZADO'));
        $sello = $data['selloRecibido'] ?? null;
        $fhProcesamiento = $data['fhProcesamiento'] ?? now()->format('d/m/Y H:i:s');
        $observaciones = is_array($data['observaciones'] ?? null) ? $data['observaciones'] : [];
        $esProcesado = ($estado === 'PROCESADO');

        $updateData = [
            'estado_mh' => $esProcesado ? 'PROCESADO' : 'RECHAZADO',
            'sello_recibido' => $sello ?: $invoice->sello_recibido,
            'fh_procesamiento' => $fhProcesamiento,
            'observaciones_mh' => $observaciones,
            'respuesta_mh' => $data,
        ];

        if ($esProcesado && ! in_array($invoice->estado, ['Pagado', 'Anulado'], true)) {
            $updateData['estado'] = 'Transmitido';
        }

        $invoice->update($updateData);

        return [
            'ok' => $esProcesado,
            'estado' => $estado,
            'selloRecibido' => $sello,
            'fhProcesamiento' => $fhProcesamiento,
            'descripcionMsg' => $data['descripcionMsg'] ?? ($esProcesado ? 'RECIBIDO POR HACIENDA' : 'RECHAZADO POR HACIENDA'),
            'codigoMsg' => $data['codigoMsg'] ?? null,
            'observaciones' => $observaciones,
        ];
    }
}

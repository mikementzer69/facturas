<?php

namespace App\Services\Mh;

use App\Models\IssuerSetting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MhAuthService
{
    public function getBaseUrl(string $ambiente): string
    {
        return $ambiente === '01'
            ? 'https://api.dtes.mh.gob.sv'
            : 'https://apitest.dtes.mh.gob.sv';
    }

    /**
     * Obtiene el token Bearer vigente de Hacienda (con caché de 23 horas en BD).
     */
    public function getAuthToken(IssuerSetting $issuer, bool $forceRefresh = false): string
    {
        $ambiente = (string) ($issuer->ambiente ?: '00');
        $esProduccion = ($ambiente === '01');

        if (! $forceRefresh && $issuer->token_cache && $issuer->token_expires_at) {
            if ($issuer->token_expires_at->isAfter(Carbon::now()->addHour())) {
                return $issuer->token_cache;
            }
        }

        $resultado = $this->probarAutenticacionReal($issuer);
        if (! $resultado['ok']) {
            throw new \RuntimeException($resultado['mensaje']);
        }

        $issuer->refresh();

        return (string) $issuer->token_cache;
    }

    /**
     * Prueba la autenticación REAL contra el API de Hacienda (/seguridad/auth)
     * SIN emitir ningún DTE.
     */
    public function probarAutenticacionReal(IssuerSetting $issuer): array
    {
        $ambiente = (string) ($issuer->ambiente ?: '00');
        $esProduccion = ($ambiente === '01');
        $url = $this->getBaseUrl($ambiente) . '/seguridad/auth';

        if (empty($issuer->mh_user) || empty($issuer->mh_password)) {
            return [
                'ok' => false,
                'ambiente' => $ambiente,
                'url' => $url,
                'mensaje' => 'Faltan las credenciales API de Hacienda (Usuario API MH o Contraseña API Hacienda). Guárdalas primero.',
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withOptions(['verify' => $esProduccion])
                ->withHeaders(['User-Agent' => 'FacturadorSV/2.0'])
                ->asForm()
                ->post($url, [
                    'user' => preg_replace('/[^0-9]/', '', (string) $issuer->mh_user),
                    'pwd' => (string) $issuer->mh_password,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && ($data['status'] ?? '') === 'OK' && ! empty($data['body']['token'])) {
                $rawToken = (string) $data['body']['token'];
                $token = str_starts_with($rawToken, 'Bearer ') ? $rawToken : 'Bearer ' . $rawToken;
                $expira = Carbon::now()->addHours(23);

                $issuer->update([
                    'token_cache' => $token,
                    'token_expires_at' => $expira,
                ]);

                return [
                    'ok' => true,
                    'ambiente' => $ambiente,
                    'url' => $url,
                    'token_valido_hasta' => $expira->format('d/m/Y H:i'),
                    'mensaje' => 'Autenticación REAL exitosa contra Hacienda (' . ($esProduccion ? 'Producción 01' : 'Pruebas 00') . '). Token renovado.',
                ];
            }

            $detalle = $data['body']['descripcionMsg']
                ?? $data['message']
                ?? ($response->body() ? mb_substr($response->body(), 0, 250) : "HTTP {$response->status()}");

            Log::warning("MhAuthService: Autenticación rechazada para NIT {$issuer->nit}", ['status' => $response->status(), 'body' => $data]);

            return [
                'ok' => false,
                'ambiente' => $ambiente,
                'url' => $url,
                'mensaje' => 'Hacienda rechazó la autenticación: ' . $detalle,
            ];
        } catch (\Throwable $e) {
            Log::error("MhAuthService: Error conectando con {$url}: " . $e->getMessage());

            return [
                'ok' => false,
                'ambiente' => $ambiente,
                'url' => $url,
                'mensaje' => 'No fue posible conectar con Hacienda: ' . $e->getMessage(),
            ];
        }
    }
}

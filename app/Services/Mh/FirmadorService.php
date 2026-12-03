<?php

namespace App\Services\Mh;

use App\Models\IssuerSetting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FirmadorService
{
    /**
     * Resuelve la ruta física en disco del archivo .crt del emisor.
     */
    public function resolverRutaCertificado(IssuerSetting $issuer): ?string
    {
        $nitLimpio = preg_replace('/[^0-9]/', '', (string) $issuer->nit);

        $posiblesRutas = array_filter([
            $issuer->certificado_path ? Storage::disk('local')->path($issuer->certificado_path) : null,
            $issuer->certificado_path ? storage_path('app/' . ltrim($issuer->certificado_path, '/\\')) : null,
            $issuer->certificado_path ? storage_path('app/private/' . ltrim($issuer->certificado_path, '/\\')) : null,
            $issuer->certificado_path,
            $nitLimpio ? storage_path("app/private/certificates/{$nitLimpio}.crt") : null,
            $nitLimpio ? storage_path("app/certificates/{$nitLimpio}.crt") : null,
        ]);

        foreach ($posiblesRutas as $ruta) {
            if (is_string($ruta) && is_file($ruta)) {
                return $ruta;
            }
        }

        return null;
    }

    /**
     * Firma el DTE directamente en PHP leyendo el archivo XML .crt emitido por el Ministerio de Hacienda.
     * Genera JWS RS512 (SHA512withRSA sobre PKCS#8), compatible 100% con Hacienda El Salvador.
     */
    public function firmarDocumento(IssuerSetting $issuer, array $dteJson): string
    {
        $crtFile = $this->resolverRutaCertificado($issuer);

        if (! $crtFile) {
            throw new \RuntimeException(
                'No se encontró el archivo de certificado (.crt) del emisor. Súbelo en Configuración Emisor.'
            );
        }

        $xml = @simplexml_load_file($crtFile);
        if (! $xml || empty($xml->privateKey->encodied)) {
            throw new \RuntimeException(
                'El archivo .crt no tiene una estructura XML CertificadoMH válida (<privateKey><encodied>).'
            );
        }

        $passwordPri = (string) ($issuer->certificado_password ?? '');
        $hashEsperado = trim((string) ($xml->privateKey->clave ?? ''));

        if ($hashEsperado !== '') {
            if ($passwordPri === '') {
                throw new \RuntimeException(
                    'El certificado requiere contraseña privada (passwordPri). Configúrala en Configuración Emisor.'
                );
            }

            $hashProvisto = hash('sha512', $passwordPri);
            if (! hash_equals(strtolower($hashEsperado), strtolower($hashProvisto))) {
                throw new \RuntimeException(
                    'La contraseña privada (passwordPri) no coincide con el certificado .crt cargado.'
                );
            }
        }

        $privB64 = preg_replace('/\s+/', '', (string) $xml->privateKey->encodied);
        $pem = "-----BEGIN PRIVATE KEY-----\n" . chunk_split($privB64, 64, "\n") . "-----END PRIVATE KEY-----\n";
        $privateKey = openssl_pkey_get_private($pem);

        if (! $privateKey) {
            Log::error("FirmadorService: No se pudo cargar la llave privada RSA PKCS#8 desde {$crtFile}.");
            throw new \RuntimeException('No se pudo cargar la llave privada RSA PKCS#8 del certificado .crt.');
        }

        $headerEncoded = $this->base64UrlEncode(json_encode(['alg' => 'RS512']));
        $payloadJson = json_encode($dteJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $payloadEncoded = $this->base64UrlEncode($payloadJson);

        $signingInput = $headerEncoded . '.' . $payloadEncoded;
        $signature = '';

        if (! openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA512)) {
            throw new \RuntimeException('Falló la firma criptográfica RS512 con OpenSSL.');
        }

        return $signingInput . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * Verifica localmente el archivo .crt, el hash SHA-512 de passwordPri y una firma RS512 de prueba
     * sin transmitir ningún documento a Hacienda.
     */
    public function verificarCertificado(IssuerSetting $issuer): array
    {
        $crtFile = $this->resolverRutaCertificado($issuer);

        if (! $crtFile) {
            return [
                'ok' => false,
                'archivo' => null,
                'nit_crt' => null,
                'firma_ok' => false,
                'mensaje' => 'No se encontró el archivo .crt en disco. Súbelo en la sección 3 de Configuración Emisor y guarda primero.',
            ];
        }

        try {
            $xml = @simplexml_load_file($crtFile);
            if (! $xml || empty($xml->privateKey->encodied)) {
                return [
                    'ok' => false,
                    'archivo' => basename($crtFile),
                    'nit_crt' => null,
                    'firma_ok' => false,
                    'mensaje' => 'El archivo .crt existe pero no tiene estructura XML CertificadoMH válida (<privateKey><encodied>).',
                ];
            }

            $nitCrt = trim((string) ($xml->nit ?? '')) ?: null;
            $passwordPri = (string) ($issuer->certificado_password ?? '');
            $hashEsperado = trim((string) ($xml->privateKey->clave ?? ''));

            if ($hashEsperado !== '') {
                if ($passwordPri === '') {
                    return [
                        'ok' => false,
                        'archivo' => basename($crtFile),
                        'nit_crt' => $nitCrt,
                        'firma_ok' => false,
                        'mensaje' => 'El certificado exige contraseña privada (passwordPri), pero aún no está configurada.',
                    ];
                }

                $hashProvisto = hash('sha512', $passwordPri);
                if (! hash_equals(strtolower($hashEsperado), strtolower($hashProvisto))) {
                    return [
                        'ok' => false,
                        'archivo' => basename($crtFile),
                        'nit_crt' => $nitCrt,
                        'firma_ok' => false,
                        'mensaje' => 'La contraseña privada (passwordPri) NO coincide con el certificado .crt cargado.',
                    ];
                }
            }

            $privB64 = preg_replace('/\s+/', '', (string) $xml->privateKey->encodied);
            $pemPriv = "-----BEGIN PRIVATE KEY-----\n" . chunk_split($privB64, 64, "\n") . "-----END PRIVATE KEY-----\n";
            $privateKey = openssl_pkey_get_private($pemPriv);

            if (! $privateKey) {
                return [
                    'ok' => false,
                    'archivo' => basename($crtFile),
                    'nit_crt' => $nitCrt,
                    'firma_ok' => false,
                    'mensaje' => 'No se pudo cargar la llave privada RSA PKCS#8 del archivo .crt.',
                ];
            }

            $datosPrueba = 'VERIFICACION_DTE_' . $issuer->nit . '_' . time();
            $firma = '';
            if (! openssl_sign($datosPrueba, $firma, $privateKey, OPENSSL_ALGO_SHA512)) {
                return [
                    'ok' => false,
                    'archivo' => basename($crtFile),
                    'nit_crt' => $nitCrt,
                    'firma_ok' => false,
                    'mensaje' => 'Falló la prueba de firma RS512 con OpenSSL.',
                ];
            }

            if (! empty($xml->publicKey->encodied)) {
                $pubB64 = preg_replace('/\s+/', '', (string) $xml->publicKey->encodied);
                $pemPub = "-----BEGIN PUBLIC KEY-----\n" . chunk_split($pubB64, 64, "\n") . "-----END PUBLIC KEY-----\n";
                $publicKey = openssl_pkey_get_public($pemPub);
                if ($publicKey && openssl_verify($datosPrueba, $firma, $publicKey, OPENSSL_ALGO_SHA512) !== 1) {
                    return [
                        'ok' => false,
                        'archivo' => basename($crtFile),
                        'nit_crt' => $nitCrt,
                        'firma_ok' => false,
                        'mensaje' => 'La firma RS512 generada no pudo verificarse con la llave pública del .crt.',
                    ];
                }
            }

            $nitEmisor = preg_replace('/[^0-9]/', '', (string) $issuer->nit);
            $avisoNit = ($nitCrt && preg_replace('/[^0-9]/', '', $nitCrt) !== $nitEmisor)
                ? " Atención: el NIT del certificado ({$nitCrt}) difiere del NIT configurado ({$nitEmisor})."
                : '';

            return [
                'ok' => ($avisoNit === ''),
                'archivo' => basename($crtFile),
                'nit_crt' => $nitCrt,
                'firma_ok' => true,
                'mensaje' => 'Certificado .crt, contraseña privada (passwordPri) y firma RS512 verificados correctamente.' . $avisoNit,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'archivo' => basename($crtFile),
                'nit_crt' => null,
                'firma_ok' => false,
                'mensaje' => 'Error al leer el certificado .crt: ' . $e->getMessage(),
            ];
        }
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

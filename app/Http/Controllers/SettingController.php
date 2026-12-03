<?php

namespace App\Http\Controllers;

use App\Models\IssuerSetting;
use App\Services\ElSalvadorCatalogs;
use App\Services\Mh\FirmadorService;
use App\Services\Mh\MhAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'issuer' => IssuerSetting::current(),
            'tiposEstablecimiento' => ElSalvadorCatalogs::tiposEstablecimiento(),
            'departamentos' => ElSalvadorCatalogs::departamentos(),
            'municipios' => ElSalvadorCatalogs::municipios(),
            'territorioV2' => \App\Services\CatalogoTerritorialV2::paraFrontend(),
            'actividades' => ElSalvadorCatalogs::actividadesEconomicas(),
            'ambientes' => [
                '00' => '00 — Pruebas (apitest.dtes.mh.gob.sv)',
                '01' => '01 — Producción (api.dtes.mh.gob.sv)',
            ],
            'smtpEncryptions' => [
                'tls' => 'TLS (STARTTLS — Puerto 587)',
                'ssl' => 'SSL / SMTPS — Puerto 465',
                'none' => 'Sin cifrado',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nit' => ['required', 'string', 'max:20'],
            'nrc' => ['nullable', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:250'],
            'nombre_comercial' => ['nullable', 'string', 'max:150'],
            'cod_actividad' => ['required', 'string', 'max:10'],
            'desc_actividad' => ['required', 'string', 'max:150'],
            'tipo_establecimiento' => ['required', 'string', 'in:' . implode(',', array_keys(ElSalvadorCatalogs::tiposEstablecimiento()))],
            'departamento' => ['required', 'string', 'in:' . implode(',', array_keys(ElSalvadorCatalogs::departamentos()))],
            'municipio' => ['required', 'string', 'max:4'],
            'distrito' => ['nullable', 'string', 'max:4'],
            'complemento_direccion' => ['required', 'string', 'max:200'],
            'telefono' => ['required', 'string', 'max:30'],
            'correo' => ['required', 'email', 'max:100'],
            'cod_estable' => ['required', 'string', 'size:4'],
            'cod_punto_venta' => ['required', 'string', 'size:4'],
            'cod_estable_mh' => ['nullable', 'string', 'size:4'],
            'cod_punto_venta_mh' => ['nullable', 'string', 'size:4'],
            'ambiente' => ['required', 'in:00,01'],
            'mh_user' => ['nullable', 'string', 'max:30'],
            'mh_password' => ['nullable', 'string', 'max:255'],
            'certificado_file' => ['nullable', 'file', 'max:2048'],
            'certificado_password' => ['nullable', 'string', 'max:255'],
            'smtp_host' => ['nullable', 'string', 'max:150'],
            'smtp_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'smtp_encryption' => ['nullable', 'in:tls,ssl,none'],
            'smtp_username' => ['nullable', 'string', 'max:150'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_from_address' => ['nullable', 'email', 'max:150'],
            'smtp_from_name' => ['nullable', 'string', 'max:150'],
        ], [
            'cod_estable.size' => 'El Cód. Establecimiento Local debe tener 4 caracteres (ej. M001).',
            'cod_punto_venta.size' => 'El Cód. Punto Venta Local debe tener 4 caracteres (ej. P001).',
            'cod_estable_mh.size' => 'El Cód. Establecimiento MH debe tener 4 caracteres o dejarse vacío.',
            'cod_punto_venta_mh.size' => 'El Cód. Punto Venta MH debe tener 4 caracteres o dejarse vacío.',
        ]);

        $issuer = IssuerSetting::current();

        $data['cod_estable'] = strtoupper($data['cod_estable']);
        $data['cod_punto_venta'] = strtoupper($data['cod_punto_venta']);
        $data['cod_estable_mh'] = ! empty($data['cod_estable_mh']) ? strtoupper($data['cod_estable_mh']) : null;
        $data['cod_punto_venta_mh'] = ! empty($data['cod_punto_venta_mh']) ? strtoupper($data['cod_punto_venta_mh']) : null;
        $data['mh_user'] = ! empty($data['mh_user']) ? preg_replace('/[^0-9]/', '', $data['mh_user']) : null;

        // Mantener contraseñas encriptadas existentes si se dejan vacías
        foreach (['mh_password', 'certificado_password', 'smtp_password'] as $secretField) {
            if (empty($data[$secretField])) {
                unset($data[$secretField]);
            }
        }

        // Subida privada del Certificado Digital (.crt XML de Hacienda) en storage/app/certificates/{NIT}.crt
        unset($data['certificado_file']);
        if ($request->hasFile('certificado_file')) {
            $file = $request->file('certificado_file');
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, ['crt', 'xml', 'cer', 'pem'], true)) {
                return back()
                    ->withErrors(['certificado_file' => 'El certificado debe ser un archivo .crt (XML de Hacienda).'])
                    ->withInput();
            }

            $nitLimpio = preg_replace('/[^0-9]/', '', $data['nit']) ?: 'emisor';
            $filename = $nitLimpio . '.' . ($ext ?: 'crt');
            Storage::disk('local')->putFileAs('certificates', $file, $filename);
            $data['certificado_path'] = 'certificates/' . $filename;
        }

        $issuer->update($data);

        return back()->with('success', 'Configuración del emisor, credenciales MH y SMTP guardadas correctamente.');
    }

    public function testMh(FirmadorService $firmador, MhAuthService $authService): RedirectResponse
    {
        $issuer = IssuerSetting::current();

        $certificado = $firmador->verificarCertificado($issuer);
        $autenticacion = $authService->probarAutenticacionReal($issuer);

        $todoOk = ($certificado['ok'] ?? false) && ($autenticacion['ok'] ?? false);

        return back()->with('mh_test_result', [
            'ok' => $todoOk,
            'certificado' => $certificado,
            'autenticacion' => $autenticacion,
            'probado_en' => now()->format('d/m/Y H:i:s'),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        $user = $request->user();
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'La contraseña actual es incorrecta.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }
}

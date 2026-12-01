<?php

namespace App\Http\Controllers;

use App\Models\IssuerSetting;
use App\Services\ElSalvadorCatalogs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
            'actividades' => ElSalvadorCatalogs::actividadesFrecuentes(),
            'ambientes' => ElSalvadorCatalogs::ambientes(),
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
            'complemento_direccion' => ['required', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:100'],
            'cod_estable_mh' => ['required', 'string', 'size:4'],
            'cod_punto_venta_mh' => ['required', 'string', 'size:4'],
            'ambiente' => ['required', 'in:00,01'],
        ]);

        $data['cod_estable_mh'] = strtoupper($data['cod_estable_mh']);
        $data['cod_punto_venta_mh'] = strtoupper($data['cod_punto_venta_mh']);

        IssuerSetting::current()->update($data);

        return back()->with('success', 'Datos del emisor guardados correctamente.');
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

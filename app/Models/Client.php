<?php

namespace App\Models;

use App\Services\ElSalvadorCatalogs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = [
        'tipo_documento',
        'num_documento',
        'nrc',
        'nombre',
        'nombre_comercial',
        'cod_actividad',
        'desc_actividad',
        'departamento',
        'municipio',
        'distrito',
        'complemento_direccion',
        'telefono',
        'correo',
        'notas',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getTipoDocumentoNombreAttribute(): string
    {
        return ElSalvadorCatalogs::tiposDocumento()[$this->tipo_documento] ?? $this->tipo_documento;
    }

    public function getDireccionCompletaAttribute(): string
    {
        $res = \App\Services\CatalogoTerritorialV2::resolverDireccion(
            $this->departamento,
            $this->municipio,
            $this->distrito,
            $this->complemento_direccion
        );

        $partes = array_filter([
            $this->complemento_direccion,
            \App\Services\CatalogoTerritorialV2::nombreDistrito($res['departamento'], $res['municipio'], $res['distrito']),
            \App\Services\CatalogoTerritorialV2::nombreMunicipio($res['departamento'], $res['municipio']),
            \App\Services\CatalogoTerritorialV2::nombreDepartamento($res['departamento']),
        ]);

        return implode(', ', $partes);
    }
}

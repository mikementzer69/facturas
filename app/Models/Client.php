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
        $partes = array_filter([
            $this->complemento_direccion,
            ElSalvadorCatalogs::nombreMunicipio($this->departamento, $this->municipio),
            ElSalvadorCatalogs::nombreDepartamento($this->departamento),
        ]);

        return implode(', ', $partes);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IssuerSetting extends Model
{
    protected $fillable = [
        'nit',
        'nrc',
        'nombre',
        'nombre_comercial',
        'cod_actividad',
        'desc_actividad',
        'tipo_establecimiento',
        'departamento',
        'municipio',
        'complemento_direccion',
        'telefono',
        'correo',
        'cod_estable_mh',
        'cod_punto_venta_mh',
        'ambiente',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            [
                'nit' => '0614-000000-000-0',
                'nrc' => '000000-0',
                'nombre' => 'Mi Nombre o Razón Social',
                'nombre_comercial' => 'Facturación Personal SV',
                'cod_actividad' => '62010',
                'desc_actividad' => 'Programación informática',
                'tipo_establecimiento' => '02',
                'departamento' => '06',
                'municipio' => '14',
                'complemento_direccion' => 'San Salvador, El Salvador',
                'telefono' => '2200-0000',
                'correo' => 'admin@facturas.sv',
                'cod_estable_mh' => 'M001',
                'cod_punto_venta_mh' => 'P001',
                'ambiente' => '00',
            ]
        );
    }
}

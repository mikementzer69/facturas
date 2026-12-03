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
        'distrito',
        'complemento_direccion',
        'telefono',
        'correo',
        'cod_estable',
        'cod_punto_venta',
        'cod_estable_mh',
        'cod_punto_venta_mh',
        'ambiente',
        'mh_user',
        'mh_password',
        'token_cache',
        'token_expires_at',
        'certificado_path',
        'certificado_password',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
        'smtp_from_address',
        'smtp_from_name',
    ];

    protected $hidden = [
        'mh_password',
        'token_cache',
        'certificado_password',
        'smtp_password',
    ];

    protected function casts(): array
    {
        return [
            'mh_password' => 'encrypted',
            'certificado_password' => 'encrypted',
            'smtp_password' => 'encrypted',
            'smtp_port' => 'integer',
            'token_expires_at' => 'datetime',
        ];
    }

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
                'desc_actividad' => 'Programación Informática',
                'tipo_establecimiento' => '02',
                'departamento' => '06',
                'municipio' => '14',
                'complemento_direccion' => 'San Salvador, El Salvador',
                'telefono' => '2200-0000',
                'correo' => 'admin@facturas.sv',
                'cod_estable' => 'M001',
                'cod_punto_venta' => 'P001',
                'cod_estable_mh' => null,
                'cod_punto_venta_mh' => null,
                'ambiente' => '00',
            ]
        );
    }

    public function getCertificadoFilenameAttribute(): ?string
    {
        return $this->certificado_path ? basename($this->certificado_path) : null;
    }
}

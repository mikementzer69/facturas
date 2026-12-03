<?php

namespace App\Services;

class ElSalvadorCatalogs
{
    public const IVA_RATE = 0.13;
    public const RENTA_FSE_RATE = 0.10;
    public const IVA_RETENCION_RATE = 0.01;

    public static function tiposDte(): array
    {
        return [
            '01' => [
                'codigo' => '01',
                'nombre' => 'Factura',
                'nombre_largo' => 'Factura Electrónica (Consumidor Final)',
                'version' => 2,
                'iva_incluido' => true,
            ],
            '03' => [
                'codigo' => '03',
                'nombre' => 'Comprobante de Crédito Fiscal',
                'nombre_largo' => 'Comprobante de Crédito Fiscal (CCF)',
                'version' => 4,
                'iva_incluido' => false,
            ],
            '05' => [
                'codigo' => '05',
                'nombre' => 'Nota de Crédito',
                'nombre_largo' => 'Nota de Crédito Electrónica',
                'version' => 4,
                'iva_incluido' => false,
            ],
            '14' => [
                'codigo' => '14',
                'nombre' => 'Factura de Sujeto Excluido',
                'nombre_largo' => 'Factura de Sujeto Excluido (FSE)',
                'version' => 2,
                'iva_incluido' => false,
            ],
        ];
    }

    public static function tiposDocumento(): array
    {
        return [
            '13' => 'DUI',
            '36' => 'NIT',
            '02' => 'Carnet de Residente',
            '03' => 'Pasaporte',
            '37' => 'Otro',
        ];
    }

    public static function tiposEstablecimiento(): array
    {
        return [
            '02' => 'Casa Matriz',
            '01' => 'Sucursal / Agencia',
            '04' => 'Bodega',
            '07' => 'Patio',
        ];
    }

    public static function tiposItem(): array
    {
        return [
            1 => 'Bienes',
            2 => 'Servicios',
            3 => 'Ambos (Bienes y Servicios)',
        ];
    }

    public static function unidadesMedida(): array
    {
        return [
            '59' => 'Unidad',
            '99' => 'Otra',
            '58' => 'Docena',
            '57' => 'Ciento',
            '36' => 'Libra',
            '34' => 'Kilogramo',
            '23' => 'Litro',
            '13' => 'Metro',
            '15' => 'Metro cuadrado',
        ];
    }

    public static function condicionesOperacion(): array
    {
        return [
            1 => 'Contado',
            2 => 'A Crédito',
            3 => 'Otro (Mixto)',
        ];
    }

    public static function formasPago(): array
    {
        return [
            '01' => 'Billetes y monedas',
            '02' => 'Tarjeta Débito',
            '03' => 'Tarjeta Crédito',
            '04' => 'Cheque',
            '05' => 'Transferencia / Depósito Bancario',
            '06' => 'Giro bancario',
            '08' => 'Monedero electrónico',
            '09' => 'Dinero electrónico',
            '99' => 'Saldo a favor',
        ];
    }

    public static function ambientes(): array
    {
        return [
            '00' => '00 - Modo Pruebas',
            '01' => '01 - Modo Producción',
        ];
    }

    public static function departamentos(): array
    {
        return CatalogoTerritorialV2::DEPARTAMENTOS;
    }

    /**
     * Municipios oficiales CAT-013 (44 municipios, códigos 10..36).
     */
    public static function municipios(): array
    {
        $out = [];
        foreach (CatalogoTerritorialV2::TERRITORIO as $depto => $munis) {
            foreach ($munis as $codMuni => $info) {
                $out[$depto][$codMuni] = $info['nombre'];
            }
        }

        return $out;
    }

    private static ?array $actividadesCache = null;

    public static function actividadesFrecuentes(): array
    {
        return self::actividadesEconomicas();
    }

    public static function actividadesEconomicas(): array
    {
        if (self::$actividadesCache !== null) {
            return self::$actividadesCache;
        }

        $path = database_path('data/cat_019_actividades.json');
        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded) && ! empty($decoded)) {
                return self::$actividadesCache = $decoded;
            }
        }

        return self::$actividadesCache = [
            '62010' => 'Programación Informática',
            '10005' => 'Otros',
        ];
    }

    public static function nombreDepartamento(?string $codigo): string
    {
        return CatalogoTerritorialV2::nombreDepartamento($codigo);
    }

    public static function nombreMunicipio(?string $depto, ?string $mun): string
    {
        return CatalogoTerritorialV2::nombreMunicipio($depto, $mun);
    }

    public static function nombreDistrito(?string $depto, ?string $mun, ?string $distrito = null): string
    {
        return CatalogoTerritorialV2::nombreDistrito($depto, $mun, $distrito);
    }

    public static function nombreTipoDte(?string $codigo): string
    {
        return self::tiposDte()[$codigo]['nombre'] ?? ($codigo ?: 'Documento');
    }
}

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
                'version' => 1,
                'iva_incluido' => true,
            ],
            '03' => [
                'codigo' => '03',
                'nombre' => 'Comprobante de Crédito Fiscal',
                'nombre_largo' => 'Comprobante de Crédito Fiscal (CCF)',
                'version' => 3,
                'iva_incluido' => false,
            ],
            '05' => [
                'codigo' => '05',
                'nombre' => 'Nota de Crédito',
                'nombre_largo' => 'Nota de Crédito Electrónica',
                'version' => 3,
                'iva_incluido' => false,
            ],
            '14' => [
                'codigo' => '14',
                'nombre' => 'Factura de Sujeto Excluido',
                'nombre_largo' => 'Factura de Sujeto Excluido (FSE)',
                'version' => 1,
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
            3 => 'Otro',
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
            '08' => 'Dinero electrónico',
            '99' => 'Otros',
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
        return [
            '01' => 'Ahuachapán',
            '02' => 'Santa Ana',
            '03' => 'Sonsonate',
            '04' => 'Chalatenango',
            '05' => 'La Libertad',
            '06' => 'San Salvador',
            '07' => 'Cuscatlán',
            '08' => 'La Paz',
            '09' => 'Cabañas',
            '10' => 'San Vicente',
            '11' => 'Usulután',
            '12' => 'San Miguel',
            '13' => 'Morazán',
            '14' => 'La Unión',
        ];
    }

    /**
     * Municipios de El Salvador según catálogo MH (CAT-013).
     */
    public static function municipios(): array
    {
        return [
            '01' => [
                '13' => 'Ahuachapán Norte',
                '14' => 'Ahuachapán Centro',
                '15' => 'Ahuachapán Sur',
                '01' => 'Ahuachapán',
                '02' => 'Apaneca',
                '03' => 'Atiquizaya',
                '08' => 'Jujutla',
                '10' => 'San Francisco Menéndez',
            ],
            '02' => [
                '14' => 'Santa Ana Norte',
                '15' => 'Santa Ana Centro',
                '16' => 'Santa Ana Este',
                '17' => 'Santa Ana Oeste',
                '10' => 'Santa Ana',
                '02' => 'Chalchuapa',
                '07' => 'Metapán',
            ],
            '03' => [
                '17' => 'Sonsonate Norte',
                '18' => 'Sonsonate Centro',
                '19' => 'Sonsonate Este',
                '20' => 'Sonsonate Oeste',
                '15' => 'Sonsonate',
                '01' => 'Acajutla',
                '06' => 'Izalco',
                '07' => 'Juayúa',
            ],
            '04' => [
                '34' => 'Chalatenango Norte',
                '35' => 'Chalatenango Centro',
                '36' => 'Chalatenango Sur',
                '07' => 'Chalatenango',
                '16' => 'Nueva Concepción',
            ],
            '05' => [
                '23' => 'La Libertad Norte',
                '24' => 'La Libertad Centro',
                '25' => 'La Libertad Oeste',
                '26' => 'La Libertad Este',
                '27' => 'La Libertad Costa',
                '28' => 'La Libertad Sur',
                '01' => 'Antiguo Cuscatlán',
                '11' => 'Santa Tecla',
                '04' => 'Colón',
                '09' => 'La Libertad',
                '12' => 'Quezaltepeque',
                '15' => 'San Juan Opico',
                '22' => 'Zaragoza',
            ],
            '06' => [
                '20' => 'San Salvador Norte',
                '21' => 'San Salvador Oeste',
                '22' => 'San Salvador Este',
                '23' => 'San Salvador Centro',
                '24' => 'San Salvador Sur',
                '14' => 'San Salvador',
                '02' => 'Apopa',
                '04' => 'Cuscatancingo',
                '07' => 'Ilopango',
                '08' => 'Mejicanos',
                '15' => 'San Marcos',
                '17' => 'Soyapango',
            ],
            '07' => [
                '17' => 'Cuscatlán Norte',
                '18' => 'Cuscatlán Sur',
                '02' => 'Cojutepeque',
                '15' => 'Suchitoto',
            ],
            '08' => [
                '23' => 'La Paz Oeste',
                '24' => 'La Paz Centro',
                '25' => 'La Paz Este',
                '21' => 'Zacatecoluca',
                '08' => 'Olocuilta',
                '17' => 'San Luis Talpa',
            ],
            '09' => [
                '10' => 'Cabañas Este',
                '11' => 'Cabañas Oeste',
                '06' => 'Sensuntepeque',
                '02' => 'Ilobasco',
            ],
            '10' => [
                '14' => 'San Vicente Norte',
                '15' => 'San Vicente Sur',
                '10' => 'San Vicente',
            ],
            '11' => [
                '24' => 'Usulután Norte',
                '25' => 'Usulután Este',
                '26' => 'Usulután Oeste',
                '23' => 'Usulután',
                '19' => 'Santiago de María',
            ],
            '12' => [
                '21' => 'San Miguel Norte',
                '22' => 'San Miguel Centro',
                '23' => 'San Miguel Oeste',
                '17' => 'San Miguel',
                '06' => 'Chinameca',
            ],
            '13' => [
                '27' => 'Morazán Norte',
                '28' => 'Morazán Sur',
                '19' => 'San Francisco Gotera',
            ],
            '14' => [
                '19' => 'La Unión Norte',
                '20' => 'La Unión Sur',
                '08' => 'La Unión',
                '16' => 'Santa Rosa de Lima',
            ],
        ];
    }

    public static function actividadesFrecuentes(): array
    {
        return [
            '62010' => 'Programación informática',
            '62020' => 'Consultorías y gestión de servicios informáticos',
            '62090' => 'Otras actividades de tecnología de información',
            '69100' => 'Actividades jurídicas',
            '69200' => 'Actividades de contabilidad, teneduría de libros y auditoría',
            '70200' => 'Actividades de consultoría en gestión empresarial',
            '71101' => 'Servicios de arquitectura y planificación urbana',
            '71102' => 'Servicios de ingeniería',
            '73100' => 'Publicidad',
            '74100' => 'Actividades de diseño especializado',
            '46900' => 'Venta al por mayor de otros productos',
            '47190' => 'Venta al por menor de otros productos en comercios no especializados',
            '47910' => 'Venta al por menor por correo o internet',
            '56101' => 'Restaurantes',
            '85499' => 'Enseñanza formal y capacitaciones',
            '86201' => 'Clínicas médicas',
            '96092' => 'Servicios n.c.p.',
            '10005' => 'Otros (Persona Natural / Servicios Personales)',
        ];
    }

    public static function nombreDepartamento(?string $codigo): string
    {
        return self::departamentos()[$codigo] ?? ($codigo ?: 'N/A');
    }

    public static function nombreMunicipio(?string $depto, ?string $mun): string
    {
        return self::municipios()[$depto][$mun] ?? ($mun ?: 'N/A');
    }

    public static function nombreTipoDte(?string $codigo): string
    {
        return self::tiposDte()[$codigo]['nombre'] ?? ($codigo ?: 'Documento');
    }
}

<?php

namespace App\Services;

/**
 * Catálogo Oficial Territorial de El Salvador — Normativa DTE v2.0 (Mayo 2026)
 * CAT-012 Departamentos (14) | CAT-013 Municipios Oficiales MH (44, códigos 10..36) | CAT-008 Distritos Oficiales MH (262)
 */
class CatalogoTerritorialV2
{
    public const DEPARTAMENTOS = [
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

    /**
     * Estructura oficial CAT-012 / CAT-013 (códigos oficiales MH 10..36) / CAT-008 (262 distritos oficiales MH).
     * El primer distrito de cada municipio es el distrito cabecera por defecto.
     */
    public const TERRITORIO = [
        '01' => [
            '13' => ['nombre' => 'Ahuachapán Norte', 'distritos' => ['03' => 'Atiquizaya', '05' => 'El Refugio', '09' => 'San Lorenzo', '12' => 'Turín']],
            '14' => ['nombre' => 'Ahuachapán Centro', 'distritos' => ['01' => 'Ahuachapán', '02' => 'Apaneca', '04' => 'Concepción de Ataco', '11' => 'Tacuba']],
            '15' => ['nombre' => 'Ahuachapán Sur', 'distritos' => ['06' => 'Guaymango', '07' => 'Jujutla', '08' => 'San Francisco Menéndez', '10' => 'San Pedro Puxtla']],
        ],
        '02' => [
            '14' => ['nombre' => 'Santa Ana Norte', 'distritos' => ['07' => 'Metapán', '06' => 'Masahuat', '11' => 'Santa Rosa Guachipilín', '13' => 'Texistepeque']],
            '15' => ['nombre' => 'Santa Ana Centro', 'distritos' => ['10' => 'Santa Ana']],
            '16' => ['nombre' => 'Santa Ana Este', 'distritos' => ['02' => 'Coatepeque', '04' => 'El Congo']],
            '17' => ['nombre' => 'Santa Ana Oeste', 'distritos' => ['03' => 'Chalchuapa', '01' => 'Candelaria de la Frontera', '05' => 'El Porvenir', '08' => 'San Antonio Pajonal', '09' => 'San Sebastián Salitrillo', '12' => 'Santiago de la Frontera']],
        ],
        '03' => [
            '17' => ['nombre' => 'Sonsonate Norte', 'distritos' => ['07' => 'Juayúa', '08' => 'Nahuizalco', '10' => 'Salcoatitán', '13' => 'Santa Catarina Masahuat']],
            '18' => ['nombre' => 'Sonsonate Centro', 'distritos' => ['15' => 'Sonsonate', '09' => 'Nahulingo', '11' => 'San Antonio del Monte', '14' => 'Santo Domingo de Guzmán', '16' => 'Sonzacate']],
            '19' => ['nombre' => 'Sonsonate Este', 'distritos' => ['06' => 'Izalco', '02' => 'Armenia', '03' => 'Caluco', '04' => 'Cuisnahuat', '05' => 'Santa Isabel Ishuatán', '12' => 'San Julián']],
            '20' => ['nombre' => 'Sonsonate Oeste', 'distritos' => ['01' => 'Acajutla']],
        ],
        '04' => [
            '34' => ['nombre' => 'Chalatenango Norte', 'distritos' => ['12' => 'La Palma', '04' => 'Citalá', '25' => 'San Ignacio']],
            '35' => ['nombre' => 'Chalatenango Centro', 'distritos' => ['16' => 'Nueva Concepción', '01' => 'Agua Caliente', '08' => 'Dulce Nombre de María', '10' => 'El Paraíso', '13' => 'La Reina', '22' => 'San Fernando', '24' => 'San Francisco Morazán', '31' => 'San Rafael', '32' => 'Santa Rita', '33' => 'Tejutla']],
            '36' => ['nombre' => 'Chalatenango Sur', 'distritos' => ['07' => 'Chalatenango', '02' => 'Arcatao', '03' => 'Azacualpa', '05' => 'Comalapa', '06' => 'Concepción Quezaltepeque', '09' => 'El Carrizal', '11' => 'La Laguna', '14' => 'Las Vueltas', '15' => 'Nombre de Jesús', '17' => 'Nueva Trinidad', '18' => 'Ojos de Agua', '19' => 'Potonico', '20' => 'San Antonio de la Cruz', '21' => 'San Antonio Los Ranchos', '23' => 'San Francisco Lempa', '26' => 'San Isidro Labrador', '27' => 'San José Cancasque', '28' => 'San José Las Flores', '29' => 'San Luis del Carmen', '30' => 'San Miguel de Mercedes']],
        ],
        '05' => [
            '23' => ['nombre' => 'La Libertad Norte', 'distritos' => ['12' => 'Quezaltepeque', '16' => 'San Matías', '17' => 'San Pablo Tacachico']],
            '24' => ['nombre' => 'La Libertad Centro', 'distritos' => ['15' => 'San Juan Opico', '02' => 'Ciudad Arce']],
            '25' => ['nombre' => 'La Libertad Oeste', 'distritos' => ['03' => 'Colón', '07' => 'Jayaque', '13' => 'Sacacoyo', '19' => 'Talnique', '21' => 'Tepecoyo']],
            '26' => ['nombre' => 'La Libertad Este', 'distritos' => ['01' => 'Antiguo Cuscatlán', '06' => 'Huizúcar', '10' => 'Nuevo Cuscatlán', '14' => 'San José Villanueva', '22' => 'Zaragoza']],
            '27' => ['nombre' => 'La Libertad Costa', 'distritos' => ['09' => 'La Libertad', '05' => 'Chiltiupán', '08' => 'Jicalapa', '18' => 'Tamanique', '20' => 'Teotepeque']],
            '28' => ['nombre' => 'La Libertad Sur', 'distritos' => ['11' => 'Santa Tecla', '04' => 'Comasagua']],
        ],
        '06' => [
            '20' => ['nombre' => 'San Salvador Norte', 'distritos' => ['01' => 'Aguilares', '05' => 'El Paisnal', '06' => 'Guazapa']],
            '21' => ['nombre' => 'San Salvador Oeste', 'distritos' => ['02' => 'Apopa', '09' => 'Nejapa']],
            '22' => ['nombre' => 'San Salvador Este', 'distritos' => ['17' => 'Soyapango', '07' => 'Ilopango', '13' => 'San Martín', '18' => 'Tonacatepeque']],
            '23' => ['nombre' => 'San Salvador Centro', 'distritos' => ['14' => 'San Salvador', '03' => 'Ayutuxtepeque', '04' => 'Cuscatancingo', '08' => 'Mejicanos', '19' => 'Ciudad Delgado']],
            '24' => ['nombre' => 'San Salvador Sur', 'distritos' => ['12' => 'San Marcos', '10' => 'Panchimalco', '11' => 'Rosario de Mora', '15' => 'Santiago Texacuangos', '16' => 'Santo Tomás']],
        ],
        '07' => [
            '17' => ['nombre' => 'Cuscatlán Norte', 'distritos' => ['15' => 'Suchitoto', '06' => 'Oratorio de Concepción', '07' => 'San Bartolomé Perulapía', '09' => 'San José Guayabal', '10' => 'San Pedro Perulapán']],
            '18' => ['nombre' => 'Cuscatlán Sur', 'distritos' => ['02' => 'Cojutepeque', '01' => 'Candelaria', '03' => 'El Carmen', '04' => 'El Rosario', '05' => 'Monte San Juan', '08' => 'San Cristóbal', '11' => 'San Rafael Cedros', '12' => 'San Ramón', '13' => 'Santa Cruz Analquito', '14' => 'Santa Cruz Michapa', '16' => 'Tenancingo']],
        ],
        '08' => [
            '23' => ['nombre' => 'La Paz Oeste', 'distritos' => ['05' => 'Olocuilta', '01' => 'Cuyultitán', '09' => 'San Francisco Chinameca', '11' => 'San Juan Talpa', '13' => 'San Luis Talpa', '15' => 'San Pedro Masahuat', '20' => 'Tapalhuaca']],
            '24' => ['nombre' => 'La Paz Centro', 'distritos' => ['19' => 'Santiago Nonualco', '02' => 'El Rosario', '03' => 'Jerusalén', '04' => 'Mercedes La Ceiba', '06' => 'Paraíso de Osorio', '07' => 'San Antonio Masahuat', '08' => 'San Emigdio', '12' => 'San Juan Tepezontes', '14' => 'San Miguel Tepezontes', '16' => 'San Pedro Nonualco', '18' => 'Santa María Ostuma', '22' => 'San Luis La Herradura']],
            '25' => ['nombre' => 'La Paz Este', 'distritos' => ['21' => 'Zacatecoluca', '10' => 'San Juan Nonualco', '17' => 'San Rafael Obrajuelo']],
        ],
        '09' => [
            '10' => ['nombre' => 'Cabañas Este', 'distritos' => ['06' => 'Sensuntepeque', '02' => 'Guacotecti', '05' => 'San Isidro', '08' => 'Victoria', '09' => 'Dolores']],
            '11' => ['nombre' => 'Cabañas Oeste', 'distritos' => ['03' => 'Ilobasco', '01' => 'Cinquera', '04' => 'Jutiapa', '07' => 'Tejutepeque']],
        ],
        '10' => [
            '14' => ['nombre' => 'San Vicente Norte', 'distritos' => ['01' => 'Apastepeque', '04' => 'Santa Clara', '05' => 'Santo Domingo', '06' => 'San Esteban Catarina', '07' => 'San Ildefonso', '08' => 'San Lorenzo', '09' => 'San Sebastián']],
            '15' => ['nombre' => 'San Vicente Sur', 'distritos' => ['10' => 'San Vicente', '02' => 'Guadalupe', '03' => 'San Cayetano Istepeque', '11' => 'Tecoluca', '12' => 'Tepetitán', '13' => 'Verapaz']],
        ],
        '11' => [
            '24' => ['nombre' => 'Usulután Norte', 'distritos' => ['21' => 'Santiago de María', '01' => 'Alegría', '02' => 'Berlín', '05' => 'El Triunfo', '07' => 'Estanzuelas', '09' => 'Jucuapa', '11' => 'Mercedes Umaña', '12' => 'Nueva Granada', '16' => 'San Buenaventura']],
            '25' => ['nombre' => 'Usulután Este', 'distritos' => ['23' => 'Usulután', '03' => 'California', '04' => 'Concepción Batres', '06' => 'Ereguayquín', '10' => 'Jucuarán', '13' => 'Ozatlán', '17' => 'San Dionisio', '18' => 'Santa Elena', '20' => 'Santa María', '22' => 'Tecapán']],
            '26' => ['nombre' => 'Usulután Oeste', 'distritos' => ['08' => 'Jiquilisco', '14' => 'Puerto El Triunfo', '15' => 'San Agustín', '19' => 'San Francisco Javier']],
        ],
        '12' => [
            '21' => ['nombre' => 'San Miguel Norte', 'distritos' => ['02' => 'Ciudad Barrios', '01' => 'Carolina', '04' => 'Chapeltique', '11' => 'Nuevo Edén de San Juan', '13' => 'San Antonio del Mosco', '14' => 'San Gerardo', '16' => 'San Luis de la Reina', '19' => 'Sesori']],
            '22' => ['nombre' => 'San Miguel Centro', 'distritos' => ['17' => 'San Miguel', '03' => 'Comacarán', '06' => 'Chirilagua', '09' => 'Moncagua', '12' => 'Quelepa', '20' => 'Uluazapa']],
            '23' => ['nombre' => 'San Miguel Oeste', 'distritos' => ['05' => 'Chinameca', '07' => 'El Tránsito', '08' => 'Lolotique', '10' => 'Nueva Guadalupe', '15' => 'San Jorge', '18' => 'San Rafael Oriente']],
        ],
        '13' => [
            '27' => ['nombre' => 'Morazán Norte', 'distritos' => ['16' => 'Perquín', '01' => 'Arambala', '02' => 'Cacaopera', '03' => 'Corinto', '07' => 'El Rosario', '10' => 'Joateca', '11' => 'Jocoaitique', '14' => 'Meanguera', '18' => 'San Fernando', '20' => 'San Isidro', '24' => 'Torola']],
            '28' => ['nombre' => 'Morazán Sur', 'distritos' => ['19' => 'San Francisco Gotera', '04' => 'Chilanga', '05' => 'Delicias de Concepción', '06' => 'El Divisadero', '08' => 'Gualococti', '09' => 'Guatajiagua', '12' => 'Jocoro', '13' => 'Lolotiquillo', '15' => 'Osicala', '17' => 'San Carlos', '21' => 'San Simón', '22' => 'Sensembra', '23' => 'Sociedad', '25' => 'Yamabal', '26' => 'Yoloaiquín']],
        ],
        '14' => [
            '19' => ['nombre' => 'La Unión Norte', 'distritos' => ['16' => 'Santa Rosa de Lima', '01' => 'Anamorós', '02' => 'Bolívar', '03' => 'Concepción de Oriente', '06' => 'El Sauce', '09' => 'Lislique', '11' => 'Nueva Esparta', '12' => 'Pasaquina', '13' => 'Polorós', '15' => 'San José La Fuente']],
            '20' => ['nombre' => 'La Unión Sur', 'distritos' => ['08' => 'La Unión', '04' => 'Conchagua', '05' => 'El Carmen', '07' => 'Intipucá', '10' => 'Meanguera del Golfo', '14' => 'San Alejo', '17' => 'Yayantique', '18' => 'Yucuaiquín']],
        ],
    ];

    /**
     * Resuelve y normaliza una dirección (departamento, municipio, distrito) para que cumpla
     * estrictamente la correspondencia territorial de Hacienda (CAT-012 / CAT-013 / CAT-008).
     */
    public static function resolverDireccion(
        ?string $deptoRaw,
        ?string $muniRaw,
        ?string $distritoRaw = null,
        ?string $complementoRaw = null
    ): array {
        $depto = str_pad(preg_replace('/\D/', '', (string) $deptoRaw), 2, '0', STR_PAD_LEFT);
        if (! isset(self::TERRITORIO[$depto])) {
            $depto = '06';
        }

        $muniInput = str_pad(preg_replace('/\D/', '', (string) $muniRaw), 2, '0', STR_PAD_LEFT);
        $distInput = ! empty($distritoRaw)
            ? str_pad(preg_replace('/\D/', '', (string) $distritoRaw), 2, '0', STR_PAD_LEFT)
            : null;

        $municipiosDepto = self::TERRITORIO[$depto];
        $muniFinal = null;
        $distFinal = null;

        // Caso 1: Ya viene con municipio CAT-013 oficial (ej. 05/23, 06/23, 14/19)
        if (isset($municipiosDepto[$muniInput])) {
            $muniFinal = $muniInput;
            if ($distInput !== null && isset($municipiosDepto[$muniInput]['distritos'][$distInput])) {
                $distFinal = $distInput;
            }
        }

        // Caso 2: Si vino un distrito válido, buscar automáticamente el municipio CAT-013 al que pertenece
        if ($muniFinal === null && $distInput !== null) {
            foreach ($municipiosDepto as $codMuni => $infoMuni) {
                if (isset($infoMuni['distritos'][$distInput])) {
                    $muniFinal = (string) $codMuni;
                    $distFinal = $distInput;
                    break;
                }
            }
        }

        // Caso 3: El código en $muniInput era un código de distrito antiguo (ej. 06/14 = San Salvador → 23/14)
        if ($muniFinal === null) {
            foreach ($municipiosDepto as $codMuni => $infoMuni) {
                if (isset($infoMuni['distritos'][$muniInput])) {
                    $muniFinal = (string) $codMuni;
                    $distFinal = $muniInput;
                    break;
                }
            }
        }

        if ($muniFinal === null) {
            $muniFinal = (string) array_key_first($municipiosDepto);
        }

        if ($distFinal === null) {
            $distritosDisponibles = $municipiosDepto[$muniFinal]['distritos'];
            if (! empty($complementoRaw)) {
                $compUpper = mb_strtoupper($complementoRaw, 'UTF-8');
                foreach ($distritosDisponibles as $codDist => $nomDist) {
                    if (str_contains($compUpper, mb_strtoupper($nomDist, 'UTF-8'))) {
                        $distFinal = (string) $codDist;
                        break;
                    }
                }
            }
            if ($distFinal === null) {
                $distFinal = (string) array_key_first($distritosDisponibles);
            }
        }

        $complemento = trim((string) $complementoRaw);
        if ($complemento === '' || $complemento === '?') {
            $nomDist = $municipiosDepto[$muniFinal]['distritos'][$distFinal] ?? 'El Salvador';
            $complemento = "{$nomDist}, " . (self::DEPARTAMENTOS[$depto] ?? 'El Salvador');
        }

        return [
            'departamento' => $depto,
            'municipio' => $muniFinal,
            'distrito' => $distFinal,
            'complemento' => mb_substr($complemento, 0, 200),
        ];
    }

    public static function nombreDepartamento(?string $depto): string
    {
        return self::DEPARTAMENTOS[$depto] ?? ($depto ?: 'N/A');
    }

    public static function nombreMunicipio(?string $depto, ?string $muni): string
    {
        if (isset(self::TERRITORIO[$depto][$muni]['nombre'])) {
            return self::TERRITORIO[$depto][$muni]['nombre'];
        }
        $res = self::resolverDireccion($depto, $muni);

        return self::TERRITORIO[$res['departamento']][$res['municipio']]['nombre'] ?? ($muni ?: 'N/A');
    }

    public static function nombreDistrito(?string $depto, ?string $muni, ?string $distrito = null): string
    {
        $res = self::resolverDireccion($depto, $muni, $distrito);

        return self::TERRITORIO[$res['departamento']][$res['municipio']]['distritos'][$res['distrito']] ?? ($distrito ?: 'N/A');
    }

    public static function paraFrontend(): array
    {
        $out = [];
        foreach (self::DEPARTAMENTOS as $codDepto => $nomDepto) {
            $munis = [];
            foreach (self::TERRITORIO[$codDepto] ?? [] as $codMuni => $info) {
                $dists = [];
                foreach ($info['distritos'] as $codDist => $nomDist) {
                    $dists[] = ['codigo' => (string) $codDist, 'nombre' => $nomDist];
                }
                $munis[] = [
                    'codigo' => (string) $codMuni,
                    'nombre' => $info['nombre'],
                    'distritos' => $dists,
                ];
            }
            $out[] = [
                'codigo' => (string) $codDepto,
                'nombre' => $nomDepto,
                'municipios' => $munis,
            ];
        }

        return $out;
    }
}

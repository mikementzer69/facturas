<?php

namespace App\Services;

class NumeroALetras
{
    private const UNIDADES = [
        '', 'UN ', 'DOS ', 'TRES ', 'CUATRO ', 'CINCO ', 'SEIS ', 'SIETE ', 'OCHO ', 'NUEVE ',
        'DIEZ ', 'ONCE ', 'DOCE ', 'TRECE ', 'CATORCE ', 'QUINCE ', 'DIECISÉIS ', 'DIECISIETE ',
        'DIECIOCHO ', 'DIECINUEVE ', 'VEINTE ',
    ];

    private const DECENAS = [
        'VEINTI', 'TREINTA ', 'CUARENTA ', 'CINCUENTA ', 'SESENTA ',
        'SETENTA ', 'OCHENTA ', 'NOVENTA ', 'CIEN ',
    ];

    private const CENTENAS = [
        'CIENTO ', 'DOSCIENTOS ', 'TRESCIENTOS ', 'CUATROCIENTOS ', 'QUINIENTOS ',
        'SEISCIENTOS ', 'SETECIENTOS ', 'OCHOCIENTOS ', 'NOVECIENTOS ',
    ];

    public static function convertir(float $numero, string $moneda = 'DÓLARES'): string
    {
        $numero = round(abs($numero), 2);
        $entero = (int) floor($numero);
        $centavos = (int) round(($numero - $entero) * 100);
        if ($centavos === 100) {
            $entero++;
            $centavos = 0;
        }

        $centavosStr = str_pad((string) $centavos, 2, '0', STR_PAD_LEFT);

        if ($entero === 0) {
            $letras = 'CERO';
        } else {
            $letras = trim(self::convertirEntero($entero));
        }

        $etiquetaMoneda = $entero === 1 ? 'DÓLAR' : $moneda;

        return sprintf('%s CON %s/100 %s', $letras, $centavosStr, $etiquetaMoneda);
    }

    private static function convertirEntero(int $n): string
    {
        $output = '';

        if ($n >= 1000000) {
            $millones = intdiv($n, 1000000);
            $n %= 1000000;
            if ($millones === 1) {
                $output .= 'UN MILLÓN ';
            } else {
                $output .= self::convertirGrupo($millones) . 'MILLONES ';
            }
        }

        if ($n >= 1000) {
            $miles = intdiv($n, 1000);
            $n %= 1000;
            if ($miles === 1) {
                $output .= 'MIL ';
            } else {
                $output .= self::convertirGrupo($miles) . 'MIL ';
            }
        }

        if ($n > 0) {
            $output .= self::convertirGrupo($n);
        }

        return $output;
    }

    private static function convertirGrupo(int $n): string
    {
        $output = '';

        if ($n === 100) {
            return 'CIEN ';
        }

        if ($n >= 100) {
            $centena = intdiv($n, 100);
            $output .= self::CENTENAS[$centena - 1];
            $n %= 100;
        }

        if ($n === 0) {
            return $output;
        }

        if ($n <= 20) {
            return $output . self::UNIDADES[$n];
        }

        if ($n < 30) {
            return $output . 'VEINTI' . self::UNIDADES[$n - 20];
        }

        $decena = intdiv($n, 10);
        $unidad = $n % 10;

        $output .= self::DECENAS[$decena - 2];
        if ($unidad > 0) {
            $output .= 'Y ' . self::UNIDADES[$unidad];
        }

        return $output;
    }
}

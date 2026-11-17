<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/**
 * Generador vectorial autónomo de códigos QR (ISO/IEC 18004, Modo Byte, Nivel L)
 * sin dependencias externas. Soporta URLs de hasta 134 bytes (Versiones 4 y 6).
 */
class QrSvgGenerator
{
    private const PRIM_POLY = 0x11D;

    /**
     * Especificaciones para nivel de corrección L (sin bloque de versión, <= V6).
     *
     * @var array<int, array{size: int, capacity: int, blocks: int, dataPerBlock: int, ecPerBlock: int, align: int[]}>
     */
    private const VERSIONS = [
        4 => [
            'size' => 33,
            'capacity' => 78,
            'blocks' => 1,
            'dataPerBlock' => 80,
            'ecPerBlock' => 20,
            'align' => [6, 26],
        ],
        6 => [
            'size' => 41,
            'capacity' => 134,
            'blocks' => 2,
            'dataPerBlock' => 68,
            'ecPerBlock' => 18,
            'align' => [6, 34],
        ],
    ];

    public static function svg(string $payload, string $ariaLabel = 'Código QR'): string
    {
        $matrix = self::buildMatrix($payload);
        $size = count($matrix);
        $quiet = 4;
        $viewSize = $size + ($quiet * 2);

        $pathData = [];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $pathData[] = "M{$x} {$y}h1v1h-1z";
                }
            }
        }

        $labelEsc = htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8');
        $d = implode('', $pathData);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$viewSize.' '.$viewSize.'" shape-rendering="crispEdges" role="img" aria-label="'.$labelEsc.'">'
            .'<rect width="'.$viewSize.'" height="'.$viewSize.'" fill="#FFFFFF"/>'
            .'<path d="'.$d.'" fill="#1F1B18"/>'
            .'</svg>';
    }

    /**
     * @return array<int, array<int, bool>>
     */
    private static function buildMatrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $len = count($bytes);

        $version = null;
        foreach (self::VERSIONS as $ver => $spec) {
            if ($len <= $spec['capacity']) {
                $version = $ver;
                break;
            }
        }

        if ($version === null) {
            throw new InvalidArgumentException('El texto del QR supera la capacidad máxima soportada (134 bytes).');
        }

        $spec = self::VERSIONS[$version];
        $codewords = self::encodeCodewords($bytes, $spec);

        $bestMatrix = null;
        $bestPenalty = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $matrix = self::renderMaskedMatrix($version, $spec, $codewords, $mask);
            $penalty = self::calculatePenalty($matrix);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMatrix = $matrix;
            }
        }

        return $bestMatrix;
    }

    /**
     * @param  array<int, int>  $bytes
     * @param  array{size: int, capacity: int, blocks: int, dataPerBlock: int, ecPerBlock: int, align: int[]}  $spec
     * @return array<int, int>
     */
    private static function encodeCodewords(array $bytes, array $spec): array
    {
        $totalDataBytes = $spec['blocks'] * $spec['dataPerBlock'];
        $bits = [];

        // Indicador modo Byte (0100) + longitud (8 bits en versiones 1-9)
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, count($bytes), 8);

        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        // Terminador hasta 4 ceros
        $maxBits = $totalDataBytes * 8;
        $terminator = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $terminator);

        // Relleno al siguiente múltiplo de 8
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataBytes = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $dataBytes[] = $val;
        }

        // Bytes de relleno estándar (0xEC, 0x11)
        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataBytes) < $totalDataBytes) {
            $dataBytes[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        [$exp, $log] = self::gfTables();
        $gen = self::rsGeneratorPoly($spec['ecPerBlock'], $exp, $log);

        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;

        for ($b = 0; $b < $spec['blocks']; $b++) {
            $block = array_slice($dataBytes, $offset, $spec['dataPerBlock']);
            $offset += $spec['dataPerBlock'];
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsComputeEc($block, $spec['ecPerBlock'], $gen, $exp, $log);
        }

        $interleaved = [];
        for ($i = 0; $i < $spec['dataPerBlock']; $i++) {
            for ($b = 0; $b < $spec['blocks']; $b++) {
                $interleaved[] = $dataBlocks[$b][$i];
            }
        }
        for ($i = 0; $i < $spec['ecPerBlock']; $i++) {
            for ($b = 0; $b < $spec['blocks']; $b++) {
                $interleaved[] = $ecBlocks[$b][$i];
            }
        }

        return $interleaved;
    }

    /**
     * @param  array<int, int>  $bits
     */
    private static function pushBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @return array{0: array<int, int>, 1: array<int, int>}
     */
    private static function gfTables(): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;

        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= self::PRIM_POLY;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        return [$exp, $log];
    }

    private static function gfMul(int $a, int $b, array $exp, array $log): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return $exp[$log[$a] + $log[$b]];
    }

    /**
     * @return array<int, int>
     */
    private static function rsGeneratorPoly(int $degree, array $exp, array $log): array
    {
        $gen = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= self::gfMul($coef, $exp[$i], $exp, $log);
            }
            $gen = $next;
        }

        return $gen;
    }

    /**
     * @param  array<int, int>  $data
     * @param  array<int, int>  $gen
     * @return array<int, int>
     */
    private static function rsComputeEc(array $data, int $ecCount, array $gen, array $exp, array $log): array
    {
        $msg = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLen = count($data);

        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $msg[$i];
            if ($coef === 0) {
                continue;
            }
            for ($j = 1; $j <= $ecCount; $j++) {
                $msg[$i + $j] ^= self::gfMul($gen[$j], $coef, $exp, $log);
            }
        }

        return array_slice($msg, $dataLen);
    }

    /**
     * @param  array{size: int, capacity: int, blocks: int, dataPerBlock: int, ecPerBlock: int, align: int[]}  $spec
     * @param  array<int, int>  $codewords
     * @return array<int, array<int, bool>>
     */
    private static function renderMaskedMatrix(int $version, array $spec, array $codewords, int $mask): array
    {
        $size = $spec['size'];
        $grid = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Patrones buscadores (7x7 + separador blanco)
        self::placeFinder($grid, $reserved, 0, 0, $size);
        self::placeFinder($grid, $reserved, 0, $size - 7, $size);
        self::placeFinder($grid, $reserved, $size - 7, 0, $size);

        // 2. Patrones de alineación (solo donde no solapen con los buscadores)
        foreach ($spec['align'] as $rCenter) {
            foreach ($spec['align'] as $cCenter) {
                if ($reserved[$rCenter][$cCenter]) {
                    continue;
                }
                self::placeAlignment($grid, $reserved, $rCenter, $cCenter);
            }
        }

        // 3. Patrones de temporización (fila 6 y columna 6)
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2) === 0;
            $grid[6][$i] = $dark;
            $reserved[6][$i] = true;
            $grid[$i][6] = $dark;
            $reserved[$i][6] = true;
        }

        // 4. Módulo oscuro fijo + reserva de bits de formato
        $grid[(4 * $version) + 9][8] = true;
        $reserved[(4 * $version) + 9][8] = true;
        self::reserveFormatAreas($reserved, $size);

        // 5. Volcado en zig-zag de los bits de datos + máscara
        $allBits = [];
        foreach ($codewords as $byte) {
            self::pushBits($allBits, $byte, 8);
        }
        $bitIdx = 0;
        $bitTotal = count($allBits);
        $up = true;

        for ($col = $size - 1; $col >= 1; $col -= 2) {
            if ($col === 6) {
                $col--;
            }

            for ($step = 0; $step < $size; $step++) {
                $r = $up ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if ($reserved[$r][$c]) {
                        continue;
                    }
                    $bit = $bitIdx < $bitTotal ? $allBits[$bitIdx] : 0;
                    $bitIdx++;
                    $grid[$r][$c] = ($bit === 1) !== self::maskCondition($mask, $r, $c);
                }
            }

            $up = ! $up;
        }

        // 6. Escribir bits de formato BCH(15,5) para nivel L (01) + máscara
        self::writeFormatBits($grid, $size, $mask);

        /** @var array<int, array<int, bool>> $final */
        $final = $grid;

        return $final;
    }

    private static function placeFinder(array &$grid, array &$reserved, int $top, int $left, int $size): void
    {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $top + $dr;
                $c = $left + $dc;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                $inFinder = $dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6;
                $dark = $inFinder && (
                    $dr === 0 || $dr === 6 || $dc === 0 || $dc === 6
                    || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)
                );
                $grid[$r][$c] = $dark;
                $reserved[$r][$c] = true;
            }
        }
    }

    private static function placeAlignment(array &$grid, array &$reserved, int $rCenter, int $cCenter): void
    {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $dark = abs($dr) === 2 || abs($dc) === 2 || ($dr === 0 && $dc === 0);
                $grid[$rCenter + $dr][$cCenter + $dc] = $dark;
                $reserved[$rCenter + $dr][$cCenter + $dc] = true;
            }
        }
    }

    private static function reserveFormatAreas(array &$reserved, int $size): void
    {
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
    }

    private static function writeFormatBits(array &$grid, int $size, int $mask): void
    {
        $data = (1 << 3) | $mask; // Nivel L = 01
        $rem = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $format = (($data << 10) | $rem) ^ 0x5412;

        for ($i = 0; $i < 15; $i++) {
            // ISO/IEC 18004 coloca primero el bit más significativo (bit 14 -> $i = 0).
            $dark = (($format >> (14 - $i)) & 1) === 1;

            // Copia superior-izquierda
            if ($i < 6) {
                $grid[8][$i] = $dark;
            } elseif ($i < 8) {
                $grid[8][$i + 1] = $dark;
            } elseif ($i === 8) {
                $grid[7][8] = $dark;
            } else {
                $grid[14 - $i][8] = $dark;
            }

            // Copias inferior-izquierda (7 bits) y superior-derecha (8 bits)
            if ($i < 7) {
                $grid[$size - 1 - $i][8] = $dark;
            } else {
                $grid[8][$size - 15 + $i] = $dark;
            }
        }
    }

    private static function maskCondition(int $mask, int $r, int $c): bool
    {
        return match ($mask) {
            0 => (($r + $c) % 2) === 0,
            1 => ($r % 2) === 0,
            2 => ($c % 3) === 0,
            3 => (($r + $c) % 3) === 0,
            4 => (((int) floor($r / 2) + (int) floor($c / 3)) % 2) === 0,
            5 => (($r * $c) % 2) + (($r * $c) % 3) === 0,
            6 => ((($r * $c) % 2) + (($r * $c) % 3)) % 2 === 0,
            7 => ((($r + $c) % 2) + (($r * $c) % 3)) % 2 === 0,
            default => false,
        };
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     */
    private static function calculatePenalty(array $matrix): int
    {
        $size = count($matrix);
        $penalty = 0;

        // Regla 1: rachas de 5 o más módulos iguales por filas y columnas
        for ($i = 0; $i < $size; $i++) {
            $runRow = 1;
            $runCol = 1;
            for ($j = 1; $j < $size; $j++) {
                if ($matrix[$i][$j] === $matrix[$i][$j - 1]) {
                    $runRow++;
                } else {
                    if ($runRow >= 5) {
                        $penalty += 3 + ($runRow - 5);
                    }
                    $runRow = 1;
                }

                if ($matrix[$j][$i] === $matrix[$j - 1][$i]) {
                    $runCol++;
                } else {
                    if ($runCol >= 5) {
                        $penalty += 3 + ($runCol - 5);
                    }
                    $runCol = 1;
                }
            }
            if ($runRow >= 5) {
                $penalty += 3 + ($runRow - 5);
            }
            if ($runCol >= 5) {
                $penalty += 3 + ($runCol - 5);
            }
        }

        // Regla 2: bloques 2x2 uniformes
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $matrix[$r][$c];
                if ($v === $matrix[$r][$c + 1] && $v === $matrix[$r + 1][$c] && $v === $matrix[$r + 1][$c + 1]) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }
}

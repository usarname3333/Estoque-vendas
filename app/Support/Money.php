<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Aritmética decimal exata baseada em inteiros (sem ponto flutuante).
 *
 * - Dinheiro: centavos (escala 2)      ex.: "12,50" => 1250
 * - Quantidade: milésimos (escala 3)   ex.: "1,5"   => 1500
 *
 * Formatos aceitos na entrada: "1234.56", "1234,56", "1.234,56", "1,234.56", "R$ 10,00".
 * Regra: se houver "." e "," juntos, o separador que aparece por último é o decimal;
 * se houver só um deles, ele é tratado como separador decimal.
 */
final class Money
{
    public static function parse(string|int|float|null $value, int $scale): int
    {
        if ($value === null) {
            throw new InvalidArgumentException('Valor ausente.');
        }

        if (is_float($value)) {
            $value = sprintf('%.' . ($scale + 3) . 'F', $value);
        }

        $s = str_replace([' ', "\u{00A0}", 'R$'], '', (string) $value);

        if ($s === '') {
            throw new InvalidArgumentException('Valor vazio.');
        }

        $comma = strrpos($s, ',');
        $dot = strrpos($s, '.');

        if ($comma !== false && $dot !== false) {
            $s = $comma > $dot
                ? str_replace(['.', ','], ['', '.'], $s)
                : str_replace(',', '', $s);
        } elseif ($comma !== false) {
            $s = str_replace(',', '.', $s);
        }

        if (! preg_match('/^(-)?(\d+)(?:\.(\d+))?$/', $s, $m)) {
            throw new InvalidArgumentException("Valor numérico inválido: {$value}");
        }

        $negative = ($m[1] ?? '') === '-';
        $int = $m[2];
        $frac = $m[3] ?? '';

        $roundUp = strlen($frac) > $scale && (int) $frac[$scale] >= 5;
        $frac = str_pad(substr($frac, 0, $scale), $scale, '0');

        $n = (int) ($int . $frac) + ($roundUp ? 1 : 0);

        return $negative ? -$n : $n;
    }

    public static function toCents(string|int|float|null $value): int
    {
        return self::parse($value, 2);
    }

    public static function toMilli(string|int|float|null $value): int
    {
        return self::parse($value, 3);
    }

    /** Formata um inteiro escalado como string decimal com ponto (para o banco). */
    public static function format(int $n, int $scale): string
    {
        $negative = $n < 0;
        $s = str_pad((string) abs($n), $scale + 1, '0', STR_PAD_LEFT);
        $out = substr($s, 0, -$scale) . '.' . substr($s, -$scale);

        return ($negative ? '-' : '') . $out;
    }

    public static function fromCents(int $cents): string
    {
        return self::format($cents, 2);
    }

    public static function fromMilli(int $milli): string
    {
        return self::format($milli, 3);
    }

    /**
     * Total de uma linha: quantidade (milésimos) x preço unitário (centavos),
     * arredondado para o centavo (meio para cima). Apenas valores não negativos.
     */
    public static function lineTotal(int $milli, int $cents): int
    {
        return intdiv($milli * $cents + 500, 1000);
    }

    /** "R$ 1.234,56" a partir de um decimal vindo do banco. */
    public static function brl(string|int|float|null $value): string
    {
        $cents = $value === null || $value === '' ? 0 : self::toCents($value);

        return ($cents < 0 ? '-' : '') . 'R$ ' . number_format(abs($cents) / 100, 2, ',', '.');
    }

    /** "1,5" / "1.000" a partir de um decimal de quantidade. */
    public static function qty(string|int|float|null $value): string
    {
        $milli = $value === null || $value === '' ? 0 : self::toMilli($value);
        $s = number_format(abs($milli) / 1000, 3, ',', '.');
        $s = rtrim(rtrim($s, '0'), ',');

        return ($milli < 0 ? '-' : '') . $s;
    }

    /**
     * Converte entradas de formulário em formato brasileiro para decimal com ponto.
     * Se o valor não for numérico, devolve o original para a validação reportar o erro.
     */
    public static function normalize(mixed $value): mixed
    {
        if (! is_string($value) || trim($value) === '') {
            return $value;
        }

        try {
            return self::format(self::parse($value, 6), 6);
        } catch (InvalidArgumentException) {
            return $value;
        }
    }
}

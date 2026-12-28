<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use UnitEnum;

use function addcslashes;
use function array_is_list;
use function count;
use function get_debug_type;
use function implode;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_null;
use function is_object;
use function is_string;
use function mb_ord;
use function mb_strlen;
use function mb_substr;
use function ord;
use function preg_match;
use function preg_replace_callback;
use function sprintf;
use function strtr;
use function trim;
use function var_export;

final class ExceptionValueFormatter
{
    public static function formatValue(mixed $value, int $depth = 0): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => self::formatString($value),
            $value instanceof UnitEnum => sprintf('\%s::%s', $value::class, $value->name),
            is_array($value) => self::formatArray($value, $depth),
            is_object($value) => sprintf('object(\%s)', $value::class),
            default => get_debug_type($value),
        };
    }

    public static function formatString(string $value, int $maxLength = 50, string ...$skipEscapeChr): string
    {
        if ('' === $value) {
            return 'empty string';
        }

        $isSpacesOnly = preg_match('/^\p{Zs}+$/u', $value);

        if (1 === $isSpacesOnly || (false === $isSpacesOnly && '' === trim($value, ' '))) {
            return sprintf('whitespace string (length: %d)', mb_strlen($value));
        }

        $truncated = mb_strlen($value) > $maxLength ? mb_substr($value, 0, $maxLength).'...' : $value;
        $escaped = self::escapeControlCharacters($truncated, ...$skipEscapeChr);

        return sprintf('string "%s"', $escaped);
    }

    private static function escapeControlCharacters(string $value, string ...$skipEscapeChr): string
    {
        $chrMap = [
            '\\' => '\\\\',
            '"' => '\"',
            "\0" => '\0',
            "\t" => '\t',
            "\n" => '\n',
            "\r" => '\r',
            "\v" => '\v',
            "\f" => '\f',
            "\e" => '\e',
        ];

        foreach ($skipEscapeChr as $char) {
            unset($chrMap[$char]);
        }

        $escaped = strtr($value, $chrMap);

        /*
         * Экранируем остальные управляющие символы (\p{Cc}), невидимые символы формата (\p{Cf}),
         * разделители строк/абзацев (\p{Zl}, \p{Zp}) и неразрывные/нестандартные пробелы (\p{Zs}, кроме обычного \x20)
         */
        $result = preg_replace_callback(
            '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]|(?![ ])\p{Zs}/u',
            static function (array $matches): string {
                $char = $matches[0];
                $codePoint = mb_ord($char);

                return false !== $codePoint
                    ? sprintf('\u{%04X}', $codePoint)
                    : sprintf('\x%02X', ord($char));
            },
            $escaped,
        );

        return $result ?? addcslashes($escaped, "\0..\37\177..\377");
    }

    /**
     * @param mixed[] $array
     */
    private static function formatArray(array $array, int $depth): string
    {
        if ([] === $array) {
            return '[]';
        }

        if ($depth >= 2) {
            return sprintf('array(%d)', count($array));
        }

        $maxItems = 5;
        $items = [];
        $isList = array_is_list($array);
        $count = 0;

        foreach ($array as $key => $item) {
            if ($count >= $maxItems) {
                $items[] = sprintf('... (%d more)', count($array) - $maxItems);

                break;
            }

            $formattedItem = self::formatValueForArray($item, $depth + 1);

            $items[] = $isList
                ? $formattedItem
                : sprintf('%s => %s', self::formatValueForArray($key, $depth + 1), $formattedItem);

            ++$count;
        }

        return sprintf('[%s]', implode(', ', $items));
    }

    private static function formatValueForArray(mixed $value, int $depth = 0): string
    {
        return match (true) {
            is_string($value) => var_export(sprintf('%s', mb_strlen($value) > 50 ? mb_substr($value, 0, 50).'...' : $value), true),
            is_array($value) => self::formatArray($value, $depth),
            default => self::formatValue($value),
        };
    }
}

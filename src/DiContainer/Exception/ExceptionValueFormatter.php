<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use Closure;
use UnitEnum;

use function addcslashes;
use function array_diff_key;
use function array_flip;
use function array_is_list;
use function count;
use function get_debug_type;
use function get_resource_type;
use function implode;
use function in_array;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_null;
use function is_object;
use function is_resource;
use function is_string;
use function mb_ord;
use function mb_strlen;
use function mb_substr;
use function ord;
use function preg_match;
use function preg_replace_callback;
use function spl_object_id;
use function sprintf;
use function str_starts_with;
use function strrpos;
use function strtr;
use function substr;
use function trim;

/**
 * @internal
 */
final class ExceptionValueFormatter
{
    private const DEFAULT_MAX_STRING_LENGTH = 20;
    private const DEFAULT_MAX_DEPTH = 2;
    private const DEFAULT_MAX_ITEMS = 5;

    private const SENSITIVE_KEY_PATTERN = '/(pass(word|wd)?|secret|token|api[_-]?key|secret[_-]?key|private[_-]?key|access[_-]?key|auth|credential|private|salt|dsn|signature)/i';

    private const CONTROL_CHAR_MAP = [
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

    /**
     * @param false|positive-int $maxStringLength max string length (`false` to not truncate, `<= 0` for default)
     * @param non-negative-int   $maxDepth
     * @param positive-int       $maxItems
     * @param list<string>       $skipEscapeChar
     */
    public static function formatValue(
        mixed $value,
        false|int $maxStringLength = self::DEFAULT_MAX_STRING_LENGTH,
        int $maxDepth = self::DEFAULT_MAX_DEPTH,
        int $maxItems = self::DEFAULT_MAX_ITEMS,
        array $skipEscapeChar = [],
    ): string {
        $visitedObjects = [];

        return self::doFormat($value, 0, $maxStringLength, $maxDepth, $maxItems, $skipEscapeChar, $visitedObjects);
    }

    /**
     * @param non-negative-int   $depth
     * @param false|positive-int $maxStringLength
     * @param non-negative-int   $maxDepth
     * @param positive-int       $maxItems
     * @param list<string>       $skipEscapeChar
     * @param array<int, true>   $visitedObjects
     */
    private static function doFormat(
        mixed $value,
        int $depth,
        false|int $maxStringLength,
        int $maxDepth,
        int $maxItems,
        array $skipEscapeChar,
        array &$visitedObjects,
    ): string {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string) $value,
            is_string($value) => self::formatString($value, $depth, $maxStringLength, $skipEscapeChar),
            is_resource($value) => sprintf('resource(%s)', get_resource_type($value)),
            $value instanceof UnitEnum => sprintf('\%s::%s', $value::class, $value->name),
            $value instanceof Closure => 'Closure()',
            is_array($value) => self::formatArray($value, $depth, $maxStringLength, $maxDepth, $maxItems, $skipEscapeChar, $visitedObjects),
            is_object($value) => self::formatObject($value, $depth, $maxStringLength, $maxDepth, $maxItems, $skipEscapeChar, $visitedObjects),
            default => get_debug_type($value),
        };
    }

    /**
     * @param non-negative-int   $depth
     * @param false|positive-int $maxStringLength
     * @param list<string>       $skipEscapeChar
     */
    private static function formatString(string $value, int $depth, false|int $maxStringLength, array $skipEscapeChar): string
    {
        if (0 === $depth) {
            if ('' === $value) {
                return 'empty string';
            }

            $isSpacesOnly = preg_match('/^\p{Zs}+$/u', $value);

            if (1 === $isSpacesOnly || (false === $isSpacesOnly && '' === trim($value, ' '))) {
                return sprintf('whitespace string (length: %d)', mb_strlen($value));
            }
        }

        if (false === $maxStringLength) {
            $truncated = $value;
        } else {
            $limit = $maxStringLength <= 0
                ? self::DEFAULT_MAX_STRING_LENGTH
                : $maxStringLength;

            $truncated = mb_strlen($value) <= $limit
                ? $value
                : mb_substr($value, 0, $limit).'...';
        }

        $escaped = self::escapeControlCharacters($truncated, $skipEscapeChar);

        return 0 === $depth
            ? sprintf('string "%s"', $escaped)
            : sprintf('"%s"', $escaped);
    }

    /**
     * @param array<mixed>       $array
     * @param non-negative-int   $depth
     * @param false|positive-int $maxStringLength
     * @param non-negative-int   $maxDepth
     * @param positive-int       $maxItems
     * @param list<string>       $skipEscapeChar
     * @param array<int, true>   $visitedObjects
     */
    private static function formatArray(
        array $array,
        int $depth,
        false|int $maxStringLength,
        int $maxDepth,
        int $maxItems,
        array $skipEscapeChar,
        array &$visitedObjects,
    ): string {
        if ([] === $array) {
            return '[]';
        }

        if ($depth >= $maxDepth) {
            return sprintf('array(%d)', count($array));
        }

        $items = [];
        $isList = array_is_list($array);
        $count = 0;

        foreach ($array as $key => $item) {
            if ($count >= $maxItems) {
                $items[] = sprintf('... (%d more)', count($array) - $maxItems);

                break;
            }

            $formattedItem = is_string($key) && self::isSensitiveKey($key)
                ? '"***"'
                : self::doFormat($item, $depth + 1, $maxStringLength, $maxDepth, $maxItems, $skipEscapeChar, $visitedObjects);

            $items[] = $isList
                ? $formattedItem
                : sprintf(
                    '%s => %s',
                    self::doFormat($key, $depth + 1, $maxStringLength, $maxDepth, $maxItems, $skipEscapeChar, $visitedObjects),
                    $formattedItem,
                );

            ++$count;
        }

        return sprintf('[%s]', implode(', ', $items));
    }

    /**
     * @param non-negative-int   $depth
     * @param false|positive-int $maxStringLength
     * @param non-negative-int   $maxDepth
     * @param positive-int       $maxItems
     * @param list<string>       $skipEscapeChar
     * @param array<int, true>   $visitedObjects
     */
    private static function formatObject(
        object $object,
        int $depth,
        false|int $maxStringLength,
        int $maxDepth,
        int $maxItems,
        array $skipEscapeChar,
        array &$visitedObjects,
    ): string {
        $className = $object::class;
        $objectId = spl_object_id($object);

        if (isset($visitedObjects[$objectId])) {
            return sprintf('\%s#%d (*RECURSION*)', $className, $objectId);
        }

        if ($depth >= $maxDepth) {
            return sprintf('\%s#%d {...}', $className, $objectId);
        }

        $visitedObjects[$objectId] = true;

        $rawProperties = (array) $object;
        $properties = [];
        $count = 0;

        foreach ($rawProperties as $rawKey => $propValue) {
            if ($count >= $maxItems) {
                $properties[] = sprintf('... (%d more)', count($rawProperties) - $maxItems);

                break;
            }

            [$visibility, $cleanName] = self::parsePropertyName((string) $rawKey);
            $displayName = '' !== $visibility ? $visibility.' '.$cleanName : $cleanName;

            $formattedProp = self::isSensitiveKey($cleanName)
                ? '"***"'
                : self::doFormat($propValue, $depth + 1, $maxStringLength, $maxDepth, $maxItems, $skipEscapeChar, $visitedObjects);

            $properties[] = sprintf('%s: %s', $displayName, $formattedProp);
            ++$count;
        }

        unset($visitedObjects[$objectId]);

        if ([] === $properties) {
            return sprintf('\%s#%d {}', $className, $objectId);
        }

        return sprintf('\%s#%d {%s}', $className, $objectId, implode(', ', $properties));
    }

    /**
     * @return array{0: ''|'private'|'protected', 1: string}
     */
    private static function parsePropertyName(string $rawKey): array
    {
        if (str_starts_with($rawKey, "\0*\0")) {
            return ['protected', substr($rawKey, 3)];
        }

        if (str_starts_with($rawKey, "\0")) {
            $lastNullPos = strrpos($rawKey, "\0");

            if (false !== $lastNullPos) {
                return ['private', substr($rawKey, $lastNullPos + 1)];
            }
        }

        return ['', $rawKey];
    }

    /**
     * @param list<string> $skipEscapeChar
     */
    private static function escapeControlCharacters(string $value, array $skipEscapeChar): string
    {
        $map = [] !== $skipEscapeChar
            ? array_diff_key(self::CONTROL_CHAR_MAP, array_flip($skipEscapeChar))
            : self::CONTROL_CHAR_MAP;

        $escaped = [] !== $map ? strtr($value, $map) : $value;

        $result = preg_replace_callback(
            '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]|(?![ ])\p{Zs}/u',
            static function (array $matches) use ($skipEscapeChar): string {
                $char = $matches[0];

                if (in_array($char, $skipEscapeChar, true)) {
                    return $char;
                }

                $codePoint = mb_ord($char);

                return false !== $codePoint
                    ? sprintf('\u{%04X}', $codePoint)
                    : sprintf('\x%02X', ord($char));
            },
            $escaped,
        );

        return $result ?? addcslashes($escaped, "\0..\37\177..\377");
    }

    private static function isSensitiveKey(string $key): bool
    {
        return 1 === preg_match(self::SENSITIVE_KEY_PATTERN, $key);
    }
}

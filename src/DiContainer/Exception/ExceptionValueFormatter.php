<?php

declare(strict_types=1);

namespace Kaspi\DiContainer\Exception;

use Closure;
use Kaspi\DiContainer\SensitiveProperty;
use ReflectionClass;
use ReflectionFunction;
use ReflectionObject;
use ReflectionProperty;
use SensitiveParameter;
use stdClass;
use UnitEnum;

use function addcslashes;
use function array_diff_key;
use function array_flip;
use function array_is_list;
use function basename;
use function count;
use function dechex;
use function get_debug_type;
use function get_object_vars;
use function get_resource_type;
use function gettype;
use function implode;
use function is_string;
use function mb_ord;
use function mb_strlen;
use function mb_substr;
use function ord;
use function preg_match;
use function preg_replace_callback;
use function spl_object_id;
use function str_contains;
use function str_pad;
use function strlen;
use function strpos;
use function strtoupper;
use function strtr;
use function substr;
use function trim;

use const STR_PAD_LEFT;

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

    /** @var array<int, true> */
    private array $visitedObjects = [];

    /** @var array<string, bool> */
    private array $sensitiveKeyCache = [];

    /**
     * @var false|positive-int
     */
    private readonly false|int $maxStringLength;

    /**
     * @var array<string, string>
     */
    private readonly array $escapeMap;

    /**
     * @var array<string, int>
     */
    private readonly array $skipFlipped;

    /**
     * @param false|int        $maxStringLength max string length (`false` to not truncate, `<= 0` for default)
     * @param non-negative-int $maxDepth
     * @param positive-int     $maxItems
     * @param list<string>     $skipEscapeChar
     */
    private function __construct(
        false|int $maxStringLength,
        private readonly int $maxDepth = self::DEFAULT_MAX_DEPTH,
        private readonly int $maxItems = self::DEFAULT_MAX_ITEMS,
        array $skipEscapeChar = [],
    ) {
        $calculatedMaxStringLength = false;

        if (false !== $maxStringLength) {
            $calculatedMaxStringLength = $maxStringLength <= 0
                ? self::DEFAULT_MAX_STRING_LENGTH
                : $maxStringLength;
        }

        $this->maxStringLength = $calculatedMaxStringLength;

        $this->skipFlipped = [] !== $skipEscapeChar ? array_flip($skipEscapeChar) : [];
        $this->escapeMap = [] !== $this->skipFlipped
            ? array_diff_key(self::CONTROL_CHAR_MAP, $this->skipFlipped)
            : self::CONTROL_CHAR_MAP;
    }

    /**
     * @param false|int        $maxStringLength max string length (`false` to not truncate, `<= 0` for default)
     * @param non-negative-int $maxDepth
     * @param positive-int     $maxItems
     * @param list<string>     $skipEscapeChar
     */
    public static function formatValue(
        mixed $value,
        false|int $maxStringLength = self::DEFAULT_MAX_STRING_LENGTH,
        int $maxDepth = self::DEFAULT_MAX_DEPTH,
        int $maxItems = self::DEFAULT_MAX_ITEMS,
        array $skipEscapeChar = [],
    ): string {
        return (new self($maxStringLength, $maxDepth, $maxItems, $skipEscapeChar))
            ->doFormat($value, 0)
        ;
    }

    /**
     * @param false|int    $maxStringLength max string length (`false` to not truncate, `<= 0` for default)
     * @param list<string> $skipEscapeChar
     */
    public static function formatStr(
        string $value,
        false|int $maxStringLength = false,
        array $skipEscapeChar = ['\\'],
    ): string {
        return (new self($maxStringLength, skipEscapeChar: $skipEscapeChar))
            ->formatString($value, 0, false)
        ;
    }

    private function sensitiveKey(string $key): bool
    {
        return $this->sensitiveKeyCache[$key] ??= 1 === preg_match(self::SENSITIVE_KEY_PATTERN, $key);
    }

    /**
     * @param non-negative-int $depth
     */
    private function doFormat(mixed $value, int $depth): string
    {
        return match (gettype($value)) {
            'NULL' => 'null',
            'boolean' => $value ? 'true' : 'false',
            'integer', 'double' => (string) $value,
            'string' => $this->formatString($value, $depth),
            'array' => $this->formatArray($value, $depth),
            'object' => $this->formatObject($value, $depth),
            'resource', 'resource (closed)' => 'resource('.get_resource_type($value).')',
            default => get_debug_type($value),
        };
    }

    /**
     * @param non-negative-int $depth
     */
    private function formatString(string $value, int $depth, bool $withTypePrefix = true): string
    {
        if (0 === $depth) {
            if ('' === $value) {
                return 'empty string';
            }

            if ('' === trim($value, ' ')) {
                return 'whitespace string (length: '.strlen($value).')';
            }

            if (ord($value[0]) >= 0x80 && 1 === preg_match('/^\p{Zs}+$/u', $value)) {
                return 'whitespace string (length: '.mb_strlen($value).')';
            }
        }

        if (false === $this->maxStringLength) {
            $truncated = $value;
        } else {
            $limit = $this->maxStringLength;
            $byteLen = strlen($value);

            if ($byteLen <= $limit) {
                $truncated = $value;
            } else {
                $charLen = mb_strlen($value);
                if ($charLen <= $limit) {
                    $truncated = $value;
                } elseif ($byteLen === $charLen) {
                    $truncated = substr($value, 0, $limit).'...';
                } else {
                    $truncated = mb_substr($value, 0, $limit).'...';
                }
            }
        }

        $escaped = $this->escapeControlCharacters($truncated);

        return 0 === $depth && $withTypePrefix
            ? 'string "'.$escaped.'"'
            : '"'.$escaped.'"';
    }

    /**
     * @param array<mixed>     $array
     * @param non-negative-int $depth
     */
    private function formatArray(array $array, int $depth): string
    {
        if ([] === $array) {
            return '[]';
        }

        $total = count($array);
        if ($depth >= $this->maxDepth) {
            return 'array('.$total.')';
        }

        $items = [];
        $isList = array_is_list($array);
        $count = 0;
        $nextDepth = $depth + 1;

        foreach ($array as $key => $item) {
            if ($count >= $this->maxItems) {
                $items[] = '... ('.($total - $this->maxItems).' more)';

                break;
            }

            $formattedItem = is_string($key) && $this->sensitiveKey($key)
                ? '"***"'
                : $this->doFormat($item, $nextDepth);

            $items[] = $isList
                ? $formattedItem
                : $this->doFormat($key, $nextDepth).' => '.$formattedItem;

            ++$count;
        }

        return '['.implode(', ', $items).']';
    }

    /**
     * @param non-negative-int $depth
     */
    private function formatObject(object $object, int $depth): string
    {
        if ($object instanceof UnitEnum) {
            return '\\'.$object::class.'::'.$object->name;
        }

        if ($object instanceof Closure) {
            return self::formatClosure($object);
        }

        $objectId = spl_object_id($object);
        $ownClass = $object::class;

        if (stdClass::class === $ownClass) {
            $prefix = '\stdClass#'.$objectId;

            if (isset($this->visitedObjects[$objectId])) {
                return $prefix.' (*RECURSION*)';
            }

            if ($depth >= $this->maxDepth) {
                return $prefix.' {...}';
            }

            $vars = get_object_vars($object);
            if ([] === $vars) {
                return $prefix.' {}';
            }

            $this->visitedObjects[$objectId] = true;
            $properties = [];
            $count = 0;
            $totalProps = count($vars);
            $nextDepth = $depth + 1;

            foreach ($vars as $name => $val) {
                if ($count >= $this->maxItems) {
                    $properties[] = '... ('.($totalProps - $this->maxItems).' more)';

                    break;
                }

                $nameStr = (string) $name;
                $formattedProp = $this->sensitiveKey($nameStr)
                    ? '"***"'
                    : $this->doFormat($val, $nextDepth);

                $properties[] = $nameStr.': '.$formattedProp;
                ++$count;
            }

            unset($this->visitedObjects[$objectId]);

            return $prefix.' {'.implode(', ', $properties).'}';
        }

        $reflection = new ReflectionObject($object);
        $prefix = self::formatClassName($reflection).'#'.$objectId;

        if (isset($this->visitedObjects[$objectId])) {
            return $prefix.' (*RECURSION*)';
        }

        if ($depth >= $this->maxDepth) {
            return $prefix.' {...}';
        }

        $this->visitedObjects[$objectId] = true;

        $ownProperties = self::getOwnProperties($reflection);
        $totalProps = count($ownProperties);

        if (0 === $totalProps) {
            unset($this->visitedObjects[$objectId]);

            return $prefix.' {}';
        }

        $properties = [];
        $count = 0;
        $nextDepth = $depth + 1;

        foreach ($ownProperties as $ownProperty) {
            if ($count >= $this->maxItems) {
                $properties[] = '... ('.($totalProps - $this->maxItems).' more)';

                break;
            }

            if (!$ownProperty->isInitialized($object)) {
                $formattedProp = 'uninitialized';
            } elseif ($this->sensitiveKey($ownProperty->name) || self::isPropertySensitive($ownProperty)) {
                $formattedProp = '"***"';
            } else {
                $formattedProp = $this->doFormat($ownProperty->getValue($object), $nextDepth);
            }

            $visibilityPrefix = match (true) {
                $ownProperty->isPrivate() => 'private ',
                $ownProperty->isProtected() => 'protected ',
                default => '',
            };

            $properties[] = $visibilityPrefix.$ownProperty->name.': '.$formattedProp;
            ++$count;
        }

        unset($this->visitedObjects[$objectId]);

        return $prefix.' {'.implode(', ', $properties).'}';
    }

    /**
     * @return list<ReflectionProperty>
     */
    private static function getOwnProperties(ReflectionObject $reflection): array
    {
        $result = [];

        foreach ($reflection->getProperties() as $prop) {
            if ($prop->isStatic()) {
                continue;
            }

            if ($prop->isDefault() && $prop->getDeclaringClass()->getName() !== $reflection->getName()) {
                continue;
            }

            $result[] = $prop;
        }

        return $result;
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private static function formatClassName(ReflectionClass $reflection): string
    {
        if ($reflection->isAnonymous()) {
            return self::formatAnonymousClassName($reflection);
        }

        return '\\'.$reflection->getName();
    }

    /**
     * @param ReflectionClass<object> $reflection
     */
    private static function formatAnonymousClassName(ReflectionClass $reflection): string
    {
        $parent = $reflection->getParentClass();

        if (false !== $parent) {
            $baseType = '\\'.$parent->getName();
        } elseif ([] !== ($interfaces = $reflection->getInterfaceNames())) {
            $prefixed = [];
            foreach ($interfaces as $name) {
                $prefixed[] = '\\'.$name;
            }
            $baseType = implode('&', $prefixed);
        } else {
            $baseType = 'class';
        }

        $file = false === $reflection->getFileName() ? '?' : basename($reflection->getFileName());
        $line = false === $reflection->getStartLine() ? '?' : (string) $reflection->getStartLine();

        return $baseType.'@anonymous('.$file.':'.$line.')';
    }

    private function escapeControlCharacters(string $value): string
    {
        $escaped = [] !== $this->escapeMap ? strtr($value, $this->escapeMap) : $value;

        if (1 !== preg_match('/[^\x20-\x7E]/', $escaped)) {
            return $escaped;
        }

        $skipFlipped = $this->skipFlipped;

        $result = preg_replace_callback(
            '/[\p{Cc}\p{Cf}\p{Zl}\p{Zp}]|(?! )\p{Zs}/u',
            static function (array $matches) use ($skipFlipped): string {
                $char = $matches[0];

                if (isset($skipFlipped[$char])) {
                    return $char;
                }

                $codePoint = mb_ord($char);

                return false !== $codePoint
                    ? '\u{'.strtoupper(str_pad(dechex($codePoint), 4, '0', STR_PAD_LEFT)).'}'
                    : '\x'.strtoupper(str_pad(dechex(ord($char)), 2, '0', STR_PAD_LEFT));
            },
            $escaped,
        );

        return $result ?? addcslashes($escaped, "\0..\37\177..\377");
    }

    private static function isPropertySensitive(ReflectionProperty $property): bool
    {
        if ([] !== $property->getAttributes(SensitiveProperty::class)) {
            return true;
        }

        if ($property->isPromoted()) {
            $constructor = $property->getDeclaringClass()->getConstructor();

            if (null !== $constructor) {
                foreach ($constructor->getParameters() as $parameter) {
                    if ($parameter->getName() === $property->getName()) {
                        return [] !== $parameter->getAttributes(SensitiveParameter::class);
                    }
                }
            }
        }

        return false;
    }

    private static function formatClosure(Closure $closure): string
    {
        $reflection = new ReflectionFunction($closure);
        $name = $reflection->getName();

        if (!str_contains($name, '{closure')) {
            $class = $reflection->getClosureCalledClass() ?? $reflection->getClosureScopeClass();

            if (null !== $class) {
                $pos = strpos($name, '::');
                $methodName = false !== $pos ? substr($name, $pos + 2) : $name;

                return '\Closure('.self::formatClassName($class).'::'.$methodName.')';
            }

            return '\Closure(\\'.$name.')';
        }

        $fileName = $reflection->getFileName();

        if (false === $fileName || str_contains($fileName, "eval()'d code")) {
            return '\Closure(?:?)';
        }

        $line = false === $reflection->getStartLine() ? '?' : $reflection->getStartLine();

        return '\Closure('.basename($fileName).':'.$line.')';
    }
}

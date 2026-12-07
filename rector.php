<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php74\Rector\Property\RestoreDefaultNullToNullableTypePropertyRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
    ])
    // uncomment to reach your current PHP version
    ->withPhpSets()
    ->withImportNames()
    ->withTypeCoverageLevel(0)
    ->withDeadCodeLevel(0)
    ->withCodeQualityLevel(0)
    ->withSkip([
        StringClassNameToClassConstantRector::class => [
            __DIR__.'/src/DiContainer/Compiler/CompilableDefinition/TaggedAsEntry.php',
        ],
        RestoreDefaultNullToNullableTypePropertyRector::class => [
            __DIR__.'/src/DiContainer/Parameters/SourceParameterItem.php',
        ],
    ])
;

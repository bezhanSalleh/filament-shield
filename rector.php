<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use RectorLaravel\Rector\StaticCall\DispatchToHelperFunctionsRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        laravelCodeQuality: true,
        laravelCollection: true,
        laravelTypeDeclarations: true,
    )
    ->withSkip([
        DispatchToHelperFunctionsRector::class,
        StringClassNameToClassConstantRector::class => [
            __DIR__ . '/src/Commands',
        ],
    ])
    ->withPhpSets();

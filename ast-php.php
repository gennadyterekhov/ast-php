#!/usr/bin/env php
<?php

declare(strict_types=1);

use PhpParser\ParserFactory;

try {
    if ($argc !== 2) {
        throw new InvalidArgumentException('usage: ast-php FILE');
    }

    require __DIR__ . '/vendor/autoload.php';

    $source = @file_get_contents($argv[1]);
    if ($source === false) {
        throw new RuntimeException("Cannot read {$argv[1]}");
    }

    $tree = (new ParserFactory())->createForHostVersion()->parse($source);
    echo json_encode($tree, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}

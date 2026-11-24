#!/usr/bin/env php
<?php

declare(strict_types=1);

use PhpParser\Parser;
use PhpParser\ParserFactory;

function parseFile(Parser $parser, string $path): ?array
{
    $source = @file_get_contents($path);
    if ($source === false) {
        throw new RuntimeException("Cannot read {$path}");
    }

    try {
        return $parser->parse($source);
    } catch (PhpParser\Error $error) {
        throw new RuntimeException("{$path}: {$error->getMessage()}", previous: $error);
    }
}

function parseDirectory(Parser $parser, string $path): object
{
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
    );
    $trees = [];
    foreach ($files as $file) {
        if (!$file->isLink() && $file->isFile() && $file->getExtension() === 'php') {
            $key = str_replace(DIRECTORY_SEPARATOR, '/', $files->getSubIterator()->getSubPathname());
            $trees[$key] = parseFile($parser, $file->getPathname());
        }
    }
    ksort($trees, SORT_STRING);
    return (object) $trees;
}

try {
    if ($argc !== 2) {
        throw new InvalidArgumentException('usage: ast-php FILE|DIR');
    }

    require __DIR__ . '/vendor/autoload.php';

    $path = $argv[1];
    $parser = (new ParserFactory())->createForHostVersion();
    $tree = is_dir($path) ? parseDirectory($parser, $path) : parseFile($parser, $path);
    echo json_encode($tree, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}

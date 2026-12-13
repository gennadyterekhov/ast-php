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

function encodeJson(mixed $value): string
{
    // PHP literals can contain arbitrary bytes even in UTF-8 source files.
    return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE);
}

function writeJson($stream, string $json): void
{
    if (fwrite($stream, $json) !== strlen($json)) {
        throw new RuntimeException('Cannot write directory JSON');
    }
}

function directoryFiles(string $path, bool $includeVendor): array
{
    $directories = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);
    $files = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            $directories,
            static fn (SplFileInfo $file): bool =>
                $includeVendor || $file->getFilename() !== 'vendor' || !$file->isDir(),
        ),
    );
    $paths = [];
    foreach ($files as $file) {
        if (!$file->isLink() && $file->isFile() && $file->getExtension() === 'php') {
            $relativePath = $files->getSubIterator()->getInnerIterator()->getSubPathname();
            $key = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $paths[$key] = $file->getPathname();
        }
    }
    ksort($paths, SORT_STRING);
    return $paths;
}

function outputFiles(Parser $parser, array $paths, bool $withDiagnostics = false): void
{
    // Keep stdout empty until every file has been parsed and encoded.
    $output = tmpfile();
    if ($output === false) {
        throw new RuntimeException('Cannot create temporary file for directory JSON');
    }
    try {
        writeJson($output, $withDiagnostics ? '{"trees":{' : '{');
        $separator = '';
        $errors = [];
        foreach ($paths as $key => $file) {
            try {
                $tree = parseFile($parser, $file);
            } catch (RuntimeException $error) {
                if (!$withDiagnostics) {
                    throw $error;
                }
                $cause = $error->getPrevious();
                $errors[$key] = [$cause instanceof PhpParser\Error
                    ? sprintf('%s:%d: %s', $file, $cause->getStartLine(), $cause->getRawMessage())
                    : "$file: could not read source file"];
                continue;
            }
            writeJson($output, $separator . json_encode($key, JSON_THROW_ON_ERROR) . ':');
            writeJson($output, encodeJson($tree));
            $separator = ',';
        }
        $end = $withDiagnostics ? '},"errors":' . encodeJson((object) $errors) . '}' : '}';
        writeJson($output, $end . PHP_EOL);
        if (!rewind($output) || stream_copy_to_stream($output, STDOUT) === false) {
            throw new RuntimeException('Cannot send directory JSON to stdout');
        }
    } finally {
        fclose($output);
    }
}

function run(array $args): void
{
    if ($args === ['--files-from-stdin'] || $args === ['--project-files']) {
        require __DIR__ . '/vendor/autoload.php';
        $files = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
        $parser = (new ParserFactory())->createForHostVersion();
        outputFiles($parser, array_combine($files, $files), $args[0] === '--project-files');
        return;
    }
    $flag = array_search('--include-vendor', $args, true);
    $includeVendor = $flag !== false;
    if ($includeVendor) {
        unset($args[$flag]);
    }
    if (count($args) !== 1 || in_array('--include-vendor', $args, true)) {
        throw new InvalidArgumentException('usage: ast-php [--include-vendor] FILE|DIR');
    }

    require __DIR__ . '/vendor/autoload.php';

    $path = reset($args);
    $parser = (new ParserFactory())->createForHostVersion();
    if (is_dir($path)) {
        outputFiles($parser, directoryFiles($path, $includeVendor));
    } else {
        echo encodeJson(parseFile($parser, $path)), PHP_EOL;
    }
}

try {
    run(array_slice($argv, 1));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}

<?php

declare(strict_types=1);

try {
    if (!Phar::canWrite()) {
        throw new RuntimeException('Run the build with php -d phar.readonly=0 build-phar.php');
    }
    $vendor = __DIR__ . '/vendor';
    if (!is_file($vendor . '/autoload.php')) {
        throw new RuntimeException('Run composer install --no-dev before building');
    }
    $dist = __DIR__ . '/dist';
    if (!is_dir($dist) && !mkdir($dist, 0755, true) && !is_dir($dist)) {
        throw new RuntimeException('Cannot create dist directory');
    }

    $output = $dist . '/ast-php.phar';
    $temporary = $dist . '/.ast-php-' . bin2hex(random_bytes(8)) . '.phar';
    try {
        $archive = new Phar($temporary);
        $archive->startBuffering();

        $entryPoint = file_get_contents(__DIR__ . '/ast-php.php');
        if ($entryPoint === false) {
            throw new RuntimeException('Cannot read ast-php.php');
        }
        // The archive stub supplies the shebang for the executable.
        $archive->addFromString('ast-php.php', preg_replace('/\A#![^\n]*\n/', '', $entryPoint));

        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($vendor, FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->isFile()) {
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $files->getSubIterator()->getSubPathname());
                $archive->addFile($file->getPathname(), 'vendor/' . $relative);
            }
        }
        $archive->setStub(<<<'PHP'
#!/usr/bin/env php
<?php
Phar::mapPhar();
require 'phar://' . __FILE__ . '/ast-php.php';
__HALT_COMPILER();
PHP);
        $archive->setSignatureAlgorithm(Phar::SHA256);
        $archive->stopBuffering();
        unset($archive);

        if (!chmod($temporary, 0755) || !rename($temporary, $output)) {
            throw new RuntimeException('Cannot install the built PHAR in dist');
        }
    } finally {
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }
    echo "Built {$output}\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

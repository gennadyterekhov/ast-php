# ast-php

Export PHP syntax trees as JSON for [degra](https://github.com/gennadyterekhov/degra). The parser targets the PHP CLI's version.

```sh
composer install --no-dev
php ast-php.php /path/to/main.php
php ast-php.php /path/to/project > ast.json
php ast-php.php --include-vendor /path/to/project > ast-with-vendor.json
```

A file produces a list of PHP AST statements. A directory produces an object keyed by slash-separated paths relative to that directory. The walk includes regular `.php` files and skips `vendor` subdirectories by default. Invalid UTF-8 in AST string values is replaced with U+FFFD.

`--files-from-stdin` reads a JSON array of paths and returns a path-to-AST object. `--project-files` reads the same manifest and returns `trees` and per-file `errors`. Relative manifest paths are resolved from the working directory. Command errors go to stderr with exit code 2.

## Executable PHAR

With the Composer dependencies installed, build and run the archive:

```sh
php -d phar.readonly=0 build-phar.php
./dist/ast-php.phar /path/to/project
```

The archive bundles the Composer dependencies and requires PHP CLI with the Phar extension. To install it as `ast-php`, copy it to a directory on your `PATH` and retain its executable bit.

Run the UTF-8 regression test with `python3 tests/test_invalid_utf8.py`.

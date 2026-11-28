# ast-php

`ast-php` принимает путь к PHP-файлу или каталогу и выводит AST в JSON. При обходе каталога ключи JSON — пути относительно него. Подкаталоги `vendor` пропускаются по умолчанию. Флаг `--include-vendor` включает их в обход.

Некорректные последовательности UTF-8 в строковых значениях AST заменяются на `U+FFFD`, чтобы вывод оставался валидным JSON.

## Сборка исполняемого PHAR

Выполните в каталоге `ast-php`:

```sh
composer install --no-dev
php -d phar.readonly=0 build-phar.php
```

Сборка создаёт исполняемый файл `dist/ast-php.phar` со всеми PHP-зависимостями внутри. Для запуска нужен PHP CLI с расширением Phar. Composer и отдельная папка `vendor` нужны только при сборке.

```sh
./dist/ast-php.phar /path/to/project
```

Чтобы вызывать команду из любой папки, установите её, например, в `~/.local/bin`:

```sh
mkdir -p "$HOME/.local/bin"
install -m 755 dist/ast-php.phar "$HOME/.local/bin/ast-php"
export PATH="$HOME/.local/bin:$PATH"
```

После установки относительные пути разрешаются от текущего каталога:

```sh
cd /path/to/project
ast-php ./src
ast-php --include-vendor .
```

## Тесты

После установки зависимостей выполните `python3 tests/test_invalid_utf8.py` из каталога `ast-php`.

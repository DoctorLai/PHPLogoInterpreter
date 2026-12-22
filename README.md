# PHP Logo Interpreter

[![CI](https://github.com/doctorlai/PHPLogoInterpreter/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/doctorlai/PHPLogoInterpreter/actions/workflows/ci.yml)
[![Documentation](https://github.com/doctorlai/PHPLogoInterpreter/actions/workflows/deploy.yaml/badge.svg?branch=main)](https://github.com/doctorlai/PHPLogoInterpreter/actions/workflows/deploy.yaml)
[![PHP](https://img.shields.io/badge/PHP-8.2%20%E2%80%93%208.5-777bb4?logo=php&logoColor=white)](composer.json)
[![Node.js for development](https://img.shields.io/badge/Node.js%20tools-22%2B-417e38?logo=nodedotjs&logoColor=white)](.nvmrc)
[![Code style](https://img.shields.io/badge/code%20style-PSR--12-086958)](.php-cs-fixer.dist.php)
[![PRs welcome](https://img.shields.io/badge/PRs-welcome-086958)](CONTRIBUTING.md)
[![Privacy](https://img.shields.io/badge/privacy-local%20rendering-086958)](PRIVACY.md)

Draw on a PHP [GD](https://www.php.net/manual/en/book.image.php) image with Logo
turtle commands. Render a file at the command line or embed the interpreter in
a PHP application. Neither requires Node.js or Composer.

[Illustrated tutorial](https://doctorlai.github.io/PHPLogoInterpreter/) ·
[Logo examples](examples/) · [Command reference](#logo-syntax) ·
[Original online demo](https://steakovercooked.com/Software.Logo) ·
[Ask DeepWiki](https://deepwiki.com/doctorlai/PHPLogoInterpreter)

<details>
<summary>Repository activity and languages</summary>

[![Last commit](https://img.shields.io/github/last-commit/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter/commits/main/)
[![Commit activity](https://img.shields.io/github/commit-activity/m/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter/pulse)
[![Stars](https://img.shields.io/github/stars/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter)
[![Watchers](https://img.shields.io/github/watchers/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter)
[![Forks](https://img.shields.io/github/forks/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter/forks)
[![Open issues](https://img.shields.io/github/issues/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter/issues)
[![Open pull requests](https://img.shields.io/github/issues-pr/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter/pulls)
[![Repository size](https://img.shields.io/github/repo-size/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter)
[![Top language](https://img.shields.io/github/languages/top/doctorlai/PHPLogoInterpreter)](https://github.com/doctorlai/PHPLogoInterpreter)
[![PHP share](https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fdoctorlai%2FPHPLogoInterpreter%2Fbadges%2Fphp.json)](https://github.com/doctorlai/PHPLogoInterpreter/tree/badges)
[![JavaScript share](https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fdoctorlai%2FPHPLogoInterpreter%2Fbadges%2Fjavascript.json)](https://github.com/doctorlai/PHPLogoInterpreter/tree/badges)
[![License: MIT](https://img.shields.io/badge/license-MIT-086958)](LICENSE)

</details>

## Render a PNG

Use PHP 8.2 or later in the 8.x series with GD and PNG support. On Debian or
Ubuntu, install `php-cli` and `php-gd` for the same PHP version. Check that
`php --ri gd` shows `PNG Support => enabled`. From the project directory:

```sh
php bin/logo.php examples/flower.logo > flower.png
printf 'ht repeat 5 [fd 100 rt 144]\n' | php bin/logo.php > star.png
```

The [CLI](bin/logo.php) reads a file or standard input (`-`), writes a 720 × 600
PNG to standard output, and sends diagnostics to standard error. It exits with
`0` on success, `1` for an interpreter or rendering error, or `2` for incorrect
usage or an unreadable file. The shell may create an empty output file on error.

For a version with status and timing printed on the image, run
`php sample.php > star.png`. To preview [the sample](sample.php) in a browser,
run `php -S 127.0.0.1:8000` in the repository root and visit
[localhost](http://127.0.0.1:8000/sample.php).

## Draw from PHP

Save this script in the repository root and run it with PHP. It writes a blue
square centered on a white canvas.

```php
<?php

require_once __DIR__ . '/src/class.logo.parser.php';

$image = imagecreatetruecolor(360, 240);
if ($image === false) {
    throw new RuntimeException('Could not create the drawing surface.');
}

$canvas = new Logo($image);
$parser = new LogoParser($canvas);
$result = $parser->parse('ht setpc :blue pu setxy -40 -40 pd repeat 4 [fd 80 rt 90]');

if ($result !== LOGO_OK) {
    throw new RuntimeException($parser->getMsg($result));
}
foreach ($parser->getWarnings() as $warning) {
    error_log($warning);
}
if (!imagepng($image, __DIR__ . '/square.png')) {
    throw new RuntimeException('Could not write square.png.');
}
```

The library lives in [src/](src/). Its [parser entry point](src/class.logo.parser.php)
loads its dependencies. After `composer install`, you can use
`require_once __DIR__ . '/vendor/autoload.php';` instead. The
[canvas](src/class.logo.php) draws directly into the supplied image.

`parse()` returns `LOGO_OK` (`0`) on success. On failure, `getMsg()` includes
the row and column. Commands already executed are not rolled back. Warnings
are nonfatal: `getWarnings()` returns messages, while `printWarnings()` draws
them on the image. A second `parse()` keeps the drawing, turtle state and global
`MAKE` values, but starts with fresh warnings and procedure definitions.

## Logo syntax

Commands and names are case-insensitive. Separate arguments with whitespace.
Keep each numeric expression in one word, as in `rt 360/:sides`. Expressions
support decimals, parentheses, arithmetic including `%` and `**`, comparisons
such as `=`, `<>` and `<=`, integer bitwise `&`, `|`, `<<` and `>>`, and
logical `&&` and `||`. Use `;`, `#` or `//` for a line comment, or
`/* ... */` for a block comment.

```text
ht
to square :side
    repeat 4 [fd :side rt 90]
end
make "size 30
repeat 6 [square :size rt 60]
```

The turtle starts at the center, facing up, with the pen down. A small circle
marks its final position unless you use `HT`.

| Commands                                                | Behavior                                                                                                |
| ------------------------------------------------------- | ------------------------------------------------------------------------------------------------------- |
| `FD 40`, `BK 20`, `JUMP 10`                             | Move in pixels. `JUMP` leaves no line.                                                                  |
| `RT 90`, `LT 45`, `SETA 0`                              | Turn clockwise, turn counterclockwise, or set the heading in degrees.                                   |
| `PU`, `PD`, `PE`                                        | Lift the pen, draw normally, or erase with the screen color. `PD` restores the selected ink.            |
| `HT`, `ST`                                              | Hide or show the turtle.                                                                                |
| `SETPENSIZE 3`                                          | Set the width of lines and arcs in whole pixels, from 1 through the larger canvas dimension.            |
| `SETXY 10 20`, `SETX 10`, `SETY 20`, `HOME`             | Move to a position. `HOME` also resets the heading.                                                     |
| `SETPC :red`, `DOT`, `DOTXY 5 10`, `ARC 90 20`          | Set the pen color, draw a point, or draw an arc with an angle and radius.                               |
| `SETFC :blue`, `FILL`                                   | Choose a flood color and fill the region at the turtle.                                                 |
| `CLEAR`, `CS`                                           | Erase the drawing. `CS` also returns the turtle home.                                                   |
| `WINDOW`, `FENCE`, `WRAP`                               | Allow off-canvas movement (default), stop at the edge with a warning, or continue on the opposite side. |
| `REPEAT 5 [fd :repcount]`, `IF :size>5 [fd :size]`      | Repeat with a one-based counter or execute a group conditionally.                                       |
| `MAKE "size 30`, `LOCALMAKE "n 5`, `TO ... END`, `STOP` | Assign a global or procedure-local value, define a procedure, or return from it.                        |

- Logo position commands use positive Y upwards. The PHP `getY()` method and
  `:POSY` report the canvas offset in GD's direction, positive downwards.
- Colors `0` through `15` select the Logo palette. True-color images also
  accept packed RGB values in decimal, e.g. `1193046` for `#123456`. `SETSC`
  changes the background used by the next `CLEAR` or `CS`, not existing pixels.
- This is a graphics subset of Logo. `PRINT`, `WAIT`, `SLEEP`, `IMGW` and
  `IMGH` produce warnings rather than performing I/O or waiting. `FOREVER`
  with a positive argument runs its group once and warns.
- The parser checks elapsed time between steps (default 3 seconds;
  `setMaxTimeout()` accepts 1 to 5 seconds). This is not a sandbox or a hard
  limit on a single drawing operation. Run only trusted programs.

## Development

From a full checkout, install Composer 2, Node.js 22+, PHP XML and mbstring
extensions, and Xdebug 3. See [Contributing](CONTRIBUTING.md) for setup,
how coverage is counted, and how to edit the tutorial.

```sh
composer install
npm ci
npm run check
```

| Command                         | Result                                                                         |
| ------------------------------- | ------------------------------------------------------------------------------ |
| `npm run format`                | Format PHP, JavaScript, website files, translations and docs.                  |
| `npm run lint`                  | Check Composer metadata, style and JavaScript syntax.                          |
| `npm run test`                  | Run PHPUnit, including CLI and PNG integration tests.                          |
| `npm run coverage`              | Run the tests with Xdebug and require at least 80% in each reported category.  |
| `npm run build`                 | Build `dist/php-logo-interpreter.zip` and the static tutorial in `dist/site/`. |
| `npm run check` or `npm run ci` | Run lint, tests with coverage and the build.                                   |

For PHP-only changes, `composer check` runs PHP CS Fixer and PHPUnit without
Node or Xdebug. [CI](.github/workflows/ci.yml) tests PHP 8.2–8.5 and reports
coverage in the workflow summary and on eligible pull requests.

The tutorial has 25 [locale files](lang/), including Simplified and Traditional
Chinese. After building, preview it with `php -S 127.0.0.1:8000 -t dist/site`.
The preview images come from the actual [Logo programs](examples/), not an
in-browser reimplementation. The published tutorial's Google Analytics and
AdSense scripts are set in [docs/site.json](docs/site.json).

[Changelog](CHANGELOG.md) · [Support](SUPPORT.md) · [Security](SECURITY.md) ·
[Privacy](PRIVACY.md)

## Related project

[LogoTurtle](https://doctorlai.github.io/LogoTurtle/) is a free Chrome extension
for drawing with Logo, with a step-by-step tutorial.

## License

Released under the [MIT License](LICENSE).

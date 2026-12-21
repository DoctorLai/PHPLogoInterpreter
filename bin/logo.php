<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
// Standard output carries only PNG data.
ini_set('display_errors', 'stderr');

require_once dirname(__DIR__) . '/src/class.logo.parser.php';

$usage = "Usage: php bin/logo.php [program.logo|-] > drawing.png\nOmit the file or use - to read from stdin.\n";
$input = $argv[1] ?? '-';
if ($argc > 2) {
    fwrite(STDERR, $usage);
    exit(2);
}
if ($input === '--help' || $input === '-h') {
    echo $usage;
    exit;
}
if (!function_exists('imagepng')) {
    fwrite(STDERR, "PHP GD with PNG support is required.\n");
    exit(1);
}
if ($input !== '-' && (!is_file($input) || !is_readable($input))) {
    fwrite(STDERR, "Cannot read Logo file: $input\n");
    exit(2);
}

$source = $input === '-' ? stream_get_contents(STDIN) : file_get_contents($input);
if ($source === false) {
    fwrite(STDERR, "Could not read Logo source.\n");
    exit(1);
}
$image = imagecreatetruecolor(720, 600);
if ($image === false) {
    fwrite(STDERR, "Could not create the drawing surface.\n");
    exit(1);
}
$canvas = new Logo($image);
$parser = new LogoParser($canvas);
try {
    $result = $parser->parse($source);
} catch (Throwable $error) {
    fwrite(STDERR, 'Rendering failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
foreach ($parser->getWarnings() as $warning) {
    fwrite(STDERR, $warning . PHP_EOL);
}
if ($result !== LOGO_OK) {
    fwrite(STDERR, $parser->getMsg($result) . PHP_EOL);
    exit(1);
}
if (!imagepng($image)) {
    fwrite(STDERR, "Could not write the PNG image.\n");
    exit(1);
}

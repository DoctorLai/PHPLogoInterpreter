<?php

declare(strict_types=1);

require_once __DIR__ . '/src/class.logo.parser.php';

if (!function_exists('imagepng')) {
    throw new RuntimeException('The sample requires PHP GD with PNG support.');
}

$image = imagecreatetruecolor(720, 600);
if ($image === false) {
    throw new RuntimeException('Could not create the drawing surface.');
}

$canvas = new Logo($image);
$parser = new LogoParser($canvas);
$result = $parser->parse('repeat 5 [fd 100 rt 144]');
if ($result !== LOGO_OK) {
    throw new RuntimeException($parser->getMsg($result));
}

$y = $parser->printWarnings();
$font = $canvas->getFont();
$color = $canvas->getPC();
imagestring($image, $font, 0, $y, $parser->getMsg($result), $color);
imagestring($image, $font, 0, $y + imagefontheight($font), $parser->getMemAndTime(), $color);
imagestring($image, 4, 0, imagesy($image) - imagefontheight(4), '(C) 2007~ ZHIHUA, LAI', $color);

if (PHP_SAPI !== 'cli') {
    header('Content-Type: image/png');
}
if (!imagepng($image)) {
    throw new RuntimeException('Could not write the PNG image.');
}

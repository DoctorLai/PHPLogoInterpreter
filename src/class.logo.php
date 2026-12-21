<?php

define('LOGO_WRAP', 0);
define('LOGO_FENCE', 1);
define('LOGO_WINDOW', 2);

class Logo
{
    // X,Y Coordinates
    public int|float $_x;
    public int|float $_y;
    public GdImage $_im;
    // Width & Height
    public int $_imagex;
    public int $_imagey;
    public float $_half_ix;
    public float $_half_iy;
    // Colors
    public int|false $_pc;
    public int|false $_fc;
    public int|false $_sc;
    // Turtle status
    public bool $_draw;
    private bool $erasing = false;
    public int|float $_d;
    public bool $_st;
    // Fonts
    public int $_font;
    public int $_fontw;
    public int $_fonth;
    // Window
    public int $_win;

    public function __construct(&$im, int $r = 255, int $g = 255, int $b = 255, int $width = 720, int $height = 600)
    {
        if (!$im) {
            $im = imagecreate($width, $height);
            if ($im === false) {
                throw new RuntimeException('Could not create the drawing surface.');
            }
        }
        $this->_im = $im;
        $this->_imagex = imagesx($im);
        $this->_imagey = imagesy($im);
        $this->_half_ix = $this->_imagex * 0.5;
        $this->_half_iy = $this->_imagey * 0.5;
        $this->_d = 0;
        $this->_draw = true;
        $this->_sc = imagecolorallocate($im, $r, $g, $b);
        imagefill($im, 0, 0, $this->_sc);
        $this->_fc = imagecolorallocate($im, 0, 0, 255);
        $this->_pc = imagecolorallocate($im, 0, 0, 0);
        $this->_win = LOGO_WINDOW;
        $this->_x = 0;
        $this->_y = 0;
        $this->_st = true;
        $this->_font = 4;
        $this->_fontw = imagefontwidth(4);
        $this->_fonth = imagefontheight(4);
    }

    public function getFont(): int
    {
        return $this->_font;
    }

    public function isTrueColor(): bool
    {
        return imageistruecolor($this->_im);
    }

    public function setFont(int|float $d): void
    {
        $d = max(1, min(5, (int) $d));
        $this->_font = $d;
        $this->_fontw = imagefontwidth($d);
        $this->_fonth = imagefontheight($d);
    }

    public static function getRGB(int|float $rgb, &$r, &$g, &$b): void
    {
        $rgb = (int) $rgb;
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
    }

    public function printText(int|float $x, int|float $y, string $s, int $font = 0): int
    {
        $font = $font ?: $this->_font;
        imagestring($this->_im, $font, $this->getIXd($x), $this->getIYd($y), $s, $this->_pc);
        return imagefontheight($font);
    }

    public function printTextUp(int|float $x, int|float $y, string $s, int $font = 0): int
    {
        $font = $font ?: $this->_font;
        imagestringup($this->_im, $font, $this->getIXd($x), $this->getIYd($y), $s, $this->_pc);
        return imagefontwidth($font);
    }

    public function getImageX(): int
    {
        return $this->_imagex;
    }

    public function getImageY(): int
    {
        return $this->_imagey;
    }

    public function getImageHX(): float
    {
        return $this->_half_ix;
    }

    public function getImageHY(): float
    {
        return $this->_half_iy;
    }

    public function st(): void
    {
        $this->_st = true;
    }

    public function ht(): void
    {
        $this->_st = false;
    }

    public function getTurtle(): bool
    {
        return $this->_st;
    }

    public function drawTurtle(): void
    {
        if ($this->_st) {
            $t = $this->_draw;
            $erasing = $this->erasing;
            $this->pd();
            $this->arc(360, 3);
            $this->_draw = $t;
            $this->erasing = $erasing;
        }
    }

    public function home(): void
    {
        $this->_d = 0;
        $this->lineTo(0, 0, true);
    }

    public function getD(): int|float
    {
        return $this->_d;
    }

    public function setD(int|float $d): void
    {
        $this->_d = $d;
    }

    public function dot(): void
    {
        if ($this->_draw) {
            imagesetpixel($this->_im, $this->getIX(), $this->getIY(), $this->strokeColor());
        }
    }

    public function dotxy(int|float $x, int|float $y): void
    {
        if (!$this->_draw) {
            return;
        }
        $dr = $this->_draw;
        $dx = $this->_x;
        $dy = $this->_y;
        $this->pu();
        $this->setXY($x, $y);
        $this->_draw = $dr;
        $this->dot();
        $this->_x = $dx;
        $this->_y = $dy;
    }

    public function pixelxy(int|float $x, int|float $y): int
    {
        $xx = $this->getIXd($x);
        $yy = $this->getIYd($y);
        if (($xx >= 0) && ($yy >= 0) && ($xx < $this->_imagex) && ($yy < $this->_imagey)) {
            return imagecolorat($this->_im, $xx, $yy);
        }
        return 0;
    }

    public function pixel(): int
    {
        return $this->pixelxy($this->_x, $this->_y);
    }

    public function cs(): void
    {
        $this->clean();
        $this->setXY(0, 0);
        $this->_d = 0;
    }

    public function clear(): void
    {
        $this->clean();
    }

    public function setWrap(int $d): void
    {
        $this->_win = in_array($d, [LOGO_WRAP, LOGO_FENCE], true) ? $d : LOGO_WINDOW;
        if ($this->_win !== LOGO_WINDOW && $this->isOut()) {
            $this->setXY(0, 0);
        }
    }

    public function isWrap(): int
    {
        return $this->_win;
    }

    public function wrapX(int|float $x): int|float
    {
        $this->_crossPoint($this->_x, $this->_y, $x, $this->_y, $nx, $ny);
        return $nx;
    }

    public function wrapY(int|float $y): int|float
    {
        $this->_crossPoint($this->_x, $this->_y, $this->_x, $y, $nx, $ny);
        return $ny;
    }

    public function setX(int|float $x): void
    {
        $x = round($x);
        $this->_x = $this->wrapX($x);
    }

    public function setY(int|float $y): void
    {
        $y = round($y);
        $this->_y = $this->wrapY($y);
    }

    public function setXY(int|float $x, int|float $y): void
    {
        $this->_crossPoint($this->_x, $this->_y, $x, $y, $this->_x, $this->_y);
    }

    public function getX(): int|float
    {
        return $this->wrapX($this->_x);
    }

    public function getY(): int|float
    {
        return $this->wrapY($this->_y);
    }

    public function getIXd(int|float $d): int
    {
        return (int) (round($this->wrapX($d)) + $this->_half_ix);
    }

    public function getIYd(int|float $d): int
    {
        return (int) (round($this->wrapY($d)) + $this->_half_iy);
    }

    public function getIX(): int
    {
        return $this->getIXd($this->_x);
    }

    public function getIY(): int
    {
        return $this->getIYd($this->_y);
    }

    public function togglePenStatus(): void
    {
        $this->_draw = !$this->_draw;
    }

    public function penStatus(): bool
    {
        return $this->_draw;
    }

    public function drawLine(int|float $x1, int|float $y1, int|float $x2, int|float $y2): void
    {
        $k = $this->_draw;
        $this->_draw = true;
        $ox = $this->_x;
        $oy = $this->_y;
        $this->setXY($x1, $y1);
        try {
            $this->lineTo($x2, $y2);
        } finally {
            $this->setXY($ox, $oy);
            $this->_draw = $k;
        }
    }

    public function jump(int|float $d): void
    {
        $k = $this->_draw;
        $this->pu();
        $this->fd($d);
        $this->_draw = $k;
    }

    public function jmp(int|float $d): void
    {
        $this->jump($d);
    }

    public function turn(int|float $d): void
    {
        $this->rt($d);
    }

    public function arc(int|float $a, int|float $r): void
    {
        $a = round($a) % 360;
        $r = round($r);
        $s = 90;
        $e = $s + $a;
        if ($r < 0) {
            $r = -$r;
            $s = 270;
            $e = $s + $a;
        }
        if ($e < $s) {
            $t = $e;
            $e = $s;
            $s = $t;
        }
        $s += $this->_d;
        $e += $this->_d;
        if ($this->_draw) {
            imagearc(
                $this->_im,
                $this->getIX(),
                $this->getIY(),
                $r * 2,
                $r * 2,
                (int) $s,
                (int) $e,
                $this->strokeColor()
            );
        }
    }

    public function isOutXY(int|float $x, int|float $y): bool
    {
        return abs($x) > $this->_half_ix || abs($y) > $this->_half_iy;
    }

    public function isOut(): bool
    {
        return $this->isOutXY($this->_x, $this->_y);
    }

    public function isIn(): bool
    {
        return !$this->isOut();
    }

    public function isInXY(int|float $x, int|float $y): bool
    {
        return !$this->isOutXY($x, $y);
    }

    public function _crossPoint(int|float $sx, int|float $sy, int|float $ex, int|float $ey, &$fx, &$fy): void
    {
        if ($this->_win === LOGO_WINDOW || !$this->isOutXY($ex, $ey)) {
            $fx = $ex;
            $fy = $ey;
        } elseif ($this->_win === LOGO_FENCE) {
            [$fx, $fy] = $this->edgeIntersection($sx, $sy, $ex, $ey);
        } else {
            $fx = self::wrapCoordinate($ex, $this->_imagex);
            $fy = self::wrapCoordinate($ey, $this->_imagey);
        }
    }

    private static function wrapCoordinate(float $value, int $size): float
    {
        $value = fmod($value, $size);
        if ($value > $size / 2) {
            return $value - $size;
        }
        if ($value < -$size / 2) {
            return $value + $size;
        }
        return $value;
    }

    /** First edge on a segment leaving the canvas, and the translation to the opposite edge. */
    private function edgeIntersection(int|float $sx, int|float $sy, int|float $ex, int|float $ey): array
    {
        $x = max(-$this->_half_ix, min($this->_half_ix, $ex));
        $y = max(-$this->_half_iy, min($this->_half_iy, $ey));
        $tx = $x == $ex ? INF : ($x - $sx) / ($ex - $sx);
        $ty = $y == $ey ? INF : ($y - $sy) / ($ey - $sy);
        if ($tx < $ty) {
            return [$x, $sy + $tx * ($ey - $sy), 2 * $x, 0];
        }
        if ($ty < $tx) {
            return [$sx + $ty * ($ex - $sx), $y, 0, 2 * $y];
        }
        return [$x, $y, 2 * $x, 2 * $y];
    }

    private function drawSegment(int|float $x1, int|float $y1, int|float $x2, int|float $y2): void
    {
        imageline(
            $this->_im,
            $this->getIXd($x1),
            $this->getIYd($y1),
            $this->getIXd($x2),
            $this->getIYd($y2),
            $this->strokeColor()
        );
    }

    public function lineTo(int|float $x, int|float $y, bool $moveToPlace = false): void
    {
        if (($x == $this->_x) && ($y == $this->_y)) {
            return;
        }
        $sx = $this->_x;
        $sy = $this->_y;
        if ($this->_win === LOGO_FENCE) {
            $this->_crossPoint($sx, $sy, $x, $y, $x, $y);
        }
        if ($this->_draw) {
            while ($this->_win === LOGO_WRAP && $this->isOutXY($x, $y)) {
                [$edgeX, $edgeY, $dx, $dy] = $this->edgeIntersection($sx, $sy, $x, $y);
                if ($x - $dx == $x && $y - $dy == $y) {
                    throw new RangeException('Wrapped coordinates exceed floating-point precision.');
                }
                $this->drawSegment($sx, $sy, $edgeX, $edgeY);
                $sx = $edgeX - $dx;
                $sy = $edgeY - $dy;
                $x -= $dx;
                $y -= $dy;
            }
            $this->drawSegment($sx, $sy, $x, $y);
        }
        if ($moveToPlace) {
            $this->setXY($x, $y);
        }
    }

    public function setPC(int|float $d): void
    {
        $this->getRGB($d, $r, $g, $b);
        $this->setPCrgb($r, $g, $b);
    }

    public function setPCrgb(int $r, int $g, int $b): void
    {
        $this->_pc = imagecolorresolve($this->_im, $r, $g, $b);
    }

    public function setPenSize(int|float $pixels): void
    {
        if ($pixels < 1 || $pixels > max($this->_imagex, $this->_imagey) || (int) $pixels != $pixels) {
            throw new RangeException('Pen size must be a whole pixel count within the canvas dimensions.');
        }
        imagesetthickness($this->_im, (int) $pixels);
    }

    public function setFC(int|float $d): void
    {
        $this->getRGB($d, $r, $g, $b);
        $this->setFCrgb($r, $g, $b);
    }

    public function setFCrgb(int $r, int $g, int $b): void
    {
        $this->_fc = imagecolorresolve($this->_im, $r, $g, $b);
    }

    public function setSC(int|float $d): void
    {
        $this->getRGB($d, $r, $g, $b);
        $this->setSCrgb($r, $g, $b);
    }

    public function setSCrgb(int $r, int $g, int $b): void
    {
        $this->_sc = imagecolorresolve($this->_im, $r, $g, $b);
    }

    public function getPC(): int
    {
        return (int) $this->_pc;
    }

    public function getFC(): int
    {
        return (int) $this->_fc;
    }

    public function getSC(): int
    {
        return (int) $this->_sc;
    }

    public function pu(): void
    {
        $this->_draw = false;
    }

    public function pd(): void
    {
        $this->_draw = true;
        $this->erasing = false;
    }

    public function rt(int|float $d): void
    {
        $this->_d += $d;
    }

    public function lt(int|float $d): void
    {
        $this->rt(-$d);
    }

    public function walk(int|float $d): void
    {
        $this->fd($d);
    }

    public function getDestination(int|float $distance): array
    {
        $angle = deg2rad($this->_d);
        return [
            round($this->_x + $distance * sin($angle)),
            round($this->_y - $distance * cos($angle)),
        ];
    }

    public function fd(int|float $d): void
    {
        if ($d == 0) {
            return;
        }
        [$x, $y] = $this->getDestination($d);
        $this->lineTo($x, $y, true);
    }

    public function clean(): void
    {
        imagefilledrectangle($this->_im, 0, 0, $this->_imagex - 1, $this->_imagey - 1, $this->_sc);
    }

    public function bk(int|float $d): void
    {
        $this->fd(-$d);
    }

    public function fill(): void
    {
        if ($this->isIn()) {
            imagefill($this->_im, $this->getIX(), $this->getIY(), $this->_fc);
        }
    }

    public function fillxy(int|float $x, int|float $y): void
    {
        if ($this->isInXY($x, $y)) {
            imagefill($this->_im, $this->getIXd($x), $this->getIYd($y), $this->_fc);
        }
    }

    public function fillxyc(int|float $x, int|float $y, int $c): void
    {
        if ($this->isInXY($x, $y)) {
            imagefill($this->_im, $this->getIXd($x), $this->getIYd($y), $c);
        }
    }

    public function pe(): void
    {
        $this->_draw = true;
        $this->erasing = true;
    }

    private function strokeColor(): int
    {
        return $this->erasing ? $this->_sc : $this->_pc;
    }
}

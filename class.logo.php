<?php

define('LOGO_WRAP', 0);
define('LOGO_FENCE', 1);
define('LOGO_WINDOW', 2);

class Logo
{
    // X,Y Coordinates
    public $_x;
    public $_y;
    public GdImage $_im;
    // Width & Height
    public $_imagex;
    public $_imagey;
    public $_half_ix;
    public $_half_iy;
    // Colors
    public $_pc;
    public $_fc;
    public $_sc;
    // Turtle status
    public $_draw;
    private bool $erasing = false;
    public $_d;
    public $_st;
    // Fonts
    public $_font;
    public $_fontw;
    public $_fonth;
    // Window
    public $_win;

    public function __construct(&$im, $r = 255, $g = 255, $b = 255, $width = 720, $height = 600)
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

    public function getFont()
    {
        return $this->_font;
    }

    public function isTrueColor()
    {
        return imageistruecolor($this->_im);
    }

    public function setFont($d)
    {
        $d = max(1, min(5, (int) $d));
        $this->_font = $d;
        $this->_fontw = imagefontwidth($d);
        $this->_fonth = imagefontheight($d);
    }

    public static function getRGB($rgb, &$r, &$g, &$b)
    {
        $rgb = (int) $rgb;
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
    }

    public function printText($x, $y, $s, $font = 0)
    {
        $font = $font ?: $this->_font;
        imagestring($this->_im, $font, $this->getIXd($x), $this->getIYd($y), $s, $this->_pc);
        return imagefontheight($font);
    }

    public function printTextUp($x, $y, $s, $font = 0)
    {
        $font = $font ?: $this->_font;
        imagestringup($this->_im, $font, $this->getIXd($x), $this->getIYd($y), $s, $this->_pc);
        return imagefontwidth($font);
    }

    public function getImageX()
    {
        return $this->_imagex;
    }

    public function getImageY()
    {
        return $this->_imagey;
    }

    public function getImageHX()
    {
        return $this->_half_ix;
    }

    public function getImageHY()
    {
        return $this->_half_iy;
    }

    public function st()
    {
        $this->_st = true;
    }

    public function ht()
    {
        $this->_st = false;
    }

    public function getTurtle()
    {
        return $this->_st;
    }

    public function drawTurtle()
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

    public function home()
    {
        $this->_d = 0;
        $this->lineTo(0, 0, true);
    }

    public function getD()
    {
        return $this->_d;
    }

    public function setD($d)
    {
        $this->_d = $d;
    }

    public function dot()
    {
        if ($this->_draw) {
            imagesetpixel($this->_im, $this->getIX(), $this->getIY(), $this->strokeColor());
        }
    }

    public function dotxy($x, $y)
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

    public function pixelxy($x, $y)
    {
        $xx = $this->getIXd($x);
        $yy = $this->getIYd($y);
        if (($xx >= 0) && ($yy >= 0) && ($xx < $this->_imagex) && ($yy < $this->_imagey)) {
            return imagecolorat($this->_im, $xx, $yy);
        }
        return 0;
    }

    public function pixel()
    {
        return $this->pixelxy($this->_x, $this->_y);
    }

    public function cs()
    {
        $this->clean();
        $this->setXY(0, 0);
        $this->_d = 0;
    }

    public function clear()
    {
        $this->clean();
    }

    public function setWrap($d)
    {
        $d = (int) $d;
        $this->_win = in_array($d, [LOGO_WRAP, LOGO_FENCE], true) ? $d : LOGO_WINDOW;
        if ($this->_win !== LOGO_WINDOW && $this->isOut()) {
            $this->setXY(0, 0);
        }
    }

    public function isWrap()
    {
        return $this->_win;
    }

    public function wrapX($x)
    {
        $this->_crossPoint($this->_x, $this->_y, $x, $this->_y, $nx, $ny);
        return $nx;
    }

    public function wrapY($y)
    {
        $this->_crossPoint($this->_x, $this->_y, $this->_x, $y, $nx, $ny);
        return $ny;
    }

    public function setX($x)
    {
        $x = round($x);
        $this->_x = $this->wrapX($x);
    }

    public function setY($y)
    {
        $y = round($y);
        $this->_y = $this->wrapY($y);
    }

    public function setXY($x, $y)
    {
        $this->_crossPoint($this->_x, $this->_y, $x, $y, $this->_x, $this->_y);
    }

    public function getX()
    {
        return $this->wrapX($this->_x);
    }

    public function getY()
    {
        return $this->wrapY($this->_y);
    }

    public function getIXd($d): int
    {
        return (int) (round($this->wrapX($d)) + $this->_half_ix);
    }

    public function getIYd($d): int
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

    public function togglePenStatus()
    {
        $this->_draw = !$this->_draw;
    }

    public function penStatus()
    {
        return $this->_draw;
    }

    public function drawLine($x1, $y1, $x2, $y2)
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

    public function jump($d)
    {
        $k = $this->_draw;
        $this->pu();
        $this->fd($d);
        $this->_draw = $k;
    }

    public function jmp($d)
    {
        $this->jump($d);
    }

    public function turn($d)
    {
        $this->rt($d);
    }

    public function arc($a, $r)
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

    public function isOutXY($x, $y)
    {
        return abs($x) > $this->_half_ix || abs($y) > $this->_half_iy;
    }

    public function isOut()
    {
        return $this->isOutXY($this->_x, $this->_y);
    }

    public function isIn()
    {
        return !$this->isOut();
    }

    public function isInXY($x, $y)
    {
        return !$this->isOutXY($x, $y);
    }

    public function _crossPoint($sx, $sy, $ex, $ey, &$fx, &$fy)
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
    private function edgeIntersection($sx, $sy, $ex, $ey): array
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

    private function drawSegment($x1, $y1, $x2, $y2): void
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

    public function lineTo($x, $y, $moveToPlace = false)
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

    public function setPC($d)
    {
        $this->getRGB($d, $r, $g, $b);
        $this->setPCrgb($r, $g, $b);
    }

    public function setPCrgb($r, $g, $b)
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

    public function setFC($d)
    {
        $this->getRGB($d, $r, $g, $b);
        $this->setFCrgb($r, $g, $b);
    }

    public function setFCrgb($r, $g, $b)
    {
        $this->_fc = imagecolorresolve($this->_im, $r, $g, $b);
    }

    public function setSC($d)
    {
        $this->getRGB($d, $r, $g, $b);
        $this->setSCrgb($r, $g, $b);
    }

    public function setSCrgb($r, $g, $b)
    {
        $this->_sc = imagecolorresolve($this->_im, $r, $g, $b);
    }

    public function getPC()
    {
        return (int) $this->_pc;
    }

    public function getFC()
    {
        return (int) $this->_fc;
    }

    public function getSC()
    {
        return (int) $this->_sc;
    }

    public function pu()
    {
        $this->_draw = false;
    }

    public function pd()
    {
        $this->_draw = true;
        $this->erasing = false;
    }

    public function rt($d)
    {
        $this->_d += $d;
    }

    public function lt($d)
    {
        $this->rt(-$d);
    }

    public function walk($d)
    {
        $this->fd($d);
    }

    public function getDestination($distance): array
    {
        $angle = deg2rad($this->_d);
        return [
            round($this->_x + $distance * sin($angle)),
            round($this->_y - $distance * cos($angle)),
        ];
    }

    public function fd($d)
    {
        if ($d == 0) {
            return;
        }
        [$x, $y] = $this->getDestination($d);
        $this->lineTo($x, $y, true);
    }

    public function clean()
    {
        imagefilledrectangle($this->_im, 0, 0, $this->_imagex - 1, $this->_imagey - 1, $this->_sc);
    }

    public function bk($d)
    {
        $this->fd(-$d);
    }

    public function fill()
    {
        if ($this->isIn()) {
            imagefill($this->_im, $this->getIX(), $this->getIY(), $this->_fc);
        }
    }

    public function fillxy($x, $y)
    {
        if ($this->isInXY($x, $y)) {
            imagefill($this->_im, $this->getIXd($x), $this->getIYd($y), $this->_fc);
        }
    }

    public function fillxyc($x, $y, $c)
    {
        if ($this->isInXY($x, $y)) {
            imagefill($this->_im, $this->getIXd($x), $this->getIYd($y), $c);
        }
    }

    public function pe()
    {
        $this->_draw = true;
        $this->erasing = true;
    }

    private function strokeColor(): int
    {
        return $this->erasing ? $this->_sc : $this->_pc;
    }
}

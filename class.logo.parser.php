<?php

define('LOGO_DIR', __DIR__ . '/');

require_once(LOGO_DIR . 'class.logo.php');
require_once(LOGO_DIR . 'class.logo.expression.php');
require_once(LOGO_DIR . 'utils.php');
require_once(LOGO_DIR . 'class.storage.php');

// Constants
define('LOGO_OK_PROC_RETURN', -1);
define('LOGO_OK', 0);
define('LOGO_ERROR_UNFINISHED_COMMENTS', 1);
define('LOGO_ERROR_MISSING_COMMAND', 2);
define('LOGO_WARNING_NOT_FULLY_IMPLEMENTED', 3);
define('LOGO_WARNING_NUMBER_ROUNDED', 4);
define('LOGO_ERROR_MISSING_ARG', 5);
define('LOGO_ERROR_BAD_COMMAND', 6);
define('LOGO_WARNING_UNSUPPORTED_BG_CHANGE', 7);
define('LOGO_ERROR_NO_REPEAT_TIME', 8);
define('LOGO_ERROR_UNSUPPORTED_GROUP_ACTION', 9);
define('LOGO_ERROR_TOO_MANY_LEFT', 10);
define('LOGO_ERROR_TOO_MANY_RIGHT', 11);
define('LOGO_INFORMATION_TOO_MANY_WARNING', 12);
define('LOGO_ERROR_TIME_OUT', 13);
define('LOGO_WARNING_MISSING_REPEAT_BODY', 14);
define('LOGO_ERROR_STOP_NOT_IN_PROC', 15);
define('LOGO_ERROR_END_NOT_FOUND', 16);
define('LOGO_ERROR_KEYWORD_IN_USE', 17);
define('LOGO_ERROR_NESTED_PROCEDURE_NOT_ALLOWED', 18);
define('LOGO_ERROR_INVALID_PROC_NAME', 19);
define('LOGO_ERROR_PROC_DEFINED', 20);
define('LOGO_ERROR_NO_TO', 21);
define('LOGO_ERROR_INVALID_SYMBOL', 22);
define('LOGO_ERROR_TOO_MANY_PROC', 23);
define('LOGO_WARNING_TURTLE_OUT', 24);
define('LOGO_ERROR_REPEAT_PROC_ARG', 25);
define('LOGO_ERROR_TOO_MANY_LEVELS', 26);
define('LOGO_WARNING_LOCAL_MAKE_GLOBALUSE', 27);
define('LOGO_ERROR_MAKE_NEED_QUOTE', 28);
define('LOGO_ERROR_MAKE_INVALID_NAME', 29);
define('LOGO_ERROR_MAKE_INVALID_VALUE', 30);
define('LOGO_ERROR_UNKNOWN_GROUP', 31);
define('LOGO_ERROR_MISSING_BOOLEAN', 32);
define('LOGO_WARNING_UNSUPPORTED_COLOR', 33);
define('LOGO_ERROR_INVALID_PEN_SIZE', 34);

class LogoParser
{
    public $_logo;
    public $_s;
    public $_vars;
    public $_makevars;
    public $_coms = [];
    public $_args = [];
    public $_lineX;
    public $_lineY;
    public $_warnings = [];
    public $_lineW;
    public $_maxW;
    public $_repeat = [];
    public $_repeatT = [];
    public $_maxT;
    public $_runningT;
    public $_maxProcLevel;
    public $_endT = 0.0;
    public $_maxProc;
    public $_inProc;
    public $_rlvl;
    public $_to_names = [];
    public $_to_start = [];
    public $_to_end = [];
    public $_to_args = [];
    public $_to_counting_args;
    public $_var_stack = [];
    public $_istruecolor;
    public $_runningProc = [];
    public $Logo_Color_R = [0, 0, 0, 0, 255, 255, 165, 211, 153, 173, 127, 224, 250, 221, 255, 255];
    public $Logo_Color_G = [0, 0, 255, 255, 0, 0, 42, 211, 153, 216, 255, 255, 128, 221, 255, 255];
    public $Logo_Color_B = [0, 255, 0, 255, 0, 255, 42, 211, 153, 230, 212, 255, 114, 221, 0, 255];
    public $_keywords_args = [
        'FORWARD', 'FD', 'WALK', 'JUMP', 'TURN', 'JMP',
        'BACK', 'BK',
        'RIGHT', 'RT',
        'LEFT', 'LT',
        'SETPC', 'SETPENCOLOR', 'SETPENCOLOUR',
        'SETPENSIZE',
        'SETSCREENCOLOR', 'SETSC', 'SETSCREENCOLOUR',
        'REPEAT',
        'SETXY', 'SETPOS', 'DOTXY',
        'SETX',
        'SETA',
        'SETY',
        'SLEEP',
        'WAIT',
        'IMGW',
        'IMGH',
        'PRINT',
        'TO',
        'ARC', 'ARC2',
        'MAKE',
        'LOCALMAKE',
        'LOCAL',
        'IF',
        'FOREVER',
        'SETFC', 'SETFLOODCOLOR', 'SETFLOODCOLOUR'
    ];
    public $_keywords = [
        'HT', 'HIDETURTLE',
        'ST', 'SHOWTURTLE',
        'PU', 'PENUP',
        'PE', 'PENERASER',
        'PD', 'PENDOWN', 'PENNORMAL',
        'CS', 'CLEANSCREEN', 'CLEAR',
        'HOME',
        'FENCE',
        'WINDOW',
        'WRAP',
        'FILL',
        'END',
        'STOP',
        'DOT'
    ];
    public function __construct(Logo $lgo, $s = '')
    {
        $this->_logo = $lgo;
        $this->_lineX = 0;
        $this->_lineY = 0;
        $this->_lineW = '';
        $this->_maxW = 25;
        $this->_maxT = 3;
        $this->_maxProcLevel = 999;
        $this->_maxProc = 999;
        $this->_inProc = false;
        $this->_rlvl = 0;
        $this->_to_counting_args = false;
        $this->_makevars = new Storage();
        $this->_istruecolor = (int) $lgo->isTrueColor();
        $this->_vars = new Storage([
            'REPCOUNT' => 0,
            'SCREENCOLOUR' => $lgo->getSC(), 'SCREENCOLOR' => $lgo->getSC(),
            'FLOODCOLOUR' => $lgo->getFC(), 'FLOODCOLOR' => $lgo->getFC(),
            'PENCOLOUR' => $lgo->getPC(), 'PENCOLOR' => $lgo->getPC(),
            'PI' => M_PI,
            'WIDTH' => $lgo->getImageX(), 'HEIGHT' => $lgo->getImageY(),
            'MAXX' => $lgo->getImageHX(), 'MAXY' => $lgo->getImageHY(),
            'MINX' => -$lgo->getImageHX(), 'MINY' => -$lgo->getImageHY(),
            'ISTRUECOLOR' => $this->_istruecolor, 'ISTRUECOLOUR' => $this->_istruecolor,
            'BLACK' => 0, 'BLUE' => 1, 'GREEN' => 2, 'CYAN' => 3,
            'RED' => 4, 'MAGENTA' => 5, 'BROWN' => 6,
            'LIGHTGRAY' => 7, 'DARKGRAY' => 8, 'LIGHTGREY' => 7, 'DARKGREY' => 8,
            'LIGHTBLUE' => 9, 'LIGHTGREEN' => 10, 'LIGHTCYAN' => 11,
            'LIGHTRED' => 12, 'LIGHTMAGENTA' => 13, 'YELLOW' => 14, 'WHITE' => 15,
        ]);
        $this->syncPosition();
    }

    private function syncPosition(): void
    {
        $this->_vars->setVar('POSX', $this->_logo->getX());
        $this->_vars->setVar('POSY', $this->_logo->getY());
        $this->_vars->setVar('DEGREE', $this->_logo->getD());
    }

    public function setMaxTimeout($d)
    {
        $this->_maxT = max(1, min(5, (int) $d));
    }

    public function getMaxTimeout()
    {
        return $this->_maxT;
    }

    public function getMsg($code, $x = 0, $y = 0, $w = '')
    {
        $code = (int) $code;
        $m = '';
        switch ($code) {
            case LOGO_OK:
            case LOGO_OK_PROC_RETURN: $m = 'OK - EXECUTED';
                break;
            case LOGO_ERROR_UNFINISHED_COMMENTS: $m = 'ERROR - UNFINISHED COMMENTS';
                break;
            case LOGO_ERROR_MISSING_COMMAND: $m = 'ERROR - MISSING COMMAND';
                break;
            case LOGO_WARNING_NUMBER_ROUNDED: $m = 'WARNING - FLOAT ROUNDED AS INTEGER';
                break;
            case LOGO_ERROR_MISSING_ARG: $m = 'ERROR - MISSING ARGUMENTS';
                break;
            case LOGO_ERROR_BAD_COMMAND: $m = 'ERROR - UNKNOWN COMMAND OR PROCEDURE';
                break;
            case LOGO_WARNING_UNSUPPORTED_BG_CHANGE: $m = 'WARNING - SCREEN COLOR TAKES EFFECT ON CLEAR OR CS';
                break;
            case LOGO_ERROR_TOO_MANY_LEFT: $m = 'ERROR - MISSING ]';
                break;
            case LOGO_ERROR_TOO_MANY_RIGHT: $m = 'ERROR - MISSING [';
                break;
            case LOGO_INFORMATION_TOO_MANY_WARNING: $m = 'MSG - TOO MANY WARNINGS, THE REST IGNORED';
                break;
            case LOGO_ERROR_TIME_OUT: $m = 'ERROR - TIME OUT';
                break;
            case LOGO_WARNING_MISSING_REPEAT_BODY: $m = 'WARNING - MISSING A GROUP STATEMENT';
                break;
            case LOGO_WARNING_NOT_FULLY_IMPLEMENTED: $m = 'WARNING - NOT FULLY IMPLEMENTED';
                break;
            case LOGO_ERROR_STOP_NOT_IN_PROC: $m = 'ERROR - CAN ONLY USE STOP IN PROCEDURE';
                break;
            case LOGO_ERROR_END_NOT_FOUND: $m = 'ERROR - MISSING END FOR PROCEDURE';
                break;
            case LOGO_ERROR_KEYWORD_IN_USE: $m = 'ERROR - PROCEDURE NAME IS A RESERVED KEYWORD';
                break;
            case LOGO_ERROR_NESTED_PROCEDURE_NOT_ALLOWED: $m = 'ERROR - NESTED PROCEDURE NOT ALLOWED';
                break;
            case LOGO_ERROR_INVALID_PROC_NAME: $m = 'ERROR - INVALID PROCEDURE NAME';
                break;
            case LOGO_ERROR_PROC_DEFINED: $m = 'ERROR - PROCEDURE CAN NOT BE RE-DEFINED';
                break;
            case LOGO_ERROR_NO_TO: $m = 'ERROR - CANNOT FIND TO TO START DEFINING PROCEDURE';
                break;
            case LOGO_ERROR_INVALID_SYMBOL: $m = 'ERROR - NOT A VALID PROCEDURE NAME';
                break;
            case LOGO_ERROR_TOO_MANY_PROC: $m = 'ERROR - EXCEED MAXIMUM ' . $this->_maxProc . ' DEFINED PROCEDURES ';
                break;
            case LOGO_WARNING_TURTLE_OUT: $m = 'WARNING - TURTLE IS OUT OF BOUND';
                break;
            case LOGO_ERROR_REPEAT_PROC_ARG: $m = 'ERROR - DUPLICATION OF PROCEDURE ARGUMENTS';
                break;
            case LOGO_ERROR_TOO_MANY_LEVELS: $m = 'ERROR - TOO MANY LEVELS OF PROCEDURE';
                break;
            case LOGO_WARNING_LOCAL_MAKE_GLOBALUSE: $m = 'WARNING - LOCAL VARIABLE OUTSIDE A PROCEDURE';
                break;
            case LOGO_ERROR_MAKE_NEED_QUOTE: $m = 'ERROR - MAKE VARIABLE NEEDS A DOUBLE QUOTE';
                break;
            case LOGO_ERROR_MAKE_INVALID_NAME: $m = 'ERROR - MAKE VARIABLE IS NOT A VALID KEYWORD';
                break;
            case LOGO_ERROR_MAKE_INVALID_VALUE: $m = 'ERROR - MAKE DOES NOT HAVE A VALID VALUE';
                break;
            case LOGO_ERROR_UNKNOWN_GROUP: $m = 'ERROR - UNKNOWN ACTION TO START A GROUP [';
                break;
            case LOGO_ERROR_NO_REPEAT_TIME: $m = 'ERROR - NOT ENOUGH INPUT TO REPEAT';
                break;
            case LOGO_ERROR_UNSUPPORTED_GROUP_ACTION: $m = 'ERROR - UNSUPPORTED GROUP ACTION';
                break;
            case LOGO_ERROR_MISSING_BOOLEAN: $m = 'ERROR - IF STATEMENT MISSING BOOLEAN EXPRESSION';
                break;
            case LOGO_WARNING_UNSUPPORTED_COLOR: $m = 'WARNING - UNSUPPORTED COLOR';
                break;
            case LOGO_ERROR_INVALID_PEN_SIZE: $m = 'ERROR - INVALID PEN SIZE';
                break;
            default: $m = 'ERROR - UNKNOWN REASONS FAILED THE PROCESS';
                break;
        }
        if (!$x || !$y) {
            $x = $this->_lineX;
            $y = $this->_lineY;
            $w = $this->_lineW;
        }
        $word = $w === '' ? '' : " - ($w)";
        return "$m$word AT ROW $y COL $x";
    }

    public function getMemAndTime()
    {
        return '[IN ' . round($this->_endT, 5) . ' SECONDS, ' . (memory_get_usage()) . ' BYTES ALLOCATED]';
    }

    public static function isSymbol($s)
    {
        $length = strlen($s);
        if (!$length || isDigit($s[0])) {
            return false;
        }
        for ($i = 0; $i < $length; ++$i) {
            $ch = $s[$i];
            if (!isChar($ch) && !isDigit($ch) && $ch !== '_') {
                return false;
            }
        }
        return true;
    }

    public function isGood($s)
    {
        return self::isSymbol($s)
            && !in_array($s, $this->_keywords, true)
            && !in_array($s, $this->_keywords_args, true)
            && !in_array($s, $this->_to_names, true);
    }

    public static function str2num($str, &$changes)
    {
        $value = LogoExpression::evaluate($str);
        $changes = $value === null;
        return $value ?? '0';
    }

    public function isNumber($s, &$realnum, &$value)
    {
        $random = null;
        $value = LogoExpression::evaluate($s, function (string $name) use (&$random) {
            $locals = end($this->_var_stack);
            if ($locals && $locals->isVar($name)) {
                $binding = $locals->getVar($name);
            } else {
                $binding = $this->_makevars->getVar($name) ?? $this->_vars->getVar($name) ?? match ($name) {
                    'RANDOM' => $random ??= mt_rand(0, 32767),
                    'YEAR' => date('Y'),
                    'MONTH' => date('m'),
                    'DAY' => date('d'),
                    'HOUR' => date('H'),
                    'MINUTE' => date('i'),
                    'SECOND' => date('s'),
                    'CURRENTPIXEL' => $this->_logo->pixel(),
                    default => null,
                };
            }
            return is_string($binding) ? LogoExpression::evaluate($binding) : $binding;
        });
        $realnum = is_float($value);
        if ($value === null) {
            $value = 0;
            return false;
        }
        return true;
    }

    public static function getNextWord($s, $i, $U, &$j)
    {
        while ($i <= $U && isSpace($s[$i])) {
            ++$i;
        }
        if ($i > $U) {
            $j = $U;
            return '';
        }
        if (str_contains('[];#', $s[$i])) {
            $j = $i;
            return $s[$i];
        }

        $start = $i;
        while ($i <= $U && !isSpace($s[$i]) && !str_contains('[];#', $s[$i])) {
            if ($s[$i] === '/' && $i < $U && str_contains('/*', $s[$i + 1])) {
                break;
            }
            ++$i;
        }
        $j = $i - 1;
        return substr($s, $start, $i - $start);
    }

    /** @return list<string> Warnings for the last program, without drawing them. */
    public function getWarnings(): array
    {
        $messages = [];
        for ($i = 0; $i < count($this->_warnings); $i += 4) {
            if (count($messages) >= $this->_maxW) {
                $messages[] = $this->getMsg(LOGO_INFORMATION_TOO_MANY_WARNING);
                break;
            }
            $messages[] = $this->getMsg(...array_slice($this->_warnings, $i, 4));
        }
        return $messages;
    }

    public function printWarnings()
    {
        $y = -$this->_logo->getImageHY();
        foreach ($this->getWarnings() as $message) {
            $y += $this->_logo->printText(-$this->_logo->getImageHX(), $y, $message);
        }
        return $this->_logo->getIYd($y);
    }

    public function pushWarn($code, $x, $y, $w)
    {
        $count = count($this->_warnings);
        if ($count > 4 * $this->_maxW) {
            return;
        }
        for ($i = 0; $i < $count; $i += 4) {
            if ($code === $this->_warnings[$i] && $x === $this->_warnings[$i + 1] && $y === $this->_warnings[$i + 2]) {
                return;
            }
        }
        array_push($this->_warnings, $code, $x, $y, $w);
    }

    public function getX()
    {
        return $this->_lineX;
    }

    public function getY()
    {
        return $this->_lineY;
    }

    public function getW()
    {
        return $this->_lineW;
    }

    public function _getXY($s, $d, $w = '')
    {
        $i = 0;
        $x = 0;
        $j = 1;
        while ($i < $d) {
            $x++;
            if (($s[$i] == "\n")) {
                $j++;
                $x = 0;
            }
            $i++;
        }
        $this->_lineX = $x + 1;
        $this->_lineY = $j;
        $this->_lineW = $w;
    }

    public function removeLocalVars()
    {
        $locals = end($this->_var_stack);
        if (!$locals) {
            return;
        }
        $proc = array_search(end($this->_runningProc), $this->_to_names, true);
        foreach (array_diff($locals->keys(), $this->_to_args[$proc]->keys()) as $key) {
            $locals->delVar($key);
        }
    }

    private function errorAt(int $code, string $source, int $offset, string $word = ''): int
    {
        $this->_getXY($source, $offset, $word);
        return $code;
    }

    private function warnAt(int $code, string $source, int $offset, string $word): void
    {
        $this->_getXY($source, $offset, $word);
        $this->pushWarn($code, $this->_lineX, $this->_lineY, $word);
    }

    private function runProcedure(string $source, int $proc, int $offset): int
    {
        $name = $this->_to_names[$proc];
        if (count($this->_runningProc) >= $this->_maxProcLevel) {
            return $this->errorAt(LOGO_ERROR_TOO_MANY_LEVELS, $source, $offset, $name);
        }

        // Each invocation owns its bindings, even for recursive calls.
        $parameters = $this->_to_args[$proc]->keys();
        $this->_var_stack[] = new Storage(array_combine($parameters, $this->_args));
        $this->_args = [];
        $this->_runningProc[] = $name;
        $result = $this->_parse($source, $this->_to_start[$proc], $this->_to_end[$proc]);
        array_pop($this->_var_stack);
        array_pop($this->_runningProc);

        return $result === LOGO_OK_PROC_RETURN ? LOGO_OK : $result;
    }

    private function runGroup(string $source, int $start, int $end): int
    {
        $command = array_pop($this->_coms);
        if (!in_array($command, ['REPEAT', 'IF', 'FOREVER'], true)) {
            return $this->errorAt(LOGO_ERROR_UNSUPPORTED_GROUP_ACTION, $source, $end);
        }
        if (!$this->_repeatT) {
            $code = $command === 'REPEAT' ? LOGO_ERROR_NO_REPEAT_TIME : LOGO_ERROR_MISSING_BOOLEAN;
            return $this->errorAt($code, $source, $end);
        }

        $count = array_pop($this->_repeatT);
        if ($count <= 0) {
            return LOGO_OK;
        }
        if ($command !== 'REPEAT') {
            if ($command === 'FOREVER') {
                $this->warnAt(LOGO_WARNING_NOT_FULLY_IMPLEMENTED, $source, $end, $command);
            }
            return $this->_parse($source, $start + 1, $end - 1);
        }

        $outerCount = $this->_vars->getVar('REPCOUNT');
        ++$this->_rlvl;
        for ($iteration = 1; $iteration <= $count; ++$iteration) {
            $this->_vars->setVar('REPCOUNT', $iteration);
            $result = $this->_parse($source, $start + 1, $end - 1);
            if ($result !== LOGO_OK) {
                break;
            }
        }
        if (--$this->_rlvl > 0) {
            $this->_vars->setVar('REPCOUNT', $outerCount);
        }
        return $result;
    }

    private function assignVariable(string $command, string $word, string $source, int $offset): int
    {
        $locals = end($this->_var_stack);
        if (!$this->_args) {
            if ($word[0] !== '"') {
                return $this->errorAt(LOGO_ERROR_MAKE_NEED_QUOTE, $source, $offset, $word);
            }
            $name = substr($word, 1);
            if (!$this->isGood($name)) {
                return $this->errorAt(LOGO_ERROR_MAKE_INVALID_NAME, $source, $offset, $word);
            }
            if ($command !== 'LOCAL') {
                $this->_coms[] = $command;
                $this->_args[] = $name;
            } elseif ($locals) {
                $locals->_setVar($name, null);
            } else {
                $this->warnAt(LOGO_WARNING_LOCAL_MAKE_GLOBALUSE, $source, $offset, $word);
            }
            return LOGO_OK;
        }

        $name = array_pop($this->_args);
        if ($word[0] === '"') {
            $value = substr($word, 1);
        } elseif (!$this->isNumber($word, $real, $value)) {
            return $this->errorAt(LOGO_ERROR_MAKE_INVALID_VALUE, $source, $offset, $word);
        }

        if ($locals && ($command === 'LOCALMAKE' || $locals->isVar($name))) {
            $locals->setVar($name, $value);
        } else {
            if ($command === 'LOCALMAKE') {
                $this->warnAt(LOGO_WARNING_LOCAL_MAKE_GLOBALUSE, $source, $offset, $word);
            }
            $this->_makevars->setVar($name, $value);
        }
        return LOGO_OK;
    }

    private function setColor(string $kind, int $value, string $source, int $offset, string $word): void
    {
        if ($kind === 'SCREEN') {
            $this->warnAt(LOGO_WARNING_UNSUPPORTED_BG_CHANGE, $source, $offset, $word);
        }
        if (isset($this->Logo_Color_R[$value])) {
            $rgb = ($this->Logo_Color_R[$value] << 16)
                | ($this->Logo_Color_G[$value] << 8)
                | $this->Logo_Color_B[$value];
        } elseif ($this->_istruecolor) {
            $rgb = $value;
        } else {
            $this->warnAt(LOGO_WARNING_UNSUPPORTED_COLOR, $source, $offset, $word);
            return;
        }

        match ($kind) {
            'PEN' => $this->_logo->setPC($rgb),
            'FLOOD' => $this->_logo->setFC($rgb),
            'SCREEN' => $this->_logo->setSC($rgb),
        };
        $this->_vars->setVar($kind . 'COLOR', $value);
        $this->_vars->setVar($kind . 'COLOUR', $value);
    }

    private function numericCommand(string $command, $value, string $source, int $offset, string $word): void
    {
        if (in_array($command, ['REPEAT', 'IF', 'FOREVER'], true)) {
            $this->_repeatT[] = round($value);
            $this->_coms[] = $command;
            return;
        }
        if (in_array($command, ['SETXY', 'SETPOS', 'DOTXY', 'ARC', 'ARC2'], true) && !$this->_args) {
            $this->_args[] = $value;
            $this->_coms[] = $command;
            return;
        }

        if (in_array($command, ['FD', 'FORWARD', 'WALK', 'BK', 'BACK', 'JUMP', 'JMP'], true)) {
            $distance = in_array($command, ['BK', 'BACK'], true) ? -$value : $value;
            if ($this->_logo->isWrap() === LOGO_FENCE) {
                [$x, $y] = $this->_logo->getDestination($distance);
                if ($this->_logo->isOutXY($x, $y)) {
                    $this->warnAt(LOGO_WARNING_TURTLE_OUT, $source, $offset, $word);
                }
            }
            if ($command === 'JUMP' || $command === 'JMP') {
                $this->_logo->jump($distance);
            } else {
                $this->_logo->fd($distance);
            }
        } elseif (in_array($command, ['SETX', 'SETY', 'SETXY', 'SETPOS'], true)) {
            // Logo's positive Y points up; GD's positive Y points down.
            [$x, $y] = match ($command) {
                'SETX' => [$value, $this->_logo->getY()],
                'SETY' => [$this->_logo->getX(), -$value],
                default => [array_pop($this->_args), -$value],
            };
            if ($this->_logo->isWrap() === LOGO_FENCE && $this->_logo->isOutXY($x, $y)) {
                $this->warnAt(LOGO_WARNING_TURTLE_OUT, $source, $offset, $word);
            }
            $this->_logo->lineTo($x, $y, true);
        } else {
            match ($command) {
                'RT', 'RIGHT', 'TURN' => $this->_logo->rt($value),
                'LT', 'LEFT' => $this->_logo->lt($value),
                'SETA' => $this->_logo->setD($value),
                'ARC', 'ARC2' => $this->_logo->arc(array_pop($this->_args), $value),
                'DOTXY' => $this->_logo->dotxy(array_pop($this->_args), -$value),
                'SETPENSIZE' => $this->_logo->setPenSize($value),
                'SETPC', 'SETPENCOLOR', 'SETPENCOLOUR' => $this->setColor('PEN', (int) $value, $source, $offset, $word),
                'SETFC', 'SETFLOODCOLOR', 'SETFLOODCOLOUR' => $this->setColor('FLOOD', (int) $value, $source, $offset, $word),
                'SETSC', 'SETSCREENCOLOR', 'SETSCREENCOLOUR' => $this->setColor('SCREEN', (int) $value, $source, $offset, $word),
                'SLEEP', 'WAIT', 'PRINT', 'IMGW', 'IMGH' => $this->warnAt(
                    LOGO_WARNING_NOT_FULLY_IMPLEMENTED,
                    $source,
                    $offset,
                    "$command $word"
                ),
            };
        }
        $this->syncPosition();
    }

    private function elapsedSeconds(): float
    {
        return (hrtime(true) - $this->_runningT) / 1_000_000_000;
    }

    /** Execute a source range with inclusive byte offsets, keeping diagnostics relative to the original program. */
    public function _parse($s, $i, $U): int
    {
        for (;; ++$i) {
            // Empty repeat bodies must also observe the deadline.
            if ($this->elapsedSeconds() > $this->_maxT) {
                return $this->errorAt(LOGO_ERROR_TIME_OUT, $s, $i);
            }
            if ($i > $U) {
                break;
            }
            $ch = $s[$i];
            if (isSpace($ch)) {
                continue;
            }
            if ($ch === '/' && $i < $U && $s[$i + 1] === '*') {
                $end = strpos($s, '*/', $i + 2);
                if ($end === false || $end + 1 > $U) {
                    return $this->errorAt(LOGO_ERROR_UNFINISHED_COMMENTS, $s, $i);
                }
                $i = $end + 1;
                continue;
            }
            if ($ch === ';' || $ch === '#' || ($ch === '/' && $i < $U && $s[$i + 1] === '/')) {
                $newline = strpos($s, "\n", $i + 1);
                if ($newline === false || $newline > $U) {
                    break;
                }
                $i = $newline;
                continue;
            }

            if (!$this->_inProc) {
                if ($ch === '[') {
                    if (!$this->_coms) {
                        return $this->errorAt(LOGO_ERROR_UNKNOWN_GROUP, $s, $i);
                    }
                    $this->_repeat[] = $i;
                    continue;
                }
                if ($ch === ']') {
                    if (!$this->_repeat) {
                        return $this->errorAt(LOGO_ERROR_TOO_MANY_RIGHT, $s, $i);
                    }
                    $groupstart = array_pop($this->_repeat);
                    if ($this->_repeat) {
                        continue;
                    }
                    $result = $this->runGroup($s, $groupstart, $i);
                    if ($result !== LOGO_OK) {
                        return $result;
                    }
                    continue;
                }

                // The outermost closing bracket triggers execution of the whole group.
                if ($this->_repeat) {
                    continue;
                }
            }

            $w = strtoupper(self::getNextWord($s, $i, $U, $j));
            if ($this->_inProc) {
                if ($w === 'TO') {
                    return $this->errorAt(LOGO_ERROR_NESTED_PROCEDURE_NOT_ALLOWED, $s, $i);
                }
                if ($w === 'END') {
                    $this->_inProc = false;
                    $this->_to_end[] = $i - 1;
                    $this->_to_counting_args = false;
                } elseif ($this->_to_counting_args) {
                    $name = substr($w, 1);
                    if ($w[0] === ':' && $this->isGood($name)) {
                        $proc = array_key_last($this->_to_args);
                        if ($this->_to_args[$proc]->isVar($name)) {
                            return $this->errorAt(LOGO_ERROR_REPEAT_PROC_ARG, $s, $i, $w);
                        }
                        $this->_to_args[$proc]->setVar($name, 0);
                        $this->_to_start[$proc] = $j + 1;
                    } else {
                        $this->_to_counting_args = false;
                    }
                }
                $i = $j;
                continue;
            }
            if ($w === 'END') {
                return $this->errorAt(LOGO_ERROR_NO_TO, $s, $i);
            }

            if (end($this->_coms) === 'TO') {
                array_pop($this->_coms);
                if (in_array($w, $this->_keywords, true) || in_array($w, $this->_keywords_args, true)) {
                    return $this->errorAt(LOGO_ERROR_KEYWORD_IN_USE, $s, $i, $w);
                }
                if (in_array($w, $this->_to_names, true)) {
                    return $this->errorAt(LOGO_ERROR_PROC_DEFINED, $s, $i, $w);
                }
                if (!self::isSymbol($w)) {
                    return $this->errorAt(LOGO_ERROR_INVALID_SYMBOL, $s, $i, $w);
                }
                if (count($this->_to_names) >= $this->_maxProc) {
                    return $this->errorAt(LOGO_ERROR_TOO_MANY_PROC, $s, $i, $w);
                }
                $this->_inProc = true;
                $this->_to_names[] = $w;
                $this->_to_start[] = $j + 1;
                $this->_to_counting_args = true;
                $this->_to_args[] = new Storage();
                $i = $j;
                continue;
            }

            if (in_array($w, $this->_keywords_args, true)) {
                if ($this->_coms) {
                    return $this->errorAt(LOGO_ERROR_MISSING_ARG, $s, $i, $w);
                }
                $this->_coms[] = $w;
                $i = $j;
                continue;
            }

            $procpos = array_search($w, $this->_to_names, true);
            if ($procpos !== false) {
                if ($this->_coms) {
                    return $this->errorAt(LOGO_ERROR_MISSING_ARG, $s, $i, $w);
                }
                if ($this->_to_args[$procpos]->getSize() > 0) {
                    $this->_coms[] = $w;
                } else {
                    $result = $this->runProcedure($s, $procpos, $i);
                    if ($result !== LOGO_OK) {
                        return $result;
                    }
                }
                $i = $j;
                continue;
            }

            if (in_array($w, $this->_keywords, true)) {
                if ($this->_coms) {
                    return $this->errorAt(LOGO_ERROR_MISSING_ARG, $s, $i, $w);
                }
                if ($w === 'STOP') {
                    return $this->_runningProc
                        ? LOGO_OK_PROC_RETURN
                        : $this->errorAt(LOGO_ERROR_STOP_NOT_IN_PROC, $s, $i, $w);
                }
                match ($w) {
                    'PU', 'PENUP' => $this->_logo->pu(),
                    'PD', 'PENDOWN', 'PENNORMAL' => $this->_logo->pd(),
                    'PE', 'PENERASER' => $this->_logo->pe(),
                    'ST', 'SHOWTURTLE' => $this->_logo->st(),
                    'HT', 'HIDETURTLE' => $this->_logo->ht(),
                    'DOT' => $this->_logo->dot(),
                    'FILL' => $this->_logo->fill(),
                    'HOME' => $this->_logo->home(),
                    'WINDOW' => $this->_logo->setWrap(LOGO_WINDOW),
                    'FENCE' => $this->_logo->setWrap(LOGO_FENCE),
                    'WRAP' => $this->_logo->setWrap(LOGO_WRAP),
                    'CLEAR' => $this->_logo->clear(),
                    'CS', 'CLEANSCREEN' => $this->_logo->cs(),
                };
                $this->syncPosition();
                $i = $j;
                continue;
            }

            if (in_array(end($this->_coms), ['LOCAL', 'MAKE', 'LOCALMAKE'], true)) {
                $result = $this->assignVariable(array_pop($this->_coms), $w, $s, $i);
                if ($result !== LOGO_OK) {
                    return $result;
                }
                $i = $j;
                continue;
            }

            if (!$this->isNumber($w, $realnum, $value)) {
                return $this->errorAt(LOGO_ERROR_BAD_COMMAND, $s, $i, $w);
            }
            if (!$this->_coms || $this->_repeatT) {
                return $this->errorAt(LOGO_ERROR_MISSING_COMMAND, $s, $i, $w);
            }
            $command = array_pop($this->_coms);
            $procpos = array_search($command, $this->_to_names, true);
            if ($procpos !== false) {
                $this->_args[] = $value;
                if (count($this->_args) < $this->_to_args[$procpos]->getSize()) {
                    $this->_coms[] = $command;
                } else {
                    $result = $this->runProcedure($s, $procpos, $i);
                    if ($result !== LOGO_OK) {
                        return $result;
                    }
                }
            } else {
                try {
                    $this->numericCommand($command, $value, $s, $i, $w);
                } catch (RangeException) {
                    $code = $command === 'SETPENSIZE' ? LOGO_ERROR_INVALID_PEN_SIZE : LOGO_ERROR_BAD_COMMAND;
                    return $this->errorAt($code, $s, $i, $w);
                }
            }
            $i = $j;
        }

        $this->_getXY($s, $U);
        if ($this->_inProc) {
            return LOGO_ERROR_END_NOT_FOUND;
        }
        if ($this->_repeat) {
            return LOGO_ERROR_TOO_MANY_LEFT;
        }
        if ($this->_repeatT) {
            array_pop($this->_repeatT);
            array_pop($this->_coms);
            $this->warnAt(LOGO_WARNING_MISSING_REPEAT_BODY, $s, $i, '');
        } elseif ($this->_coms) {
            return LOGO_ERROR_MISSING_ARG;
        }
        return LOGO_OK;
    }

    public function parse($s = ''): int
    {
        // Only the canvas and global variables persist across source strings.
        $this->_coms = $this->_args = [];
        $this->_repeat = $this->_repeatT = [];
        $this->_to_names = $this->_to_start = $this->_to_end = $this->_to_args = [];
        $this->_runningProc = $this->_var_stack = [];
        $this->_inProc = $this->_to_counting_args = false;
        $this->_rlvl = 0;
        $this->_warnings = [];
        $this->_vars->setVar('REPCOUNT', 0);
        $this->syncPosition();

        $this->_runningT = hrtime(true);
        $result = $this->_parse($s, 0, strlen($s) - 1);
        $this->_logo->drawTurtle();
        $this->_endT = $this->elapsedSeconds();
        return $result;
    }
}

<?php

declare(strict_types=1);

/** @internal Numeric expressions occupy one whitespace-delimited Logo word. */
final class LogoExpression
{
    private const MAX_DEPTH = 64;
    private const PRECEDENCE = [
        '||' => 1,
        '&&' => 2,
        '|' => 3,
        '&' => 4,
        '=' => 5, '==' => 5, '===' => 5, '<>' => 5,
        '<' => 6, '<=' => 6, '>' => 6, '>=' => 6,
        '<<' => 7, '>>' => 7,
        '+' => 8, '-' => 8,
        '*' => 9, '/' => 9, '%' => 9,
        '**' => 10,
    ];

    private int $offset = 0;

    private function __construct(
        private readonly string $source,
        private readonly ?Closure $resolve
    ) {
    }

    /** Null signals an invalid expression, distinct from a valid zero or false. */
    public static function evaluate(string $source, ?Closure $resolve = null): int|float|bool|null
    {
        $parser = new self($source, $resolve);
        $value = $parser->expression(1, 0);

        return $parser->offset === strlen($source) ? $value : null;
    }

    private function expression(int $minimum, int $depth, bool $evaluate = true): int|float|bool|null
    {
        if ($depth > self::MAX_DEPTH) {
            return null;
        }

        $first = $this->source[$this->offset] ?? '';
        if ($first === '(') {
            ++$this->offset;
            $left = $this->expression(1, $depth + 1, $evaluate);
            if (($this->source[$this->offset] ?? '') !== ')') {
                return null;
            }
            ++$this->offset;
        } elseif ($first === '-' || $first === '+') {
            ++$this->offset;
            $operand = $this->expression(self::PRECEDENCE['**'], $depth + 1, $evaluate);
            if ($operand === null) {
                return null;
            }
            $left = $first === '-' ? -$operand : +$operand;
        } elseif ($first === ':' && $this->resolve && preg_match('/\G:([A-Z_][A-Z0-9_]*)/', $this->source, $match, 0, $this->offset)) {
            // Bind the value as one operand, without changing its sign or precision.
            $this->offset += strlen($match[0]);
            $left = ($this->resolve)($match[1]);
        } elseif (preg_match('/\G(?:\d+(?:\.\d*)?|\.\d+)/', $this->source, $match, 0, $this->offset)) {
            $this->offset += strlen($match[0]);
            $left = $match[0] + 0;
        } else {
            return null;
        }

        if ($left === null || !is_finite((float) $left)) {
            return null;
        }

        while ($this->offset < strlen($this->source)) {
            $operator = substr($this->source, $this->offset, 2);
            if ($operator === '==' && ($this->source[$this->offset + 2] ?? '') === '=') {
                $operator = '===';
            } elseif (!isset(self::PRECEDENCE[$operator])) {
                $operator = $this->source[$this->offset];
            }
            $precedence = self::PRECEDENCE[$operator] ?? 0;
            if ($precedence < $minimum) {
                break;
            }

            $this->offset += strlen($operator);
            // Only exponentiation groups operators of equal precedence from the right.
            $next = $operator === '**' ? $precedence : $precedence + 1;
            // Short-circuited operands still have to be syntactically valid.
            $skip = ($operator === '&&' && !$left) || ($operator === '||' && $left);
            $right = $this->expression($next, $depth + 1, $evaluate && !$skip);
            if ($right === null) {
                return null;
            }
            if (!$evaluate) {
                continue;
            }
            if (in_array($operator, ['%', '&', '|', '<<', '>>'], true)) {
                $left = self::integerOperand($left);
                $right = self::integerOperand($right);
                if ($left === null || $right === null) {
                    return null;
                }
            }

            $left = match ($operator) {
                '+' => $left + $right,
                '-' => $left - $right,
                '*' => $left * $right,
                '/' => $right == 0 ? null : $left / $right,
                '%' => $right === 0 ? null : $left % $right,
                '**' => $left == 0 && $right < 0 ? null : $left ** $right,
                '=', '==' => $left == $right,
                '===' => $left === $right,
                '<>' => $left != $right,
                '<' => $left < $right,
                '>' => $left > $right,
                '<=' => $left <= $right,
                '>=' => $left >= $right,
                '&&' => $left && $right,
                '||' => $left || $right,
                '&' => $left & $right,
                '|' => $left | $right,
                '<<' => $right < 0 ? null : $left << $right,
                '>>' => $right < 0 ? null : $left >> $right,
            };
            if ($left === null || !is_finite((float) $left)) {
                return null;
            }
        }

        return $left;
    }

    /** Null for floats outside the int range, which an (int) cast wraps silently and PHP 8.5 warns about. */
    private static function integerOperand(int|float|bool $value): ?int
    {
        if (is_float($value) && ($value < PHP_INT_MIN || $value >= -(float) PHP_INT_MIN)) {
            return null;
        }
        return (int) $value;
    }
}

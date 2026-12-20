<?php

function isDigit($s): bool
{
    $s = (string) $s;
    return isset($s[0]) && str_contains('0123456789', $s[0]);
}

function isUpper($s): bool
{
    return isset($s[0]) && str_contains('ABCDEFGHIJKLMNOPQRSTUVWXYZ', $s[0]);
}

function isLower($s): bool
{
    return isset($s[0]) && str_contains('abcdefghijklmnopqrstuvwxyz', $s[0]);
}

function isChar($s): bool
{
    return isLower($s) || isUpper($s);
}

function isSpace($s): bool
{
    return isset($s[0]) && str_contains(" \t\n\v\r", $s[0]);
}

function isOperator($s): bool
{
    return strlen($s) === 1 && str_contains('+-*/%<>=&|()', $s);
}

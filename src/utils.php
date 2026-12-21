<?php

function isDigit(string $s): bool
{
    return isset($s[0]) && str_contains('0123456789', $s[0]);
}

function isUpper(string $s): bool
{
    return isset($s[0]) && str_contains('ABCDEFGHIJKLMNOPQRSTUVWXYZ', $s[0]);
}

function isLower(string $s): bool
{
    return isset($s[0]) && str_contains('abcdefghijklmnopqrstuvwxyz', $s[0]);
}

function isChar(string $s): bool
{
    return isLower($s) || isUpper($s);
}

function isSpace(string $s): bool
{
    return isset($s[0]) && str_contains(" \t\n\v\r", $s[0]);
}

function isOperator(string $s): bool
{
    return strlen($s) === 1 && str_contains('+-*/%<>=&|()', $s);
}

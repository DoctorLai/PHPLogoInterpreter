<?php

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

return (new Config())
    ->setRules([
        '@PSR12' => true,
        'array_indentation' => true,
        'array_syntax' => ['syntax' => 'short'],
        'cast_spaces' => true,
        'concat_space' => ['spacing' => 'one'],
        'no_unneeded_control_parentheses' => true,
        'short_scalar_cast' => true,
        'whitespace_after_comma_in_array' => true,
    ])
    ->setFinder(Finder::create()->in(__DIR__)->exclude(['vendor', 'node_modules', 'dist', 'coverage']));

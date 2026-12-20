<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class StorageTest extends TestCase
{
    public function testInitialValuesPreserveZeroAndNullRemovesAKey(): void
    {
        $vars = new Storage(['distance' => 0, 'angle' => 90]);
        self::assertSame(0, $vars->getVar('distance'));
        self::assertSame(90, $vars->getVar('angle'));

        $vars->setVar('angle', null);
        self::assertFalse($vars->isVar('angle'));
        self::assertSame(['distance'], $vars->keys());
    }

    public function testQueryStringsPreserveZeroAndEscapeOnlyTheSeparatorsForHtml(): void
    {
        $vars = new Storage(['x' => 0, 'label' => 'a & b']);
        $vars->Storage(['ignore' => ' ', 'color' => 'red']);
        self::assertSame('?x=0&label=a+%26+b&color=red', $vars->toQs2());
        self::assertSame('?x=0&amp;label=a+%26+b&amp;color=red', $vars->toQs());
    }
}

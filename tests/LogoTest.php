<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class LogoTest extends TestCase
{
    public function testPenUpAndJumpLeaveGapsWithoutChangingPenState(): void
    {
        $image = imagecreatetruecolor(101, 101);
        $canvas = new Logo($image);
        $canvas->pu();
        $canvas->fd(10);
        $canvas->pd();
        $canvas->jump(10);
        $canvas->fd(10);

        self::assertSame(0xffffff, imagecolorat($image, 50, 45));
        self::assertSame(0xffffff, imagecolorat($image, 50, 35));
        self::assertSame(0, imagecolorat($image, 50, 25));
    }

    public function testWrappedLineContinuesAtTheOppositeEdge(): void
    {
        $image = imagecreatetruecolor(100, 80);
        $canvas = new Logo($image);
        $canvas->setWrap(LOGO_WRAP);
        $canvas->lineTo(0, -50, true);

        self::assertEquals(30, $canvas->getY());
        self::assertSame(0, imagecolorat($image, 50, 0));
        self::assertSame(0, imagecolorat($image, 50, 77));
        self::assertSame(0xffffff, imagecolorat($image, 50, 60));
    }

    public function testWrappedDiagonalLeavesAndEntersAtOppositeCorners(): void
    {
        $image = imagecreatetruecolor(80, 80);
        $canvas = new Logo($image);
        $canvas->setWrap(LOGO_WRAP);
        $canvas->lineTo(50, 50, true);
        self::assertEquals(-30, $canvas->getX());
        self::assertEquals(-30, $canvas->getY());
        self::assertSame(0, imagecolorat($image, 79, 79));
        self::assertSame(0, imagecolorat($image, 5, 5));
        self::assertSame(0xffffff, imagecolorat($image, 20, 20));
    }

    public function testWrappedPointCrossesSeveralWidthsWithoutDrawing(): void
    {
        $image = imagecreatetruecolor(80, 80);
        $canvas = new Logo($image);
        self::assertSame(0, $canvas->pixelxy(-181, 0));
        $canvas->setWrap(LOGO_WRAP);
        $canvas->setXY(-210, 0);
        $canvas->lineTo(30, 0, true);
        self::assertEquals(30, $canvas->getX());
        self::assertSame(0xffffff, $canvas->pixel());
    }

    public function testDrawingAnIndependentLinePreservesPositionAndRaisedPen(): void
    {
        $image = imagecreatetruecolor(100, 80);
        $canvas = new Logo($image);
        $canvas->setX(10);
        $canvas->setY(12);
        $canvas->togglePenStatus();
        $canvas->drawLine(-10, 0, 20, 0);
        self::assertSame(0, imagecolorat($image, 50, 40));
        self::assertEquals(10, $canvas->getX());
        self::assertEquals(12, $canvas->getY());
        self::assertFalse($canvas->penStatus());
    }

    public function testReturningFromOutsideWindowInBoundedMode(): void
    {
        $image = imagecreatetruecolor(100, 80);
        $canvas = new Logo($image);
        $canvas->turn(90);
        $canvas->walk(12);
        $canvas->jmp(50);
        self::assertTrue($canvas->isOut());
        $canvas->setWrap(LOGO_FENCE);
        $canvas->bk(8);
        self::assertEquals(-8, $canvas->getX());
        self::assertSame(0xffffff, imagecolorat($image, 80, 40));
        self::assertSame(0, imagecolorat($image, 46, 40));
    }

    public function testTextOffsetsReflectTheFontActuallyDrawn(): void
    {
        $image = imagecreatetruecolor(100, 80);
        $canvas = new Logo($image);
        $canvas->setFont(1);
        self::assertSame(imagefontheight(5), $canvas->printText(0, 0, 'A', 5));
        self::assertSame(imagefontwidth(1), $canvas->printTextUp(-15, 0, 'B'));
    }

    public function testEraserAffectsDotsAndArcsWithoutChangingThePenColor(): void
    {
        $image = imagecreatetruecolor(100, 80);
        $canvas = new Logo($image);
        $canvas->setPC(0x123456);
        $canvas->fillxy(5, 5);
        $canvas->pe();
        $canvas->dotxy(10, 5);
        $canvas->arc(-360, 8);
        self::assertSame(0xffffff, $canvas->pixelxy(10, 5));
        self::assertSame(0xffffff, $canvas->pixelxy(8, 0));
        self::assertSame(0x0000ff, $canvas->pixel());
        $canvas->pd();
        $canvas->dot();
        self::assertSame(0x123456, $canvas->pixel());
    }

    public function testDiagonalMovementClipsAtTheFirstEdgeOrWrapsBothAxes(): void
    {
        $image = imagecreatetruecolor(100, 80);
        $canvas = new Logo($image);
        $canvas->setWrap(LOGO_FENCE);
        $canvas->lineTo(-100, 40, true);
        self::assertEquals(-50, $canvas->getX());
        self::assertEquals(20, $canvas->getY());

        $canvas->setWrap(LOGO_WRAP);
        $canvas->pu();
        $canvas->lineTo(175, -95, true);
        self::assertEquals(-25, $canvas->getX());
        self::assertEquals(-15, $canvas->getY());
    }

    public function testFillAndClearIncludeCanvasEdges(): void
    {
        $image = imagecreatetruecolor(60, 40);
        $canvas = new Logo($image);
        $canvas->fd(5);
        $canvas->fillxyc(5, 5, 0x123456);
        self::assertSame(0x123456, $canvas->pixelxy(-30, -20));

        $canvas->clear();
        self::assertSame(0xffffff, imagecolorat($image, 0, 0));
        self::assertSame(0xffffff, imagecolorat($image, 30, 20));
        self::assertEquals(-5, $canvas->getY());
    }
}

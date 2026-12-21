<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LogoParserTest extends TestCase
{
    private GdImage $image;
    private Logo $canvas;
    private LogoParser $parser;

    protected function setUp(): void
    {
        $this->image = imagecreatetruecolor(100, 100);
        $this->canvas = new Logo($this->image);
        $this->parser = new LogoParser($this->canvas);
    }

    private function execute(string $source): void
    {
        $result = $this->parser->parse($source);
        self::assertSame(LOGO_OK, $result, $this->parser->getMsg($result));
    }

    public function testRepeatDrawsAClosedSquareInTheSelectedColor(): void
    {
        $this->execute('ht setpc :red REPEAT 4[forward 20 rt 90]');

        self::assertEquals(0, $this->canvas->getX());
        self::assertEquals(0, $this->canvas->getY());
        self::assertEquals(360, $this->canvas->getD());
        self::assertSame(0xff0000, imagecolorat($this->image, 50, 40));
        self::assertSame(0xff0000, imagecolorat($this->image, 60, 50));
        self::assertSame(0xffffff, imagecolorat($this->image, 60, 40));
    }

    public function testProcedureArgumentsAndExpressionsUseCompleteVariableNames(): void
    {
        $this->execute(<<<'LOGO'
            ht
            make "n 2
            make "num 3
            to step :distance
                fd :distance
            end
            repeat :num [
                if :repcount>1 [step (:n+:repcount)*2]
            ]
            LOGO);

        self::assertEquals(-18, $this->canvas->getY());
    }

    public function testNestedRepeatRestoresTheOuterCounter(): void
    {
        $this->execute('ht repeat 2 [repeat 3 [rt 120] fd :repcount]');
        self::assertEquals(-3, $this->canvas->getY());
    }

    public function testStopLeavesOnlyTheCurrentProcedureIncludingNestedGroups(): void
    {
        $this->execute(<<<'LOGO'
            ht
            to tick :n
                repeat 2 [fd :n stop fd 20]
                fd 10
            end
            to stride
                tick 5
                stop
                fd 9
            end
            stride
            fd 3
            LOGO);
        self::assertEquals(-8, $this->canvas->getY());
    }

    public function testLocalVariablesSurviveNestedCallsAndDoNotOverwriteGlobals(): void
    {
        $this->execute(<<<'LOGO'
            ht
            make "x 3
            to spin :angle rt :angle end
            to step :length
                localmake "x :length
                spin 90
                fd :x
            end
            step 7
            fd :x
            LOGO);
        self::assertEquals(10, $this->canvas->getX());
    }

    public function testRecursionBindsBothArgumentsBeforeEnteringTheNextCall(): void
    {
        $this->execute(<<<'LOGO'
            ht
            to steps :depth :length
                if :depth<1 [stop]
                steps :depth-1 :length+1
                fd :length
            end
            steps 5 1
            LOGO);
        self::assertEquals(-15, $this->canvas->getY());
    }

    public function testNumericVariablesAreSingleOperandsWithoutStringRounding(): void
    {
        $this->execute('ht make "tiny 1/1000000 make "base -2 fd :tiny*10000000+:base**2');
        self::assertEquals(-14, $this->canvas->getY());
    }

    public function testLocalDeclarationShadowsAnExistingGlobalUntilReturn(): void
    {
        $this->execute('ht make "n 2 to step local "n make "n 7 fd :n end step');
        $this->execute('fd :n');
        self::assertEquals(-9, $this->canvas->getY());
        self::assertSame(LOGO_ERROR_BAD_COMMAND, $this->parser->parse('step'));
    }

    public function testCommentsAndOperatorPrecedence(): void
    {
        $this->execute(<<<'LOGO'
            ht ; fd 100
            fd 2+3*4 // rt 90
            # bk 4
            if (7%3)=1 [bk -6/2] /* fd 80 */
            LOGO);

        self::assertEquals(-17, $this->canvas->getY());
    }

    public function testBooleanGuardsSkipDivisionByZero(): void
    {
        $this->execute('ht make "n 0 if (:n=0)||(10/:n>2) [fd 4] if (:n>0)&&(10/:n>2) [fd 7]');
        self::assertEquals(-4, $this->canvas->getY());
    }

    public function testExpressionPrecedenceAndBitwiseColorComposition(): void
    {
        $this->execute('ht setpc (18<<16)|(52<<8)|86 if (2**3**2>=512)&&(5<>6) [fd 8]');
        self::assertSame(0x123456, imagecolorat($this->image, 50, 45));
        $this->execute('if ((:pencolor>>8)&255)==52 [lt 90 jmp 8]');
        self::assertEquals(-8, $this->canvas->getX());
        self::assertSame(0xffffff, imagecolorat($this->image, 46, 42));
    }

    public function testEraserUsesScreenColorAndPenNormalRestoresTheSelectedInk(): void
    {
        $this->execute('ht setsc :cyan clear setpc :red fd 20 pe bk 10 pennormal rt 90 fd 8');
        self::assertSame(0x00ffff, imagecolorat($this->image, 50, 35));
        self::assertSame(0xff0000, imagecolorat($this->image, 50, 45));
        self::assertSame(0xff0000, imagecolorat($this->image, 54, 40));
        self::assertCount(1, $this->parser->getWarnings());
    }

    public function testPenSizeChangesStrokeWidthWithoutChangingTravel(): void
    {
        $this->execute('ht setpensize 3 fd 10 setpensize 1 fd 10');
        self::assertSame(0, imagecolorat($this->image, 49, 45));
        self::assertSame(0xffffff, imagecolorat($this->image, 49, 35));
        self::assertSame(0, imagecolorat($this->image, 50, 35));
        self::assertEquals(-20, $this->canvas->getY());
    }

    public function testDotAndCurrentPixelCanSampleColorWithoutMovingTheTurtle(): void
    {
        $this->execute('ht setpc :red dotxy 8 6 pu setx 8 sety 6 make "ink :currentpixel home pd setpc :ink fd 4');
        self::assertSame(0xff0000, imagecolorat($this->image, 58, 44));
        self::assertSame(0xff0000, imagecolorat($this->image, 50, 48));
    }

    public function testArcAndClearScreenRestoreTheDrawingOrigin(): void
    {
        $this->execute('ht seta 90 arc 360 -10');
        self::assertSame(0, imagecolorat($this->image, 60, 50));
        $this->execute('fd 5 cs fd 8');
        self::assertSame(0xffffff, imagecolorat($this->image, 60, 50));
        self::assertSame(0, imagecolorat($this->image, 50, 44));
    }

    public function testIndexedCanvasKeepsPreviousColorsAndWarnsAboutPackedRgb(): void
    {
        $image = null;
        $canvas = new Logo($image, 255, 255, 255, 100, 80);
        $parser = new LogoParser($canvas);
        self::assertSame(LOGO_OK, $parser->parse('ht setpc :red fd 10 setpc :blue fd 10 setpc 1193046'));
        self::assertSame(255, imagecolorsforindex($image, imagecolorat($image, 50, 35))['red']);
        self::assertSame(255, imagecolorsforindex($image, imagecolorat($image, 50, 25))['blue']);
        self::assertStringContainsString('UNSUPPORTED COLOR', $parser->getWarnings()[0]);
    }

    public function testPositionAndFloodFillUseLogoCoordinatesAndRgbColors(): void
    {
        $this->execute('ht setpc 1193046 pu setxy -5 5 pd dot setfc :blue pu home fill');
        self::assertSame(0x123456, imagecolorat($this->image, 45, 45));
        self::assertSame(0x0000ff, imagecolorat($this->image, 50, 50));
    }

    public function testReportsTheOffendingWordAndRecoversOnTheNextProgram(): void
    {
        $result = $this->parser->parse("ht fd 5\n  fd unknown");
        self::assertSame(LOGO_ERROR_BAD_COMMAND, $result);
        self::assertSame('UNKNOWN', $this->parser->getW());
        self::assertStringContainsString('ROW 2 COL 6', $this->parser->getMsg($result));

        $this->execute('rt 90 fd 10');
        self::assertEquals(10, $this->canvas->getX());
        self::assertEquals(-5, $this->canvas->getY());
    }

    public function testFenceClipsMovementAndReportsOneWarningPerLocation(): void
    {
        $this->execute('ht fence repeat 3 [fd 75]');
        self::assertEquals(-50, $this->canvas->getY());
        $warnings = $this->parser->getWarnings();
        self::assertCount(1, $warnings);
        self::assertStringContainsString('TURTLE IS OUT OF BOUND', $warnings[0]);

        $this->execute('home');
        self::assertSame([], $this->parser->getWarnings());

        $this->execute('fd 40 bk 20');
        self::assertSame([], $this->parser->getWarnings());
        self::assertEquals(-20, $this->canvas->getY());
    }

    public function testNonfatalWarningsCanBeDrawnOrReadWithoutAffectingTheProgram(): void
    {
        $this->execute('ht wait 1 fd 6 repeat 3');
        $warnings = $this->parser->getWarnings();
        self::assertCount(2, $warnings);
        self::assertStringContainsString('WAIT 1', $warnings[0]);
        self::assertStringContainsString('MISSING A GROUP', $warnings[1]);
        self::assertSame(2 * imagefontheight($this->canvas->getFont()), $this->parser->printWarnings());
        self::assertEquals(-6, $this->canvas->getY());
    }

    public function testLargeWarningListsAreTruncatedWithANotice(): void
    {
        $this->execute(str_repeat('wait 1 ', 30) . 'fd 4');
        $warnings = $this->parser->getWarnings();
        self::assertLessThan(30, count($warnings));
        self::assertStringContainsString('TOO MANY WARNINGS', end($warnings));
        self::assertEquals(-4, $this->canvas->getY());
    }

    public function testVisibleTurtleDoesNotChangePenStateOrLeaveMarksWhileHidden(): void
    {
        $this->execute('ht pu dotxy 4 4 fd 0');
        self::assertFalse($this->canvas->getTurtle());
        self::assertSame(0xffffff, imagecolorat($this->image, 54, 46));
        self::assertSame(0xffffff, imagecolorat($this->image, 53, 50));
        $this->execute('st');
        self::assertSame(0, imagecolorat($this->image, 53, 50));
        self::assertFalse($this->canvas->penStatus());
    }

    public function testRecursionLimitReportsTheProcedureAndResetsOnNextCall(): void
    {
        $this->parser->_maxProcLevel = 4;
        $result = $this->parser->parse('to again again end again');
        self::assertSame(LOGO_ERROR_TOO_MANY_LEVELS, $result);
        self::assertStringContainsString('AGAIN', $this->parser->getMsg($result));
        $this->execute('to again fd 1 end again');
        self::assertEquals(-1, $this->canvas->getY());
    }

    public function testDeadlineInterruptsEmptyLoopsAndAllowsRecovery(): void
    {
        $this->parser->setMaxTimeout(1);
        $result = $this->parser->parse('ht repeat 1000000000 []');
        self::assertSame(LOGO_ERROR_TIME_OUT, $result);
        self::assertStringContainsString('TIME OUT', $this->parser->getMsg($result));
        $this->execute('fd 4');
        self::assertEquals(-4, $this->canvas->getY());
    }

    #[DataProvider('invalidPrograms')]
    public function testInvalidProgramsReturnLogoDiagnostics(string $source, int $expected): void
    {
        $result = $this->parser->parse($source);
        self::assertSame($expected, $result);
        self::assertStringStartsWith('ERROR - ', $this->parser->getMsg($result));
        self::assertGreaterThan(0, $this->parser->getX());
        self::assertGreaterThan(0, $this->parser->getY());
    }

    public static function invalidPrograms(): iterable
    {
        yield 'missing argument' => ['fd', LOGO_ERROR_MISSING_ARG];
        yield 'fractional pen size' => ['setpensize 2.5', LOGO_ERROR_INVALID_PEN_SIZE];
        yield 'oversized pen' => ['setpensize 101', LOGO_ERROR_INVALID_PEN_SIZE];
        yield 'invalid unassigned expression' => ['fd -', LOGO_ERROR_BAD_COMMAND];
        yield 'procedure argument missing' => ['to move :x :y setxy :x :y end move 1', LOGO_ERROR_MISSING_ARG];
        yield 'command in place of argument' => ['setxy 3 fd 2', LOGO_ERROR_MISSING_ARG];
        yield 'extra group input' => ['repeat 2 4 [fd 1]', LOGO_ERROR_MISSING_COMMAND];
        yield 'missing repeat count' => ['repeat [fd 1]', LOGO_ERROR_NO_REPEAT_TIME];
        yield 'missing conditional input' => ['if [fd 1]', LOGO_ERROR_MISSING_BOOLEAN];
        yield 'group without command' => ['[fd 1]', LOGO_ERROR_UNKNOWN_GROUP];
        yield 'group instead of number' => ['fd [rt 90]', LOGO_ERROR_UNSUPPORTED_GROUP_ACTION];
        yield 'unclosed group' => ['repeat 2 [fd 3', LOGO_ERROR_TOO_MANY_LEFT];
        yield 'extra bracket' => ['fd 2 ]', LOGO_ERROR_TOO_MANY_RIGHT];
        yield 'unclosed comment' => ['/* unfinished', LOGO_ERROR_UNFINISHED_COMMENTS];
        yield 'unfinished procedure' => ['to square :s fd :s', LOGO_ERROR_END_NOT_FOUND];
        yield 'duplicate procedure parameter' => ['to step :x :X fd :x end', LOGO_ERROR_REPEAT_PROC_ARG];
        yield 'duplicate procedure' => ['to step end to Step end', LOGO_ERROR_PROC_DEFINED];
        yield 'nested procedure' => ['to one to two end end', LOGO_ERROR_NESTED_PROCEDURE_NOT_ALLOWED];
        yield 'reserved procedure name' => ['to fd end', LOGO_ERROR_KEYWORD_IN_USE];
        yield 'invalid procedure name' => ['to 4feet end', LOGO_ERROR_INVALID_SYMBOL];
        yield 'unexpected end' => ['end', LOGO_ERROR_NO_TO];
        yield 'unquoted name' => ['make name 2', LOGO_ERROR_MAKE_NEED_QUOTE];
        yield 'invalid variable name' => ['make "a-b 2', LOGO_ERROR_MAKE_INVALID_NAME];
        yield 'unassigned local shadows global' => ['make "v 1 to step local "v fd :v end step', LOGO_ERROR_BAD_COMMAND];
        yield 'stop outside procedure' => ['stop', LOGO_ERROR_STOP_NOT_IN_PROC];
        yield 'invalid expression' => ['fd 1+', LOGO_ERROR_BAD_COMMAND];
        yield 'unbalanced expression' => ['fd (1+2', LOGO_ERROR_BAD_COMMAND];
        yield 'division by zero' => ['fd 10/(3-3)', LOGO_ERROR_BAD_COMMAND];
        yield 'integer operand beyond int range' => ['fd 10**30%7', LOGO_ERROR_BAD_COMMAND];
        yield 'invalid skipped operand' => ['if 1||(2+) [fd 1]', LOGO_ERROR_BAD_COMMAND];
        yield 'unrepresentable wrap' => ['wrap fd 2**80', LOGO_ERROR_BAD_COMMAND];
        yield 'invalid assignment' => ['make "x 1%0', LOGO_ERROR_MAKE_INVALID_VALUE];
        yield 'unknown variable' => ['fd :missing', LOGO_ERROR_BAD_COMMAND];
        yield 'excessive nesting' => ['fd ' . str_repeat('(', 100) . '1' . str_repeat(')', 100), LOGO_ERROR_BAD_COMMAND];
    }
}

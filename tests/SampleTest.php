<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class SampleTest extends TestCase
{
    private function runPhp(string $script, array $args = [], string $input = ''): array
    {
        // Start outside the project root, without the PHPUnit bootstrap or Composer.
        // display_errors=1 is PHP's CLI default, which prints diagnostics to stdout.
        $process = proc_open(
            [PHP_BINARY, '-d', 'error_reporting=-1', '-d', 'display_errors=1', dirname(__DIR__) . '/' . $script, ...$args],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            __DIR__
        );
        self::assertIsResource($process);
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        return [proc_close($process), $output, $error];
    }

    public function testSampleOutputsOnlyAPngWithTheStar(): void
    {
        [$status, $png, $error] = $this->runPhp('sample.php');
        self::assertSame(0, $status, $error);
        self::assertSame('', $error);

        self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);
        self::assertStringEndsWith("IEND\xaeB`\x82", $png);
        $image = imagecreatefromstring($png);
        self::assertSame(720, imagesx($image));
        self::assertSame(600, imagesy($image));
        self::assertSame(0, imagecolorat($image, 360, 250));
        self::assertSame(0xffffff, imagecolorat($image, 100, 250));
    }

    public function testCliRendersFilesAndStdinWithoutMixingWarningsIntoThePng(): void
    {
        $path = dirname(__DIR__) . '/examples/star.logo';
        [$status, $png, $error] = $this->runPhp('bin/logo.php', [$path]);
        self::assertSame(0, $status, $error);
        self::assertSame('', $error);
        self::assertNotSame(0xffffff, imagecolorat(imagecreatefromstring($png), 234, 470));

        [$status, $output, $warning] = $this->runPhp('bin/logo.php', ['-'], 'wait 1 ' . file_get_contents($path));
        self::assertSame(0, $status);
        self::assertStringContainsString('WARNING', $warning);
        self::assertSame($png, $output);
    }

    public function testCliRejectsInvalidProgramsAndMissingFilesWithoutOutput(): void
    {
        [$status, $output, $error] = $this->runPhp('bin/logo.php', [], "fd 5\nbadcommand");
        self::assertSame(1, $status);
        self::assertSame('', $output);
        self::assertStringContainsString('ROW 2 COL 1', $error);

        [$status, $output, $error] = $this->runPhp('bin/logo.php', ['does-not-exist.logo']);
        self::assertSame(2, $status);
        self::assertSame('', $output);
        self::assertStringContainsString('does-not-exist.logo', $error);
    }

    public function testCliKeepsPhpDiagnosticsAndFailuresOutOfThePng(): void
    {
        [$status, $png, $error] = $this->runPhp('bin/logo.php', [], 'ht arc 10**30 5');
        self::assertSame(0, $status, $error);
        self::assertStringStartsWith("\x89PNG\r\n\x1a\n", $png);

        [$status, $output, $error] = $this->runPhp('bin/logo.php', [], 'arc 90 10**30');
        self::assertSame(1, $status);
        self::assertSame('', $output);
        self::assertStringContainsString('Rendering failed', $error);
    }
}

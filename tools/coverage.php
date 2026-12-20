<?php

declare(strict_types=1);

const COVERAGE_TARGET = 80;

function countMetric(SimpleXMLElement $metrics, string $name): int
{
    $count = filter_var((string) $metrics[$name], FILTER_VALIDATE_INT);
    if ($count === false || $count < 0) {
        throw new RuntimeException("Missing or invalid coverage count: $name");
    }
    return $count;
}

function percentage(int $covered, int $total): string
{
    if ($total === 0 || $covered > $total) {
        throw new RuntimeException("Invalid coverage total: $covered / $total");
    }
    return sprintf('%.2f%%', 100 * $covered / $total);
}

$directory = dirname(__DIR__) . '/coverage';
$clover = simplexml_load_file("$directory/clover.xml", SimpleXMLElement::class, LIBXML_NONET);
$phpunit = simplexml_load_file("$directory/xml/index.xml", SimpleXMLElement::class, LIBXML_NONET);
if (!$clover || !$phpunit || !isset($phpunit->project->directory->totals, $clover->project->metrics)) {
    throw new RuntimeException('Missing PHPUnit coverage data. Run composer coverage with Xdebug installed.');
}

$totals = $phpunit->project->directory->totals;
$metrics = $clover->project->metrics;
$categories = [
    'Lines' => [countMetric($totals->lines, 'executed'), countMetric($totals->lines, 'executable')],
    'Statements' => [countMetric($metrics, 'coveredstatements'), countMetric($metrics, 'statements')],
    'Functions' => [
        countMetric($totals->functions, 'tested') + countMetric($totals->methods, 'tested'),
        countMetric($totals->functions, 'count') + countMetric($totals->methods, 'count'),
    ],
    'Branches' => [countMetric($metrics, 'coveredconditionals'), countMetric($metrics, 'conditionals')],
];

$report = [
    '## Coverage Report',
    '',
    '| Status | Category | Percentage | Covered / Total |',
    '| :---: | --- | ---: | ---: |',
];
$passed = true;
foreach ($categories as $name => [$covered, $total]) {
    $percent = percentage($covered, $total);
    $ok = 100 * $covered >= COVERAGE_TARGET * $total;
    $status = $ok ? '🔵' : '🔴';
    $passed = $passed && $ok;
    $report[] = "| $status | $name | $percent (🎯 " . COVERAGE_TARGET . "%) | $covered / $total |";
}

$report[] = '';
$report[] = 'PHPUnit counts executable lines as statements. Functions include fully covered methods.';
$report[] = '';
$report[] = '<details><summary>File Coverage</summary>';
$report[] = '';
$report[] = '| File | Lines | Branches |';
$report[] = '| --- | ---: | ---: |';
foreach ($clover->project->file as $file) {
    $name = basename((string) $file['name']);
    $lines = percentage(countMetric($file->metrics, 'coveredstatements'), countMetric($file->metrics, 'statements'));
    $branches = percentage(countMetric($file->metrics, 'coveredconditionals'), countMetric($file->metrics, 'conditionals'));
    $report[] = "| `$name` | $lines | $branches |";
}
$report[] = '';
$report[] = '</details>';
$markdown = implode("\n", $report) . "\n";
if (file_put_contents("$directory/summary.md", $markdown) === false) {
    throw new RuntimeException('Could not write coverage summary.');
}
echo $markdown;
if (!$passed) {
    fwrite(STDERR, 'Coverage below the ' . COVERAGE_TARGET . "% minimum.\n");
    exit(1);
}

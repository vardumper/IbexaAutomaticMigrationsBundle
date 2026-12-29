<?php

declare(strict_types=1);

/**
 * Renders coverage.svg (shields.io flat style) from a clover.xml report.
 *
 * Usage: php scripts/generate-coverage-badge.php [clover.xml] [coverage.svg]
 *
 * Percentage is line coverage summed over all <file> metrics entries.
 * Colour scale follows shields.io: >= 90 brightgreen, >= 80 green,
 * >= 70 yellowgreen, >= 60 yellow, >= 40 orange, otherwise red.
 */

$cloverPath = $argv[1] ?? 'clover.xml';
$badgePath = $argv[2] ?? 'coverage.svg';

if (!is_file($cloverPath)) {
    fwrite(STDERR, "clover report not found: {$cloverPath}\n");
    exit(1);
}

$xml = simplexml_load_file($cloverPath);
if ($xml === false) {
    fwrite(STDERR, "failed to parse {$cloverPath}\n");
    exit(1);
}

$statements = 0;
$covered = 0;
foreach ($xml->xpath('//file/metrics') ?: [] as $metrics) {
    $statements += (int) $metrics['statements'];
    $covered += (int) $metrics['coveredstatements'];
}

if ($statements === 0) {
    fwrite(STDERR, "no statements found in {$cloverPath}\n");
    exit(1);
}

$percent = (int) round($covered / $statements * 100);
$color = match (true) {
    $percent >= 90 => '#4c1',
    $percent >= 80 => '#97ca00',
    $percent >= 70 => '#a4a61d',
    $percent >= 60 => '#dfb317',
    $percent >= 40 => '#fe7d37',
    default => '#e05d44',
};

$label = 'coverage';
$value = $percent . ' %';
$labelWidth = 10 + mb_strlen($label) * 7;
$valueWidth = 10 + mb_strlen($value) * 7;
$width = $labelWidth + $valueWidth;
$labelX = $labelWidth / 2;
$valueX = $labelWidth + $valueWidth / 2;

$svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="{$width}" height="20" role="img">
    <linearGradient id="s" x2="0" y2="100%">
        <stop offset="0" stop-color="#bbb" stop-opacity=".1"/>
        <stop offset="1" stop-opacity=".1"/>
    </linearGradient>
    <clipPath id="r">
        <rect width="{$width}" height="20" rx="3" fill="#fff"/>
    </clipPath>
    <g clip-path="url(#r)">
        <rect width="{$labelWidth}" height="20" fill="#555"/>
        <rect x="{$labelWidth}" width="{$valueWidth}" height="20" fill="{$color}"/>
        <rect width="{$width}" height="20" fill="url(#s)"/>
    </g>
    <g fill="#fff" text-anchor="middle" font-family="Verdana,Geneva,DejaVu Sans,sans-serif" font-size="11">
        <text x="{$labelX}" y="14">{$label}</text>
        <text x="{$valueX}" y="14">{$value}</text>
    </g>
</svg>
SVG;

if (file_put_contents($badgePath, $svg . "\n") === false) {
    fwrite(STDERR, "failed to write {$badgePath}\n");
    exit(1);
}

printf("coverage badge updated: %d%% (%d/%d statements) -> %s\n", $percent, $covered, $statements, $badgePath);

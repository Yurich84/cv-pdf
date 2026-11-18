<?php

/**
 * Generate a PDF: php pdf.php [template] [--data=version | --input=file.json] [--output=file.pdf]
 *
 *   php pdf.php
 *   php pdf.php modern --data=short ~/Desktop/CV.pdf
 *   php pdf.php modern --input=./custom.json --output=~/Desktop/CV.pdf
 */

error_reporting(E_ALL & ~E_DEPRECATED);

require __DIR__ . '/vendor/autoload.php';

$version = null;
$inputFile = null;
$output = null;
$positional = [];
$arguments = array_slice($argv, 1);

for ($i = 0; $i < count($arguments); $i++) {
    $arg = $arguments[$i];

    if (in_array($arg, ['-h', '--help'], true)) {
        echo "Usage: php pdf.php [template] [--data=version | --input=file.json] [--output=file.pdf]

Templates:
";
        foreach (\CvPdf\Template::AVAILABLE as $name => $description) {
            printf("  %-10s %s%s\n", $name, $description, $name === \CvPdf\Template::DEFAULT ? ' (default)' : '');
        }
        echo "\nData versions (data/*.json):\n";
        foreach (\CvPdf\Cv::available() as $name => $label) {
            printf("  %-10s %s%s\n", $name, $label, $name === \CvPdf\Cv::DEFAULT ? ' (default)' : '');
        }
        exit(0);
    }

    if (str_starts_with($arg, '--data=')) {
        $version = substr($arg, strlen('--data='));
        continue;
    }

    if (str_starts_with($arg, '--input=')) {
        $inputFile = substr($arg, strlen('--input='));
        continue;
    }

    if ($arg === '--input') {
        if (! isset($arguments[$i + 1]) || str_starts_with($arguments[$i + 1], '--')) {
            fwrite(STDERR, 'Missing path after --input.' . PHP_EOL);
            exit(1);
        }
        $inputFile = $arguments[++$i];
        continue;
    }

    if (str_starts_with($arg, '--output=')) {
        $output = substr($arg, strlen('--output='));
        continue;
    }

    if ($arg === '--output') {
        if (! isset($arguments[$i + 1]) || str_starts_with($arguments[$i + 1], '--')) {
            fwrite(STDERR, 'Missing path after --output.' . PHP_EOL);
            exit(1);
        }
        $output = $arguments[++$i];
        continue;
    }

    if (str_ends_with(strtolower($arg), '.pdf')) {
        $output = $arg;
        continue;
    }

    $positional[] = $arg;
}

try {
    if ($version !== null && $inputFile !== null) {
        throw new \InvalidArgumentException('Use either --data or --input, not both.');
    }
    if ($inputFile === '') {
        throw new \InvalidArgumentException('Input JSON path cannot be empty.');
    }
    if ($output === '') {
        throw new \InvalidArgumentException('Output PDF path cannot be empty.');
    }

    $file = (new \CvPdf\Pdf($positional[0] ?? null, $version, $output, $inputFile))->run();
} catch (\InvalidArgumentException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}

echo $file . PHP_EOL;

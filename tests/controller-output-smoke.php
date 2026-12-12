<?php
/**
 * Regression guard: Joomla ComponentHelper::renderComponent() captures echoed
 * output from the component dispatcher. Controller HTML must therefore be
 * emitted, not merely assigned to the document buffer.
 */
$root = __DIR__ . '/../com_matemate';
$controllers = [
    $root . '/admin/src/Controller/DisplayController.php',
    $root . '/site/src/Controller/DisplayController.php',
];

foreach ($controllers as $file) {
    $source = file_get_contents($file);
    if ($source === false) {
        fwrite(STDERR, "FAIL: Cannot read {$file}\n");
        exit(1);
    }

    if (!preg_match('/echo\s+\$html\s*;/', $source)) {
        fwrite(STDERR, "FAIL: Controller does not echo rendered HTML: {$file}\n");
        exit(1);
    }

    if (str_contains($source, 'setBuffer($html, \'component\')')) {
        fwrite(STDERR, "FAIL: Controller still only sets the document buffer: {$file}\n");
        exit(1);
    }
}

echo "PASS: Administrator and site controllers emit their rendered HTML.\n";

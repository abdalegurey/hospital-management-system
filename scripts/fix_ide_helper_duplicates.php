<?php

/**
 * Remove duplicate DomPDF facade blocks from _ide_helper.php.
 */
$path = dirname(__DIR__) . '/_ide_helper.php';

if (! is_file($path)) {
    echo "No _ide_helper.php found.\n";
    exit(0);
}

$content = file_get_contents($path);
$original = $content;

$nsStart = 'namespace Barryvdh\\DomPDF\\Facade {';
$nsEnd = 'namespace Spatie\\LaravelIgnition\\Facades {';

$startPos = strpos($content, $nsStart);
$endPos = strpos($content, $nsEnd);

if ($startPos !== false && $endPos !== false && $endPos > $startPos) {
    $before = substr($content, 0, $startPos);
    $section = substr($content, $startPos, $endPos - $startPos);
    $after = substr($content, $endPos);

    $first = strpos($section, 'class Pdf {');
    if ($first !== false) {
        $second = strpos($section, 'class Pdf {', $first + 1);
        if ($second !== false) {
            $docStart = strrpos(substr($section, 0, $second), '/**');
            if ($docStart === false || $docStart < $first) {
                $docStart = $second;
            }

            $classBrace = strpos($section, '{', $second);
            if ($classBrace !== false) {
                $depth = 1;
                $pos = $classBrace + 1;
                $len = strlen($section);

                while ($pos < $len && $depth > 0) {
                    $char = $section[$pos];
                    if ($char === '{') {
                        $depth++;
                    } elseif ($char === '}') {
                        $depth--;
                    }
                    $pos++;
                }

                $section = substr($section, 0, $docStart) . substr($section, $pos);
            }
        }
    }

    $after = preg_replace(
        '/\n\s*class Pdf extends \\\\Barryvdh\\\\DomPDF\\\\Facade\\\\Pdf \{\}/',
        '',
        $after,
        1
    ) ?? $after;

    $content = $before . $section . $after;
}

if ($content !== $original) {
    file_put_contents($path, $content);
    echo "Fixed duplicate Pdf entries in _ide_helper.php\n";
} else {
    echo "No duplicate Pdf entries found in _ide_helper.php\n";
}

exit(is_file($path) && filesize($path) > 1000 ? 0 : 1);

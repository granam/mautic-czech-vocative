<?php
// Mautic 2 and 3 plugins are installed by copying a directory, without Composer, so the library ships inside the
// bundle. Its namespace is rewritten so that it cannot clash with another plugin's copy of granam/czech-vocative.
// Usage: php bin/bundle-library.php <vendor dir with granam/czech-vocative> <target directory>

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php {$argv[0]} <vendor dir> <target dir>\n");
    exit(2);
}
$sourceDir = $argv[1] . '/granam/czech-vocative/Granam/CzechVocative';
$targetDir = $argv[2];

$source = file_get_contents($sourceDir . '/CzechName.php');
if ($source === false) {
    fwrite(STDERR, "Cannot read {$sourceDir}/CzechName.php\n");
    exit(1);
}
$rewritten = preg_replace(
    '~^namespace\s+Granam\\\\CzechVocative;~m',
    'namespace MauticPlugin\\GranamCzechVocativeBundle\\CzechVocative;',
    $source,
    -1,
    $replacementCount
);
if ($replacementCount !== 1 || strpos($rewritten, 'Granam\\CzechVocative') !== false) {
    fwrite(STDERR, "Cannot rewrite the namespace of {$sourceDir}/CzechName.php\n");
    exit(1);
}

if (!is_dir($targetDir . '/data') && !mkdir($targetDir . '/data', 0777, true)) {
    fwrite(STDERR, "Cannot create {$targetDir}/data\n");
    exit(1);
}
foreach (glob($targetDir . '/data/*') as $outdatedFile) {
    unlink($outdatedFile);
}
$copied = file_put_contents($targetDir . '/CzechName.php', $rewritten) !== false;
foreach (glob($sourceDir . '/data/*') as $dataFile) {
    $copied = copy($dataFile, $targetDir . '/data/' . basename($dataFile)) && $copied;
}
if (!$copied) {
    fwrite(STDERR, "Cannot write into {$targetDir}\n");
    exit(1);
}

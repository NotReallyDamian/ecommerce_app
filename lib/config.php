<?php
// Loads settings from the .env or real environment variables
function cfg(string $key, $default = null) {
    static $loaded = false;
    if (!$loaded) {
        $loaded = true;
        $file = __DIR__ . '/../.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                $_ENV[trim($k)] = trim($v, "\t\"'");
            }
        }
    }
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : $v;
}
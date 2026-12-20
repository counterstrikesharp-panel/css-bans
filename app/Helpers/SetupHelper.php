<?php

namespace App\Helpers;

use InvalidArgumentException;

class SetupHelper
{
    /** Written to storage/ once the installer has finished. */
    public const LOCK_FILE = 'app/setup.lock';

    /**
     * The installer may only ever run on a fresh copy. Any of these means the
     * panel is already installed and /setup must stay closed:
     *  - SETUP=true in the environment
     *  - storage/app/setup.lock exists
     *  - a database is already configured (DB_DATABASE set)
     */
    public static function isInstalled(): bool
    {
        $setup = env('SETUP');
        if ($setup === true || $setup === 'true' || $setup === 1 || $setup === '1') {
            return true;
        }

        if (file_exists(storage_path(self::LOCK_FILE))) {
            return true;
        }

        return !empty(env('DB_DATABASE'));
    }

    public static function markInstalled(): void
    {
        @file_put_contents(storage_path(self::LOCK_FILE), date(DATE_ATOM) . "\n");
    }

    /**
     * One KEY=VALUE line for the .env file. Names are restricted to
     * [A-Za-z0-9_] and values may not contain control characters, so a value
     * can never start a new line (which is how extra settings were injected).
     */
    public static function envLine(string $key, $value): string
    {
        if (!preg_match('/^_?[A-Za-z][A-Za-z0-9_]*$/', $key)) {
            throw new InvalidArgumentException("Invalid setting name: {$key}");
        }

        $value = (string) ($value ?? '');

        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new InvalidArgumentException("Invalid characters in {$key}");
        }

        // Single quotes: phpdotenv takes the value literally (no escapes, no ${} expansion).
        if (strpos($value, "'") === false) {
            return "{$key}='{$value}'";
        }

        // Double quotes: phpdotenv expands ${VAR} here and only knows \\ and \" escapes.
        if (strpos($value, '${') !== false) {
            throw new InvalidArgumentException("Invalid characters in {$key}");
        }

        return $key . '="' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }

    /**
     * Set or replace one key in the .env file.
     */
    public static function setEnvValue(string $key, $value): void
    {
        $path = base_path('.env');
        $line = self::envLine($key, $value);

        $content = file_exists($path) ? (string) file_get_contents($path) : '';
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        if (preg_match($pattern, $content)) {
            $content = preg_replace_callback($pattern, fn () => $line, $content);
        } else {
            $content = rtrim($content, "\n") . "\n" . $line . "\n";
        }

        file_put_contents($path, $content);
    }
}

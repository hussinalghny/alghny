<?php
declare(strict_types=1);
/* Schema upgrades for existing installs. Safe to run many times (used by the update script and on admin pages). */

const SCHEMA_VERSION = '4';

function column_exists(string $table, string $col): bool
{
    return (bool)DB::val('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $col]);
}

/** @return string[] list of applied changes */
function run_migrations(): array
{
    $done = [];
    ensure_push_schema();
    if (!column_exists('articles', 'author_name')) {
        DB::pdo()->exec('ALTER TABLE articles ADD COLUMN author_name VARCHAR(100) NULL AFTER cover');
        $done[] = 'articles.author_name';
    }
    if (!column_exists('users', 'auth_ver')) {
        DB::pdo()->exec('ALTER TABLE users ADD COLUMN auth_ver INT UNSIGNED NOT NULL DEFAULT 0 AFTER status');
        $done[] = 'users.auth_ver';
    }
    set_setting('schema_version', SCHEMA_VERSION);
    return $done;
}

function maybe_migrate(): void
{
    if (setting('schema_version', '') !== SCHEMA_VERSION) run_migrations();
}

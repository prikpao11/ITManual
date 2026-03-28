<?php

/**
 * User storage: users.json
 * Each user: { "hash": "<password_hash>", "role": "IT"|"user" }
 * Migrates from legacy users.txt once; any plaintext hash is upgraded to password_hash().
 */

function itguide_users_json_path(): string
{
    return __DIR__ . '/users.json';
}

function itguide_users_legacy_txt_path(): string
{
    return __DIR__ . '/users.txt';
}

function itguide_stored_value_is_password_hash(string $value): bool
{
    $value = trim($value);
    if (strlen($value) < 60) {
        return false;
    }
    return strncmp($value, '$2y$', 4) === 0
        || strncmp($value, '$2a$', 4) === 0
        || strncmp($value, '$2b$', 4) === 0;
}

/**
 * If the stored value is not a bcrypt hash, treat it as plaintext and hash it.
 */
function itguide_ensure_hashed(string $stored): string
{
    $stored = trim($stored);
    if ($stored === '') {
        return '';
    }
    if (itguide_stored_value_is_password_hash($stored)) {
        return $stored;
    }
    return password_hash($stored, PASSWORD_DEFAULT);
}

/**
 * Parse legacy users.txt into the same array shape as JSON.
 *
 * @return array<string, array{hash: string, role: string}>
 */
function itguide_users_parse_txt(string $path): array
{
    $out = [];
    if (!is_readable($path)) {
        return $out;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return $out;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $parts = explode('|', $line, 3);
        if (count($parts) !== 3) {
            continue;
        }
        $u = trim($parts[0]);
        $h = trim($parts[1]);
        $r = trim($parts[2]);
        if ($u === '' || $h === '') {
            continue;
        }
        $out[$u] = [
            'hash' => itguide_ensure_hashed($h),
            'role' => ($r === 'IT') ? 'IT' : 'user',
        ];
    }
    return $out;
}

/**
 * @param array<mixed> $data
 * @return array{0: array<string, array{hash: string, role: string}>, 1: bool}
 */
function itguide_users_normalize_from_json(array $data): array
{
    $out = [];
    $dirty = false;
    foreach ($data as $username => $row) {
        if (!is_string($username) || $username === '' || !is_array($row)) {
            continue;
        }
        $rawHash = $row['hash'] ?? $row['password_hash'] ?? '';
        if (!is_string($rawHash) || trim($rawHash) === '') {
            continue;
        }
        $trimmed = trim($rawHash);
        $hash = itguide_ensure_hashed($trimmed);
        if ($hash !== $trimmed) {
            $dirty = true;
        }
        $role = $row['role'] ?? 'user';
        $role = ($role === 'IT') ? 'IT' : 'user';
        $out[$username] = ['hash' => $hash, 'role' => $role];
    }
    return [$out, $dirty];
}

/**
 * @return array<string, array{hash: string, role: string}>
 */
function itguide_users_load(): array
{
    $jsonPath = itguide_users_json_path();

    if (is_readable($jsonPath) && filesize($jsonPath) > 0) {
        $raw = file_get_contents($jsonPath);
        $decoded = json_decode($raw !== false ? $raw : '', true);
        if (is_array($decoded)) {
            [$users, $dirty] = itguide_users_normalize_from_json($decoded);
            if ($dirty && $users !== []) {
                itguide_users_save($users);
            }
            return $users;
        }
    }

    $txtPath = itguide_users_legacy_txt_path();
    if (is_readable($txtPath)) {
        $users = itguide_users_parse_txt($txtPath);
        if ($users !== [] && itguide_users_save($users)) {
            @rename($txtPath, $txtPath . '.migrated');
        }
        return $users;
    }

    return [];
}

/**
 * @param array<string, array{hash: string, role: string}> $users
 */
function itguide_users_save(array $users): bool
{
    $normalized = [];
    foreach ($users as $username => $row) {
        if (!is_array($row)) {
            continue;
        }
        $hash = isset($row['hash']) && is_string($row['hash']) ? trim($row['hash']) : '';
        if ($hash === '') {
            continue;
        }
        $hash = itguide_ensure_hashed($hash);
        $role = ($row['role'] ?? 'user') === 'IT' ? 'IT' : 'user';
        $normalized[$username] = ['hash' => $hash, 'role' => $role];
    }

    $json = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return false;
    }

    return file_put_contents(itguide_users_json_path(), $json . "\n", LOCK_EX) !== false;
}

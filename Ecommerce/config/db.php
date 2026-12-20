<?php
/**
 * MS Access Database Layer (PHP PDO_ODBC)
 * Connects to database/ecommerce.accdb using Microsoft Access Driver (*.mdb, *.accdb)
 */

declare(strict_types=1);

define('DB_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'ecommerce.accdb');

/**
 * Returns a singleton PDO connection to the MS Access database.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!file_exists(DB_FILE)) {
        throw new RuntimeException(
            'MS Access database not found at: ' . DB_FILE . '. Run database/setup_access_db.ps1 to create it.'
        );
    }

    $drivers = [
        'Microsoft Access Driver (*.mdb, *.accdb)',
        'Microsoft Access Driver (*.mdb)',
    ];

    $lastError = null;
    foreach ($drivers as $driver) {
        try {
            $dsn = "odbc:Driver={{$driver}};Dbq=" . DB_FILE . ";Uid=;Pwd=;";
            $pdo = new PDO($dsn, '', '', [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e->getMessage();
        }
    }

    throw new RuntimeException('Failed to connect to MS Access via PDO_ODBC: ' . ($lastError ?? 'Unknown error'));
}

/**
 * Normalize text encoding from MS Access ODBC (sometimes Windows-1252) to UTF-8.
 */
function db_utf8(mixed $value): mixed
{
    if (!is_string($value)) {
        return $value;
    }
    if (mb_check_encoding($value, 'UTF-8')) {
        return $value;
    }
    return mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
}

/**
 * Normalize an associative row's keys to lowercase and values to UTF-8.
 */
function db_normalize_row(array $row): array
{
    $out = [];
    foreach ($row as $k => $v) {
        $out[strtolower((string)$k)] = db_utf8($v);
    }
    return $out;
}

/**
 * Encode a string parameter for MS Access ODBC (keeps ASCII/UTF-8 safe).
 */
function db_prepare_params(array $params): array
{
    $out = [];
    foreach ($params as $p) {
        if (is_bool($p)) {
            $out[] = $p ? 1 : 0;
        } elseif (is_string($p) && !mb_check_encoding($p, 'ASCII')) {
            // Convert common UTF-8 symbols gracefully for Access ODBC drivers using ANSI code page
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $p);
            $out[] = $converted !== false ? $converted : $p;
        } else {
            $out[] = $p;
        }
    }
    return $out;
}

/**
 * Escape a string literal safely for MS Access SQL when inline literals are needed
 * (e.g. DATETIME values or fallback).
 */
function db_quote(string $value): string
{
    if (!mb_check_encoding($value, 'ASCII')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        if ($converted !== false) {
            $value = $converted;
        }
    }
    return "'" . str_replace("'", "''", $value) . "'";
}

/**
 * Returns an MS Access DATETIME literal for current or given timestamp.
 * Format: #YYYY-MM-DD HH:MM:SS#
 */
function db_now(?int $timestamp = null): string
{
    return date('Y-m-d H:i:s', $timestamp ?? time());
}

/**
 * Execute a parameterized SELECT/action query and return the PDOStatement.
 */
function db_query(string $sql, array $params = []): PDOStatement
{
    $pdo = db();
    $cleanParams = db_prepare_params($params);

    if (empty($cleanParams)) {
        $stmt = $pdo->query($sql);
        if ($stmt === false) {
            throw new RuntimeException('Query failed: ' . $sql);
        }
        return $stmt;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($cleanParams);
    return $stmt;
}

/**
 * Fetch all rows as lowercase-keyed associative arrays.
 */
function db_fetch_all(string $sql, array $params = []): array
{
    $stmt = db_query($sql, $params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    return array_map('db_normalize_row', $rows);
}

/**
 * Fetch a single row as a lowercase-keyed associative array, or null.
 */
function db_fetch_one(string $sql, array $params = []): ?array
{
    $stmt = db_query($sql, $params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();
    return is_array($row) ? db_normalize_row($row) : null;
}

/**
 * Fetch a single scalar value (first column of first row).
 */
function db_scalar(string $sql, array $params = [], mixed $default = null): mixed
{
    $stmt = db_query($sql, $params);
    $val = $stmt->fetchColumn();
    $stmt->closeCursor();
    if ($val === false || $val === null) {
        return $default;
    }
    return db_utf8($val);
}

/**
 * Execute an UPDATE/DELETE/INSERT query and return affected row count.
 */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db_query($sql, $params);
    $count = $stmt->rowCount();
    $stmt->closeCursor();
    return $count;
}

/**
 * Execute an INSERT query and return the new AutoNumber ID via @@IDENTITY.
 */
function db_insert(string $sql, array $params = []): int
{
    $stmt = db_query($sql, $params);
    $stmt->closeCursor();
    $idStmt = db()->query('SELECT @@IDENTITY AS new_id');
    $newId = $idStmt->fetchColumn();
    $idStmt->closeCursor();
    return (int)$newId;
}

/**
 * Check if an error is a duplicate key / unique index violation in MS Access.
 */
function db_is_duplicate_error(Throwable $e): bool
{
    $msg = strtolower($e->getMessage());
    return str_contains($msg, 'duplicate')
        || str_contains($msg, '23000')
        || str_contains($msg, 'unique');
}

/**
 * Format an MS Access date string safely for UI display.
 */
function format_date(?string $dateStr, string $format = 'M j, Y'): string
{
    if (!$dateStr) {
        return '—';
    }
    $ts = strtotime($dateStr);
    return $ts ? date($format, $ts) : $dateStr;
}

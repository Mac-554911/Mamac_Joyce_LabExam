<?php

declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');

session_set_cookie_params([
    'httponly' => true,                    
    'samesite' => 'Lax',             
    'secure'   => !empty($_SERVER['HTTPS']), 
]);
session_start();

const DB_FILE = __DIR__ . '/../data/icezer.sqlite';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Cannot open the database. Make sure the "data" folder exists and is writable.');
        }

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name    TEXT NOT NULL,
                middle_name   TEXT NOT NULL DEFAULT '',
                last_name     TEXT NOT NULL,
                contact       TEXT NOT NULL,
                email         TEXT NOT NULL UNIQUE COLLATE NOCASE,
                address       TEXT NOT NULL,
                username      TEXT NOT NULL UNIQUE COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                created_at    TEXT NOT NULL DEFAULT (datetime('now'))
            )
            SQL
        );
    }

    return $pdo;
}

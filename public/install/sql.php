<?php
/**
 * Robust SQL file splitter + runner used by the installer and (optionally) the
 * updater. Splits a script into individual statements while respecting quoted
 * strings and comments, so semicolons inside string literals (e.g. "&amp;")
 * do not break statement boundaries.
 */

declare(strict_types=1);

/**
 * @return array<int,string> individual SQL statements (no trailing semicolons)
 */
function sm_split_sql(string $sql): array
{
    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inBacktick = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $len ? $sql[$i + 1] : '';

        // Handle end of line comment.
        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
            }
            continue;
        }
        // Handle end of block comment.
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }

        if (!$inSingle && !$inDouble && !$inBacktick) {
            // Start of comments (-- or #, and block).
            if ($ch === '-' && $next === '-') {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        // Quote toggling (respecting escapes).
        if ($ch === "'" && !$inDouble && !$inBacktick) {
            if ($inSingle) {
                // Escaped quote via backslash or doubled quote.
                $prev = $i > 0 ? $sql[$i - 1] : '';
                if ($prev === '\\') {
                    $buffer .= $ch;
                    continue;
                }
                if ($next === "'") {
                    $buffer .= "''";
                    $i++;
                    continue;
                }
                $inSingle = false;
            } else {
                $inSingle = true;
            }
            $buffer .= $ch;
            continue;
        }
        if ($ch === '"' && !$inSingle && !$inBacktick) {
            $prev = $i > 0 ? $sql[$i - 1] : '';
            if (!($inDouble && $prev === '\\')) {
                $inDouble = !$inDouble;
            }
            $buffer .= $ch;
            continue;
        }
        if ($ch === '`' && !$inSingle && !$inDouble) {
            $inBacktick = !$inBacktick;
            $buffer .= $ch;
            continue;
        }

        // Statement terminator at top level.
        if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }

        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

/**
 * Execute every statement in a SQL file against a PDO connection.
 * @return array{ok:bool,count:int,error:string}
 */
function sm_run_sql_file(PDO $pdo, string $path): array
{
    if (!is_file($path)) {
        return ['ok' => false, 'count' => 0, 'error' => 'SQL file missing: ' . $path];
    }
    $sql = (string) file_get_contents($path);
    $statements = sm_split_sql($sql);
    $count = 0;
    foreach ($statements as $stmt) {
        // Skip pure directives that some environments dislike are still fine to run.
        try {
            $pdo->exec($stmt);
            $count++;
        } catch (Throwable $e) {
            return ['ok' => false, 'count' => $count, 'error' => $e->getMessage() . ' -- near: ' . substr($stmt, 0, 120)];
        }
    }
    return ['ok' => true, 'count' => $count, 'error' => ''];
}

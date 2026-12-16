<?php

/**
 * Appends one error entry per line to error_logs.txt, with date and time.
 */
function logError(string $message, string $file = '', int $line = 0, string $level = 'ERROR'): bool
{
    $logFile = __DIR__ . '/error_logs.txt';
    $dateTime = date('Y-m-d H:i:s');

    // Keep each entry on a single line
    $message = trim(preg_replace('/\s+/', ' ', $message));

    $entry = "[$dateTime] [$level] $message";
    if ($file !== '') {
        $entry .= " in $file";
        if ($line > 0) {
            $entry .= " on line $line";
        }
    }
    $entry .= PHP_EOL;

    return file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX) !== false;
}

/**
 * Handler for PHP errors (warnings, notices, etc.).
 */
function customErrorHandler(int $errno, string $errstr, string $errfile, int $errline): bool
{
    $levels = [
        E_WARNING => 'WARNING',
        E_NOTICE => 'NOTICE',
        E_USER_ERROR => 'USER_ERROR',
        E_USER_WARNING => 'USER_WARNING',
        E_USER_NOTICE => 'USER_NOTICE',
        E_DEPRECATED => 'DEPRECATED',
        E_USER_DEPRECATED => 'USER_DEPRECATED',
    ];

    logError($errstr, $errfile, $errline, $levels[$errno] ?? 'ERROR');

    return true; // prevents PHP's default handler from also running
}

/**
 * Handler for uncaught exceptions.
 */
function customExceptionHandler(Throwable $e): void
{
    logError(get_class($e) . ': ' . $e->getMessage(), $e->getFile(), $e->getLine(), 'EXCEPTION');
    http_response_code(500);
    echo 'An unexpected error occurred.';
}

/**
 * Catches fatal errors that the normal handler can't.
 */
function fatalErrorHandler(): void
{
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        logError($error['message'], $error['file'], $error['line'], 'FATAL');
    }
}

set_error_handler('customErrorHandler');
set_exception_handler('customExceptionHandler');
register_shutdown_function('fatalErrorHandler');

// --- Usage examples ---
// logError('Database connection failed');
// echo $undefinedVariable;          // logged as a NOTICE/WARNING
// throw new Exception('Oops');      // logged as an EXCEPTION
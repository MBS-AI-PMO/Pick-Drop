<?php
  
function active_class($path, $active = 'active') {
    return request()->is(...(array)$path) ? $active : '';
}

function is_active_route($path) {
    return request()->is(...(array)$path) ? 'true' : 'false';
}

function show_class($path) {
    return request()->is(...(array)$path) ? 'show' : '';
}

/**
 * Institutions stay in the database and APIs. Set this to true to show them again.
 */
function institutions_visible(): bool
{
    return false;
}

/**
 * Absolute URL for a file on the public disk.
 *
 * Uses the current request host (see AppServiceProvider), so mobile apps
 * are not sent links from a stale APP_URL / tunnel hostname.
 */
function public_storage_url(?string $path): ?string
{
    if ($path === null) {
        return null;
    }

    $path = str_replace('\\', '/', trim($path));

    if ($path === '') {
        return null;
    }

    if (preg_match('#^https?://#i', $path) === 1) {
        return $path;
    }

    $path = ltrim($path, '/');

    if (str_starts_with($path, 'storage/')) {
        $path = substr($path, strlen('storage/'));
    }

    return url('storage/'.$path);
}

/**
 * Safe list URL from a return query, limited to that list's own filters.
 */
function list_return_url(string $routeName, array $allowed = ['search', 'status', 'page', 'type']): string
{
    $request = request();
    $fallback = route($routeName);
    $return = $request->input('return', $request->query('return'));

    if (! is_string($return) || trim($return) === '') {
        return $fallback;
    }

    $parts = parse_url(trim($return));
    if (! is_array($parts)) {
        return $fallback;
    }

    $index = parse_url($fallback) ?: [];
    $indexHost = $index['host'] ?? $request->getHost();
    $returnHost = $parts['host'] ?? $indexHost;
    if (strcasecmp((string) $returnHost, (string) $indexHost) !== 0) {
        return $fallback;
    }

    $indexPath = $index['path'] ?? '';
    $returnPath = $parts['path'] ?? '';
    if ($returnPath !== $indexPath) {
        return $fallback;
    }

    $query = [];
    if (! empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    $allowedQuery = array_intersect_key($query, array_flip($allowed));

    return $allowedQuery === []
        ? $fallback
        : route($routeName, $allowedQuery);
}

/**
 * Error text that is safe to show on screen: our own messages pass through, database errors become plain English.
 * The full technical error is still written to the log by the caller.
 */
function friendly_error(\Throwable $e): string
{
    if (! $e instanceof \PDOException) {
        return $e->getMessage();
    }

    return match ((int) ($e->errorInfo[1] ?? 0)) {
        1451 => 'This record is still being used by other records, so it cannot be deleted.',
        1062 => 'A record with the same details already exists.',
        default => 'Something went wrong while saving. Please try again.',
    };
}

<?php

function storage_driver(): string
{
    global $config;
    return (string) ($config['storage']['driver'] ?? 'local');
}

function public_media_url(string $path): string
{
    global $config;
    $path = ltrim($path, '/');
    if (is_chat_media_path($path)) {
        return '';
    }
    $base = trim((string) ($config['storage']['public_base_url'] ?? ''));
    if ($base !== '') {
        return rtrim($base, '/') . '/' . $path;
    }

    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host !== '' && str_starts_with($host, 'admin.')) {
        $publicHost = preg_replace('/^admin\./i', '', preg_replace('/:\d+$/', '', $host));
        $appBase = public_media_app_base_url();
        if ($appBase !== '' && preg_match('#^https?://#i', $appBase)) {
            return rtrim($appBase, '/') . '/' . $path;
        }

        $basePath = '';
        if ($appBase !== '' && $appBase !== '/') {
            $basePath = '/' . trim($appBase, '/');
        }

        return request_scheme() . '://' . $publicHost . $basePath . '/' . $path;
    }

    $mediaBase = public_media_app_base_url();
    if ($mediaBase !== '') {
        return $mediaBase . '/' . $path;
    }

    return base_url($path);
}

function public_media_app_base_url(): string
{
    $base = defined('BASE_URL') ? trim((string) BASE_URL) : '';
    if ($base === '' || $base === '/') {
        return '';
    }

    $base = rtrim($base, '/');
    foreach (['/api', '/admin'] as $suffix) {
        if (str_ends_with(strtolower($base), $suffix)) {
            $base = substr($base, 0, -strlen($suffix));
            break;
        }
    }

    return rtrim($base, '/');
}

function public_media_local_file_exists(?string $path): bool
{
    $path = trim((string) $path);
    if ($path === '') {
        return false;
    }

    if (preg_match('#^https?://#i', $path)) {
        return true;
    }

    $normalized = str_replace('\\', '/', ltrim($path, '/'));
    if ($normalized === '' || str_contains($normalized, "\0") || preg_match('#(^|/)\.\.(?:/|$)#', $normalized)) {
        return false;
    }

    return is_file(APP_ROOT . '/' . $normalized);
}

function public_media_display_path(?string $preferred, ?string $fallback = null): string
{
    global $config;
    $candidates = [$preferred, $fallback];
    $publicBase = trim((string) ($config['storage']['public_base_url'] ?? ''));

    foreach ($candidates as $candidate) {
        $candidate = trim((string) $candidate);
        if ($candidate === '') {
            continue;
        }

        if ($publicBase !== '' || public_media_local_file_exists($candidate)) {
            return $candidate;
        }
    }

    return '';
}

function private_storage_path(string $path): string
{
    global $config;
    $root = trim((string) ($config['storage']['private_root'] ?? 'storage'), '/');
    return APP_ROOT . '/' . $root . '/' . ltrim($path, '/');
}

function storage_visibility_for_path(string $path): string
{
    return is_chat_media_path($path) || str_starts_with(ltrim($path, '/'), 'storage/verification/') ? 'private' : 'public';
}

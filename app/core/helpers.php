<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path === '' ? '/' : '/' . $path);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(Csrf::token()) . '">';
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function format_rupiah(string|int|float $amount): string
{
    $formatted = number_format((float) $amount, 2, ',', '.');
    if (str_ends_with($formatted, ',00')) {
        $formatted = substr($formatted, 0, -3);
    }

    return 'Rp ' . $formatted;
}

function normalize_security_answer(string $answer): string
{
    $answer = trim($answer);
    return function_exists('mb_strtolower')
        ? mb_strtolower($answer, 'UTF-8')
        : strtolower($answer);
}

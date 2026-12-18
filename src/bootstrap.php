<?php

declare(strict_types=1);

// Autoloader sederhana: App\Math\Fraction → src/Math/Fraction.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

mb_internal_encoding('UTF-8');

function e(string $s): string
{
    return \App\View\Html::e($s);
}

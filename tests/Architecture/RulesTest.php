<?php

use Tests\TestCase;

uses(TestCase::class);

/** Static checks that keep the code base honest. They scan source files, no framework needed. */
function phpFiles(string $dir): array
{
    $files = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->isFile() && $f->getExtension() === 'php') {
            $files[] = $f->getPathname();
        }
    }

    return $files;
}

it('keeps every app file at or under 150 lines', function () {
    $tooLong = [];
    foreach (phpFiles(base_path('app')) as $file) {
        $lines = count(file($file));
        if ($lines > 150) {
            $tooLong[] = str_replace(base_path().'/', '', $file)." ({$lines})";
        }
    }
    expect($tooLong)->toBe([]);
});

it('writes payment status only inside StateMachine', function () {
    $patterns = [
        '/->status\s*=[^=]/',
        '/update\(\s*\[\s*[\'"]status[\'"]/',
        '/forceFill\(\s*\[\s*[\'"]status[\'"]/',
        '/[\'"]status[\'"]\s*=>\s*PaymentStatus::(?!class)/',
    ];
    $offenders = [];
    foreach (phpFiles(base_path('app')) as $file) {
        // Only files that work with payments. Connections, endpoints and API keys have their own "status" field.
        if (str_ends_with($file, 'Payments/Services/StateMachine.php') || str_contains($file, '/Models/')
            || ! preg_match('/\bPayment::|App\\\\Models\\\\Payment;|Payment\\$|\\$payment\\b/', file_get_contents($file))) {
            continue;
        }
        $code = file_get_contents($file);
        foreach ($patterns as $re) {
            if (preg_match($re, $code)) {
                $offenders[] = str_replace(base_path().'/', '', $file);
            }
        }
    }
    expect(array_values(array_unique($offenders)))->toBe([]);
});

it('uses no floats in payment code', function () {
    $offenders = [];
    foreach (phpFiles(base_path('app/Payments')) as $file) {
        if (preg_match('/\bfloat\b|floatval|\(float\)|\bdouble\b/i', file_get_contents($file))) {
            $offenders[] = str_replace(base_path().'/', '', $file);
        }
    }
    expect($offenders)->toBe([]);
});

it('keeps pay and API controllers and Filament classes away from provider gateways', function () {
    // Inbound hook controllers are provider-specific by nature (signatures, event keys), so they are exempt.
    $offenders = [];
    foreach (['app/Http/Controllers/Api', 'app/Http/Controllers/Pay', 'app/Http/Pay', 'app/Filament'] as $dir) {
        if (! is_dir(base_path($dir))) {
            continue;
        }
        foreach (phpFiles(base_path($dir)) as $file) {
            if (str_contains(file_get_contents($file), 'App\\Payments\\Gateways')) {
                $offenders[] = str_replace(base_path().'/', '', $file);
            }
        }
    }
    expect($offenders)->toBe([]);
});

<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentSetting;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;

class InvoicePdfService
{
    public function output(Invoice $invoice, PaymentSetting $settings, bool $isReceipt = false): string
    {
        $this->ensureDompdfAutoload();

        $invoice->loadMissing(['items', 'customer', 'student', 'payments']);

        $html = view('mail.invoice-pdf', [
            'invoice' => $invoice,
            'settings' => $settings,
            'isReceipt' => $isReceipt,
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');
        $options->set('chroot', [base_path()]);
        // Dompdf multiplies line-height by the font's own height (1.2207 for Carlito). Cancel that out so
        // line spacing matches the browser.
        $options->set('fontHeightRatio', 1 / 1.2207);

        // Dompdf keeps prepared copies of our fonts; vendor/ may be read-only on the server.
        $fontDir = storage_path('framework/cache/dompdf');
        File::ensureDirectoryExists($fontDir);
        $options->set('fontDir', $fontDir);
        $options->set('fontCache', $fontDir);

        $dompdf = new Dompdf($options);
        // The same font files the on-screen invoice uses.
        foreach (['Regular' => ['normal', 'normal'], 'Bold' => ['bold', 'normal'], 'Italic' => ['normal', 'italic']] as $file => [$weight, $style]) {
            $dompdf->getFontMetrics()->registerFont(
                ['family' => 'Carlito', 'weight' => $weight, 'style' => $style],
                public_path("fonts/carlito/Carlito-{$file}.ttf")
            );
        }

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function ensureDompdfAutoload(): void
    {
        static $ready = false;
        if ($ready || class_exists(Dompdf::class)) {
            $ready = true;

            return;
        }

        $vendor = base_path('vendor');
        $cpdf = $vendor . '/dompdf/dompdf/lib/Cpdf.php';
        if (is_file($cpdf)) {
            require_once $cpdf;
        }

        $safe = $vendor . '/thecodingmachine/safe';
        foreach ([
            $safe . '/lib/special_cases.php',
            $safe . '/generated/pcre.php',
            $safe . '/generated/strings.php',
            $safe . '/generated/mbstring.php',
            $safe . '/generated/filesystem.php',
            $safe . '/generated/iconv.php',
            $safe . '/generated/fileinfo.php',
            $safe . '/generated/json.php',
        ] as $file) {
            if (is_file($file)) {
                require_once $file;
            }
        }

        spl_autoload_register(static function (string $class) use ($vendor): void {
            $prefixes = [
                'Dompdf\\' => $vendor . '/dompdf/dompdf/src/',
                'FontLib\\' => $vendor . '/dompdf/php-font-lib/src/FontLib/',
                'Svg\\' => $vendor . '/dompdf/php-svg-lib/src/Svg/',
                'Masterminds\\' => $vendor . '/masterminds/html5/src/',
                'Sabberworm\\CSS\\' => $vendor . '/sabberworm/php-css-parser/src/',
            ];

            foreach ($prefixes as $prefix => $dir) {
                if (!str_starts_with($class, $prefix)) {
                    continue;
                }

                $path = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($path)) {
                    require $path;
                }

                return;
            }
        });

        $ready = true;
    }
}

<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentSetting;
use Dompdf\Dompdf;
use Dompdf\Options;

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
            'brand' => 'PickDrop',
        ])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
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

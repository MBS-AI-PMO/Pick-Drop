{{-- PDF version. The content and styling come from the same files as the on-screen invoice. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $isReceipt ? 'Receipt' : 'Invoice' }} {{ $invoice->invoice_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 48px 56px; }
        body { margin: 0; }
        @include('pickdrop.payments.partials.document-styles')
    </style>
</head>
<body>
    @include('pickdrop.payments.partials.document')
</body>
</html>

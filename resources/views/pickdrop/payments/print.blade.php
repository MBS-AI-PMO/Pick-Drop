{{-- On-screen version. The content and styling come from the same files as the PDF. --}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  {{-- Phones show the whole A4 page scaled down, so the layout never differs from the PDF. --}}
  <meta name="viewport" content="width=842">
  <title>{{ $isReceipt ? 'Receipt' : 'Invoice' }} {{ $invoice->invoice_number }}</title>
  <style>
    @foreach(['Regular' => '400 normal', 'Bold' => '700 normal', 'Italic' => '400 italic'] as $file => $face)
    @font-face {
      font-family: 'Carlito';
      src: url('{{ asset("fonts/carlito/Carlito-{$file}.ttf") }}') format('truetype');
      font-weight: {{ explode(' ', $face)[0] }};
      font-style: {{ explode(' ', $face)[1] }};
    }
    @endforeach
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    body { margin: 0; background: #e9ecf1; -webkit-text-size-adjust: 100%; }
    .toolbar { width: 794px; margin: 0 auto; padding: 20px 0 0; text-align: right; }
    .toolbar a, .toolbar button {
      display: inline-block; box-sizing: border-box; height: 38px; margin-left: 6px; padding: 0 16px; border: 1px solid #c4cad4; border-radius: 6px;
      background: #fff; color: #1a1a1a; font: bold 14px/36px 'Carlito', sans-serif; text-decoration: none; cursor: pointer; vertical-align: top;
    }
    .toolbar a:hover, .toolbar button:hover { background: #f3f5f8; }
    .toolbar .primary { background: #2f5496; border-color: #2f5496; color: #fff; }
    .toolbar .primary:hover { background: #264478; }
    /* A4 at 96dpi, with the same margins as the PDF page. */
    .sheet { box-sizing: border-box; width: 793.7px; min-height: 1122.5px; margin: 16px auto 40px; padding: 48px 56px; background: #fff; box-shadow: 0 4px 18px rgba(16, 24, 40, .14); }
    @page { size: A4 portrait; margin: 0; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .sheet { min-height: 0; margin: 0; box-shadow: none; -webkit-box-decoration-break: clone; box-decoration-break: clone; }
    }
    @include('pickdrop.payments.partials.document-styles')
  </style>
</head>
<body>
  @php $type = $isReceipt ? ['type' => 'receipt'] : []; @endphp
  <div class="toolbar">
    <a href="{{ route('payments.show', $invoice) }}">Back</a>
    @if($invoice->isPaid())
      <a href="{{ route('payments.print', [$invoice] + ($isReceipt ? [] : ['type' => 'receipt'])) }}">{{ $isReceipt ? 'View invoice' : 'View receipt' }}</a>
    @endif
    <button type="button" onclick="window.print()">Print</button>
    <a class="primary" href="{{ route('payments.pdf', [$invoice] + $type) }}">Download PDF</a>
  </div>

  <div class="sheet">
    @include('pickdrop.payments.partials.document')
  </div>
</body>
</html>

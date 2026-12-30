{{-- Styles for the invoice document. Shared by the on-screen page and the PDF (dompdf), so keep to CSS that
     both render the same way: tables and px sizes only, no flex, grid or CSS variables. --}}
.doc { font-family: 'Carlito', sans-serif; font-size: 12px; line-height: 18px; color: #1a1a1a; font-kerning: none; font-variant-ligatures: none; }
.doc table { width: 100%; border-collapse: collapse; border-spacing: 0; }
.doc td, .doc th { padding: 0; vertical-align: top; text-align: left; font-weight: normal; }
.doc b, .doc th { font-weight: bold; }
.doc .right { text-align: right; }
.doc .center { text-align: center; }

.doc .logo { display: block; max-width: 180px; max-height: 58px; }
.doc .wordmark { font-size: 32px; line-height: 40px; font-weight: bold; color: #1f3864; }
.doc .wordmark span { color: #e0142c; }
.doc .title { margin-top: 8px; font-size: 27px; line-height: 32px; font-weight: bold; color: #2f5496; }
.doc .status { margin-top: 4px; font-size: 11px; line-height: 16px; font-weight: bold; letter-spacing: 0.6px; }
.doc .meta td { white-space: nowrap; line-height: 20px; }
.doc .meta .label { padding-right: 8px; text-align: right; font-weight: bold; }
.doc .meta .value { width: 108px; }

.doc .parties { margin-top: 26px; }
.doc .parties td { width: 50%; padding-right: 24px; }
.doc .heading { margin-bottom: 4px; font-size: 10px; line-height: 14px; font-weight: bold; letter-spacing: 0.6px; color: #595959; }
.doc .name { font-size: 14.5px; line-height: 22px; font-weight: bold; }

.doc .grid { border: 1px solid #1a1a1a; }
.doc .grid th, .doc .grid td { padding: 5px 7px; border: 1px solid #1a1a1a; }
.doc .grid th { background-color: #2f5496; color: #ffffff; font-size: 11.5px; }
.doc .grid th.right { text-align: right; }
.doc .grid th.center { text-align: center; }
.doc .grid .money { white-space: nowrap; }
.doc .grid tr.balance td { background-color: #d9e2f3; font-weight: bold; }
.doc .items { margin-top: 24px; }
.doc .words { margin-top: 14px; }
.doc .section { margin-top: 18px; margin-bottom: 6px; font-size: 12.5px; font-weight: bold; }
.doc .notes td { padding-bottom: 3px; }
.doc .notes .dot { width: 16px; text-align: center; }
.doc .sign { width: 194px; margin-top: 44px; padding-top: 6px; border-top: 1px solid #1a1a1a; font-weight: bold; }
.doc .thanks { margin-top: 22px; text-align: center; font-style: italic; color: #404040; }
.doc tr { page-break-inside: avoid; }

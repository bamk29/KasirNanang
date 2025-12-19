@php
    // --- KONFIGURASI ---
    $MAX_WIDTH = 30;
    $separator = str_repeat('-', $MAX_WIDTH);
    
    // --- HELPER FUNCTIONS (Anonymous style for Blade) ---
    $createRow = function ($left, $right, $width = 30) {
        $left = $left ?? '';
        $right = $right ?? '';
        $padding = $width - strlen($left) - strlen($right);
        
        if ($padding < 0) {
            // Truncate left if too long
            $left = substr($left, 0, $width - strlen($right) - 1);
            $padding = $width - strlen($left) - strlen($right);
        }
        
        return $left . str_repeat(' ', max(0, $padding)) . $right;
    };

    $centerText = function ($text, $width = 30) {
        $len = strlen($text);
        if ($len >= $width) return $text; // No centering needed
        $padLeft = floor(($width - $len) / 2);
        return str_repeat(' ', $padLeft) . $text;
    };

    // --- BUFFER OUTPUT ---
    $lines = [];

    // HEADER
    $lines[] = $centerText(\App\Models\Setting::getValue('store_name', 'KasirNanang'));
    $lines[] = $centerText(\App\Models\Setting::getValue('store_address', ''));
    $lines[] = $separator;

    // INFO
    // Date | Kasir (Short)
    // d/m/y H:i is 14 chars. 28 - 14 - 1 = 17 chars for cashier.
    $date = $transaction->created_at->format('d/m/y H:i');
    $cashier = Str::limit($transaction->user->name, 10, ''); 
    $lines[] = $createRow($date, 'Ksr:' . $cashier);
    
    $shortInv = 'No:' . (strlen($transaction->invoice_number) > 15 ? '..' . substr($transaction->invoice_number, -15) : $transaction->invoice_number);
    $lines[] = $shortInv; // No row needed, just print

    if ($transaction->customer) {
        $custName = Str::limit($transaction->customer->name, 20, '');
        $lines[] = 'Pel:' . $custName;
    }
    $lines[] = $separator;

    // ITEMS
    foreach ($transaction->details as $detail) {
        // Product Name (Full line if long, or wrapped?)
        // Server example prints name on one line, details on next.
        $lines[] = Str::limit($detail->product->name, 28, '');
        
        // Qty x Price = Subtotal
        // Example: "1 x 5.000" (left) ... "5.000" (right)
        $qty = rtrim(rtrim(number_format($detail->quantity, 2, ',', '.'), '0'), ',');
        $price = number_format($detail->price, 0, ',', '.');
        $subtotal = number_format($detail->subtotal, 0, ',', '.');
        
        $leftDetail = "$qty x $price";
        $lines[] = $createRow($leftDetail, $subtotal);
    }
    
    $lines[] = $separator;

    // TOTALS
    if (isset($totalReductionAmountRaw) && $totalReductionAmountRaw > 0) {
        $lines[] = $createRow("POTONGAN", "-" . number_format($totalReductionAmountRaw, 0, ',', '.'));
    }
    
    if (isset($oldDebtPaid) && $oldDebtPaid > 0) {
        $lines[] = $createRow("Tagihan Ini", number_format($itemSubtotal, 0, ',', '.'));
        $lines[] = $createRow("Byr Hutang", number_format($oldDebtPaid, 0, ',', '.'));
        $lines[] = $separator;
    }

    $lines[] = $createRow("TOTAL", number_format($transaction->total_amount, 0, ',', '.'));
    $lines[] = $createRow("BAYAR", number_format($transaction->paid_amount, 0, ',', '.'));
    $lines[] = $createRow("KEMBALI", number_format($transaction->change_amount, 0, ',', '.'));
    
    // HUTANG & FOOTER
    if ($transaction->customer && $transaction->customer->debt > 0) {
        $lines[] = $separator;
        $lines[] = $centerText("-- SISA HUTANG --");
        $lines[] = $createRow("SISA", number_format($transaction->customer->debt, 0, ',', '.'));
    } elseif (isset($oldDebtPaid) && $oldDebtPaid > 0) {
        $lines[] = $separator;
        $lines[] = $centerText("-- HUTANG LUNAS --");
    }

    $lines[] = $separator;
    $lines[] = $centerText("Terima Kasih");
    $lines[] = $centerText("Barang yg dibeli");
    $lines[] = $centerText("tidak dapat dikembalikan");
    $lines[] = $centerText("");
    $lines[] = $centerText("_Powered by KasirNanang_");
    
    $receiptText = implode("\n", $lines);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->invoice_number }}</title>
    <style>
        @page {
            size: 58mm auto;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            width: 58mm; /* Standard 58mm */
        }
        pre {
            font-family:  monospace; /* Force monospace */
            font-size: 13px; /* Reduced for tighter fit */
            font-weight: bold; /* Bold for better readability on thermal paper */
            line-height: 1.1; /* Tight spacing */
            margin: 0;
            white-space: pre-wrap; /* Wrap if absolutely necessary, but we control width */
            padding-left: 0; /* Or 2px if hardware margin needs it */
            overflow-x: hidden;
        }
        .actions {
            margin-bottom: 10px;
            text-align: center;
        }
        @media print {
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">🖨️ Print</button>
        <button onclick="window.close()">✖️ Close</button>
    </div>
    
    <!-- Render the raw text receipt -->
    <pre>{{ $receiptText }}</pre>

    <script>
        window.onload = function() {
            window.print();
            window.onafterprint = function() {
                setTimeout(function() { window.close(); }, 500);
            };
        }
    </script>
</body>
</html>

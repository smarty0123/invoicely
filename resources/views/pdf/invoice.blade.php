<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            padding: 40px;
        }
        .header {
            display: table;
            width: 100%;
            margin-bottom: 40px;
        }
        .header-left, .header-right {
            display: table-cell;
            vertical-align: top;
        }
        .header-right {
            text-align: right;
        }
        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 5px;
        }
        .invoice-title {
            font-size: 32px;
            font-weight: bold;
            color: #111;
            margin-bottom: 10px;
        }
        .invoice-number {
            font-size: 14px;
            color: #666;
        }
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 40px;
        }
        .info-block {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .info-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 5px;
        }
        .info-value {
            font-size: 12px;
            color: #333;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 10px;
        }
        .status-draft { background: #e5e7eb; color: #374151; }
        .status-sent { background: #dbeafe; color: #1e40af; }
        .status-viewed { background: #fef3c7; color: #92400e; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-overdue { background: #fee2e2; color: #991b1b; }
        .status-cancelled { background: #e5e7eb; color: #374151; }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        table.items th {
            background: #f3f4f6;
            padding: 12px 8px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            font-weight: bold;
            color: #666;
            border-bottom: 2px solid #e5e7eb;
        }
        table.items th.right, table.items td.right {
            text-align: right;
        }
        table.items td {
            padding: 12px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .totals {
            width: 300px;
            margin-left: auto;
        }
        .totals-row {
            display: table;
            width: 100%;
            padding: 8px 0;
        }
        .totals-label, .totals-value {
            display: table-cell;
        }
        .totals-label {
            color: #666;
        }
        .totals-value {
            text-align: right;
            font-weight: bold;
        }
        .totals-row.grand-total {
            border-top: 2px solid #e5e7eb;
            padding-top: 12px;
            margin-top: 8px;
        }
        .totals-row.grand-total .totals-label,
        .totals-row.grand-total .totals-value {
            font-size: 16px;
            color: #111;
        }
        .notes-section {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
        }
        .notes-section h4 {
            font-size: 11px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 8px;
        }
        .notes-section p {
            font-size: 11px;
            color: #555;
            line-height: 1.6;
        }
        .footer {
            position: fixed;
            bottom: 40px;
            left: 40px;
            right: 40px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <div class="company-name">{{ $invoice->organization->name }}</div>
            @if($invoice->organization->address)
                <div style="color: #666; font-size: 11px;">{{ $invoice->organization->address }}</div>
            @endif
            @if($invoice->organization->city || $invoice->organization->country)
                <div style="color: #666; font-size: 11px;">
                    {{ collect([$invoice->organization->city, $invoice->organization->postal_code, $invoice->organization->country])->filter()->join(', ') }}
                </div>
            @endif
            @if($invoice->organization->tax_number)
                <div style="color: #666; font-size: 11px;">Tax ID: {{ $invoice->organization->tax_number }}</div>
            @endif
        </div>
        <div class="header-right">
            <div class="invoice-title">INVOICE</div>
            <div class="invoice-number">{{ $invoice->invoice_number }}</div>
            <div class="status-badge status-{{ $invoice->status }}">{{ ucfirst($invoice->status) }}</div>
        </div>
    </div>

    <div class="info-section">
        <div class="info-block">
            <div class="info-label">Bill To</div>
            <div class="info-value">
                <strong>{{ $invoice->client->name }}</strong><br>
                @if($invoice->client->address)
                    {{ $invoice->client->address }}<br>
                @endif
                @if($invoice->client->city || $invoice->client->postal_code)
                    {{ collect([$invoice->client->city, $invoice->client->postal_code])->filter()->join(', ') }}<br>
                @endif
                @if($invoice->client->country)
                    {{ $invoice->client->country }}<br>
                @endif
                @if($invoice->client->email)
                    {{ $invoice->client->email }}<br>
                @endif
                @if($invoice->client->tax_number)
                    Tax ID: {{ $invoice->client->tax_number }}
                @endif
            </div>
        </div>
        <div class="info-block" style="text-align: right;">
            <div style="margin-bottom: 15px;">
                <div class="info-label">Issue Date</div>
                <div class="info-value">{{ $invoice->issue_date->format('M d, Y') }}</div>
            </div>
            <div style="margin-bottom: 15px;">
                <div class="info-label">Due Date</div>
                <div class="info-value">{{ $invoice->due_date->format('M d, Y') }}</div>
            </div>
            @if($invoice->paid_at)
                <div>
                    <div class="info-label">Paid Date</div>
                    <div class="info-value">{{ $invoice->paid_at->format('M d, Y') }}</div>
                </div>
            @endif
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 50%;">Description</th>
                <th class="right" style="width: 12%;">Quantity</th>
                <th class="right" style="width: 15%;">Unit Price</th>
                <th class="right" style="width: 10%;">Tax</th>
                <th class="right" style="width: 13%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="right">{{ number_format($item->quantity, 2) }}</td>
                    <td class="right">{{ number_format($item->unit_price, 2) }} {{ $invoice->currency }}</td>
                    <td class="right">{{ number_format($item->tax_rate, 1) }}%</td>
                    <td class="right">{{ number_format($item->amount, 2) }} {{ $invoice->currency }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="totals-row">
            <div class="totals-label">Subtotal</div>
            <div class="totals-value">{{ number_format($invoice->subtotal, 2) }} {{ $invoice->currency }}</div>
        </div>
        <div class="totals-row">
            <div class="totals-label">Tax</div>
            <div class="totals-value">{{ number_format($invoice->tax_amount, 2) }} {{ $invoice->currency }}</div>
        </div>
        @if($invoice->discount_amount > 0)
            <div class="totals-row">
                <div class="totals-label">Discount</div>
                <div class="totals-value">-{{ number_format($invoice->discount_amount, 2) }} {{ $invoice->currency }}</div>
            </div>
        @endif
        <div class="totals-row grand-total">
            <div class="totals-label">Total Due</div>
            <div class="totals-value">{{ number_format($invoice->total, 2) }} {{ $invoice->currency }}</div>
        </div>
    </div>

    @if($invoice->notes || $invoice->terms)
        <div class="notes-section">
            @if($invoice->notes)
                <div style="margin-bottom: 20px;">
                    <h4>Notes</h4>
                    <p>{{ $invoice->notes }}</p>
                </div>
            @endif
            @if($invoice->terms)
                <div>
                    <h4>Terms & Conditions</h4>
                    <p>{{ $invoice->terms }}</p>
                </div>
            @endif
        </div>
    @endif

    <div class="footer">
        Thank you for your business!
    </div>
</body>
</html>

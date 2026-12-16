@php
    /** @var \App\Models\Invoice $invoice */
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invoice {{ $invoice->number }}</title>
<style>
  @page { margin: 36px 42px; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2a37; line-height: 1.45; }
  h1 { font-size: 22px; margin: 0 0 2px; color: #0f5132; letter-spacing: .5px; }
  .muted { color: #6b7280; }
  .brand { font-size: 16px; font-weight: bold; color: #0f5132; }
  table { width: 100%; border-collapse: collapse; }
  .head td { vertical-align: top; }
  .meta td { padding: 1px 0; }
  .meta td:first-child { color: #6b7280; padding-right: 12px; }
  .box { margin-top: 22px; }
  .label { font-size: 9px; text-transform: uppercase; letter-spacing: .8px; color: #6b7280; margin-bottom: 4px; }
  .lines { margin-top: 22px; }
  .lines th { text-align: left; font-size: 9px; text-transform: uppercase; letter-spacing: .8px; color: #6b7280; border-bottom: 1.5px solid #1f2a37; padding: 6px 0; }
  .lines th.num { text-align: right; }
  .lines td { border-bottom: 1px solid #e5e7eb; padding: 7px 0; }
  .num { text-align: right; white-space: nowrap; }
  .totals { width: 46%; margin-left: 54%; margin-top: 12px; }
  .totals td { padding: 4px 0; }
  .totals .grand td { border-top: 1.5px solid #1f2a37; font-size: 13px; font-weight: bold; padding-top: 7px; }
  .stamp { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 10px; font-weight: bold; }
  .paid { background: #d1fae5; color: #065f46; }
  .open { background: #fef3c7; color: #92400e; }
  .foot { margin-top: 36px; font-size: 9.5px; color: #6b7280; border-top: 1px solid #e5e7eb; padding-top: 10px; }
</style>
</head>
<body>
  <table class="head">
    <tr>
      <td>
        <div class="brand">{{ $site['site_name'] }}</div>
        @if ($site['office_address'])<div class="muted">{{ $site['office_address'] }}</div>@endif
        <div class="muted">{{ $site['support_email'] }}@if ($site['support_phone']) · {{ $site['support_phone'] }}@endif</div>
      </td>
      <td class="num">
        <h1>INVOICE</h1>
        <span class="stamp {{ $invoice->status->value }}">{{ strtoupper($invoice->status->label()) }}</span>
      </td>
    </tr>
  </table>

  <table class="box">
    <tr>
      <td style="width:55%; vertical-align: top;">
        <div class="label">Billed to</div>
        @if (! empty($invoice->billed_to['company']))<strong>{{ $invoice->billed_to['company'] }}</strong><br>@endif
        {{ $invoice->billed_to['name'] }}<br>
        <span class="muted">{{ $invoice->billed_to['email'] }}</span>
        @if (! empty($invoice->billed_to['address']))<br><span class="muted">{{ $invoice->billed_to['address'] }}</span>@endif
        @if (! empty($invoice->billed_to['tax_id']))<br><span class="muted">Tax ID: {{ $invoice->billed_to['tax_id'] }}</span>@endif
      </td>
      <td style="vertical-align: top;">
        <table class="meta">
          <tr><td>Invoice number</td><td><strong>{{ $invoice->number }}</strong></td></tr>
          <tr><td>Issued</td><td>{{ $invoice->issued_at->timezone($tz)->format('M j, Y') }}</td></tr>
          @if ($invoice->type === \App\Enums\InvoiceType::Monthly)
            <tr><td>Period</td><td>{{ $invoice->period_start->format('M j') }} – {{ $invoice->period_end->format('M j, Y') }}</td></tr>
          @else
            <tr><td>Order</td><td>{{ $invoice->order?->number }}</td></tr>
          @endif
          @if ($invoice->due_at)<tr><td>Due</td><td>{{ $invoice->due_at->timezone($tz)->format('M j, Y') }}</td></tr>@endif
          @if ($invoice->paid_at)<tr><td>Paid</td><td>{{ $invoice->paid_at->timezone($tz)->format('M j, Y') }}</td></tr>@endif
        </table>
      </td>
    </tr>
  </table>

  <table class="lines">
    <thead><tr><th>Description</th><th class="num">Amount</th></tr></thead>
    <tbody>
      @foreach ($invoice->lines as $line)
        <tr><td>{{ $line['description'] }}</td><td class="num">{{ $money((int) $line['amount_cents']) }}</td></tr>
      @endforeach
    </tbody>
  </table>

  <table class="totals">
    <tr><td>Subtotal</td><td class="num">{{ $money($invoice->subtotal_cents) }}</td></tr>
    @if ($invoice->discount_cents > 0)<tr><td>Discount</td><td class="num">−{{ $money($invoice->discount_cents) }}</td></tr>@endif
    <tr class="grand"><td>Total ({{ $invoice->currency }})</td><td class="num">{{ $money($invoice->total_cents) }}</td></tr>
  </table>

  <div class="foot">
    @if ($invoice->status === \App\Enums\InvoiceStatus::Open && $invoice->due_at)
      Please pay by {{ $invoice->due_at->timezone($tz)->format('M j, Y') }} and quote {{ $invoice->number }} as the reference.<br>
    @endif
    Thank you for choosing {{ $site['site_name'] }}. Questions about this invoice: {{ $site['support_email'] }}.
  </div>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Invoice') }} {{ $number }}</title>
    @include('pdf.partials.styles')
    <style>
        .parties {
            width: 100%;
            margin-top: 6mm;
        }

        .parties td {
            width: 50%;
            vertical-align: top;
            padding-right: 6mm;
        }

        .footer {
            font-size: 8pt;
            color: #666666;
            text-align: center;
        }
    </style>
</head>
<body>
    <htmlpagefooter name="invoice-footer">
        <div class="footer">
            @if ($footer)
                {!! nl2br(e($footer)) !!}<br>
            @endif
            {{ __('Page :current of :total', ['current' => '{PAGENO}', 'total' => '{nbpg}']) }}
        </div>
    </htmlpagefooter>
    <sethtmlpagefooter name="invoice-footer" value="on" />

    @include('pdf.partials.header')

    <h1>{{ __('Invoice') }} {{ $number }}</h1>

    <table class="details">
        <tr>
            <td class="label">{{ __('Date') }}</td>
            <td>{{ $date }}</td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            @foreach ([$seller, $buyer] as $party)
                <td>
                    <strong>{{ $party['name'] }}</strong>
                    @foreach ($party['details'] as $label => $value)
                        <br><span class="muted">{{ $label }}</span> {{ $value }}
                    @endforeach
                </td>
            @endforeach
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                <th class="number" style="width: 20mm;">{{ __('Quantity') }}</th>
                <th class="number" style="width: 30mm;">{{ $hasTaxes ? __('Price excl. tax') : __('Price') }}</th>
                @if ($hasTaxes)
                    <th class="number" style="width: 20mm;">{{ __('Tax') }}</th>
                @endif
                <th class="number" style="width: 30mm;">{{ $hasTaxes ? __('Total excl. tax') : __('Total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>
                        {{ $item['title'] }}
                        @foreach ($item['description'] as $line)
                            <br><span class="muted">{!! nl2br(e($line)) !!}</span>
                        @endforeach
                    </td>
                    <td class="number">{{ $item['quantity'] }}</td>
                    <td class="number">{{ $item['price'] }}</td>
                    @if ($hasTaxes)
                        <td class="number">{{ $item['tax'] }}</td>
                    @endif
                    <td class="number">{{ $item['total'] }}</td>
                </tr>
            @endforeach
            @if ($hasTaxes)
                <tr>
                    <td colspan="4">{{ __('Total excl. tax') }}</td>
                    <td class="number">{{ $subtotal }}</td>
                </tr>
                @foreach ($taxes as $tax)
                    <tr>
                        <td colspan="4">{{ $tax['label'] }}</td>
                        <td class="number">{{ $tax['amount'] }}</td>
                    </tr>
                @endforeach
            @endif
            <tr class="total">
                <td colspan="{{ $hasTaxes ? 4 : 3 }}">{{ $hasTaxes ? __('Total incl. tax') : __('Total') }}</td>
                <td class="number">{{ $total }}</td>
            </tr>
        </tbody>
    </table>

    @foreach ($notes as $note)
        <p>{!! nl2br(e($note)) !!}</p>
    @endforeach
</body>
</html>

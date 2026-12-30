@php
    $workspace = $proposal->workspace;
    $platform = platform_settings();
    $showBranding = $workspace->show_branding_on_pdf;
    $logo = $showBranding ? $workspace->logoDataUri() : null;
    $colors = $showBranding
        ? $workspace->brandColors()
        : ['primary' => \App\Models\Workspace::DEFAULT_PRIMARY_COLOR, 'accent' => \App\Models\Workspace::DEFAULT_ACCENT_COLOR];

    // Dompdf has no right-to-left layout, so columns are written in the order they are drawn.
    $rtl = app()->getLocale() === 'ar';
    $columns = fn (array $parts) => $rtl ? array_reverse($parts) : $parts;
    $label = fn (string $key, float $width, float $size, bool $bold = false, array $replace = []) => $pdfText->render(
        __("client.{$key}", $replace), $width, $size, $bold
    );
    $date = fn ($value) => $value->translatedFormat('j F Y');

    $summary = [
        [['subtotal'], $proposal->money($proposal->subtotal)],
        [['discount'], $proposal->money($proposal->discount)],
    ];
    if ((float) $proposal->tax_rate > 0) {
        $summary[] = [['tax', ['rate' => (float) $proposal->tax_rate]], $proposal->money($proposal->tax_total)];
    }

    $details = array_filter([
        [['status'], __('client.statuses.'.$proposal->status)],
        [['created'], $date($proposal->created_at)],
        $proposal->valid_until ? [['valid_until_label'], $date($proposal->valid_until)] : null,
        [['currency'], $proposal->currency],
        $proposal->sent_at ? [['sent'], $date($proposal->sent_at)] : null,
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <title>{{ $proposal->title }}</title>
    <style>
        @page {
            margin: 26px 26px 30px 26px;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.55;
            color: #0f172a;
            background: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        .page {
            width: 100%;
        }

        .hero {
            background: #0f172a;
            color: #ffffff;
            border-radius: 16px;
            padding: 24px 26px;
            margin-bottom: 18px;
        }

        .brand-stripe {
            height: 5px;
            border-radius: 3px;
            background: {{ $colors['primary'] }};
            margin-bottom: 8px;
        }

        .brand-name {
            font-size: 15px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 14px;
        }

        .hero-table {
            width: 100%;
            border-collapse: collapse;
        }

        .hero-table td {
            vertical-align: top;
        }

        .eyebrow {
            font-size: 9px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #a5b4fc;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .hero-title {
            font-size: 28px;
            line-height: 1.2;
            font-weight: 700;
            margin: 0 0 12px 0;
            color: #ffffff;
        }

        .hero-intro {
            margin: 0;
            color: #cbd5e1;
            font-size: 11px;
            line-height: 1.7;
            white-space: pre-line;
        }

        .hero-side {
            width: 230px;
            padding-left: 16px;
        }

        .hero-card {
            border: 1px solid rgba(255, 255, 255, 0.12);
            background: rgba(255, 255, 255, 0.05);
            border-radius: 14px;
            padding: 14px 16px;
        }

        .hero-card-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            color: #cbd5e1;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .hero-card-name {
            font-size: 18px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 4px;
        }

        .hero-card-text {
            font-size: 10px;
            color: #cbd5e1;
            line-height: 1.5;
        }

        .main-layout {
            width: 100%;
            border-collapse: collapse;
        }

        .main-layout td {
            vertical-align: top;
        }

        .content-col {
            width: 68%;
            padding-right: 18px;
        }

        .side-col {
            width: 32%;
        }

        .section {
            margin-bottom: 18px;
            page-break-inside: avoid;
        }

        .section-type {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1.7px;
            color: #94a3b8;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .section-title {
            margin: 0 0 8px 0;
            font-size: 20px;
            line-height: 1.25;
            font-weight: 700;
            color: #0f172a;
        }

        .section-content {
            color: #334155;
            white-space: pre-line;
            line-height: 1.75;
        }

        .side-block {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }

        .side-block-title {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.3px;
            color: #94a3b8;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .summary-table,
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }

        .summary-table td,
        .meta-table td {
            padding: 6px 0;
            vertical-align: top;
        }

        .summary-label,
        .meta-label {
            color: #64748b;
            font-size: 10px;
        }

        .summary-value,
        .meta-value {
            text-align: right;
            color: #0f172a;
            font-weight: 700;
            font-size: 10px;
        }

        .summary-total td {
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            font-size: 14px;
            font-weight: 700;
        }

        .page-break {
            page-break-before: always;
        }

        .pricing-header {
            margin-bottom: 12px;
        }

        .pricing-title {
            margin: 0;
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }

        .pricing-subtitle {
            margin: 6px 0 0 0;
            color: #64748b;
            font-size: 10px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        table.items th {
            background: #f8fafc;
            color: #475569;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: 1px solid #e2e8f0;
            padding: 9px 10px;
        }

        table.items td {
            border: 1px solid #e2e8f0;
            padding: 10px;
            vertical-align: top;
        }

        .item-name {
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }

        .item-description {
            color: #64748b;
            font-size: 10px;
            line-height: 1.55;
        }

        .totals-wrap {
            width: 100%;
            margin-top: 14px;
        }

        .totals-box {
            width: 260px;
            margin-left: auto;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 12px 14px;
        }

        .footer {
            margin-top: 18px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
        }

        .footer-text {
            margin-bottom: 8px;
            font-size: 10px;
            color: #475569;
            white-space: pre-line;
        }

        .empty-text {
            color: #64748b;
        }

        .logo {
            display: inline-block;
            background: #ffffff;
            border-radius: 8px;
            padding: 6px 8px;
            margin-bottom: 12px;
        }

        .logo img {
            height: 34px;
            max-width: 180px;
        }

        .decision {
            border: 1px solid #a7f3d0;
            background: #ecfdf5;
            color: #047857;
            border-radius: 12px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-weight: 700;
        }

        .decision.rejected {
            border-color: #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }

        .nowrap {
            white-space: nowrap;
        }

        @if ($rtl)
            /* Letter spacing would tear joined Arabic letters apart. */
            * {
                letter-spacing: 0 !important;
            }

            body,
            table.items th {
                text-align: right;
            }

            .hero-side {
                padding-left: 0;
                padding-right: 16px;
            }

            .content-col {
                padding-right: 0;
                padding-left: 18px;
            }

            .summary-value,
            .meta-value {
                text-align: left;
            }

            .totals-box {
                margin-left: 0;
                margin-right: auto;
            }
        @endif
    </style>
</head>

<body>
    <div class="page">
        <div class="brand-stripe"></div>

        <div class="hero">
            <table class="hero-table">
                <tr>
                    @foreach ($columns(['main', 'side']) as $column)
                        @if ($column === 'main')
                            <td>
                                @if ($logo)
                                    <div class="logo"><img src="{{ $logo }}" alt=""></div>
                                @endif

                                @if ($showBranding)
                                    <div class="brand-name">{{ $pdfText->render($workspace->displayName(), 425, 15, true) }}</div>
                                @endif

                                <div class="eyebrow">{{ $label('proposal', 425, 9, true) }}</div>
                                <h1 class="hero-title">{{ $pdfText->render($proposal->title, 425, 28, true) }}</h1>
                                <div class="hero-intro">{{ $pdfText->render($proposal->intro_message ?: __('client.default_intro'), 425, 11) }}</div>
                            </td>
                        @else
                            <td class="hero-side">
                                <div class="hero-card">
                                    <div class="hero-card-label">{{ $label('prepared_for', 170, 9, true) }}</div>
                                    <div class="hero-card-name">{{ $pdfText->render($proposal->client?->name ?? __('client.unknown_client'), 170, 18, true) }}</div>

                                    @if ($proposal->client?->company)
                                        <div class="hero-card-text">{{ $pdfText->render($proposal->client->company, 170, 10) }}</div>
                                    @endif

                                    @if ($proposal->client?->email)
                                        <div class="hero-card-text" style="margin-top: 8px;">{{ $proposal->client->email }}</div>
                                    @endif

                                    @if ($proposal->valid_until)
                                        <div class="hero-card-text" style="margin-top: 10px;">{{ $label('valid_until', 170, 10, false, ['date' => $date($proposal->valid_until)]) }}</div>
                                    @endif
                                </div>
                            </td>
                        @endif
                    @endforeach
                </tr>
            </table>
        </div>

        @if ($proposal->decisionSummary())
            <div class="decision {{ $proposal->status }}">{{ $pdfText->render($proposal->decisionSummary(), 700, 11, true) }}</div>
        @endif

        <table class="main-layout">
            <tr>
                @foreach ($columns(['content', 'side']) as $column)
                    @if ($column === 'content')
                        <td class="content-col">
                            @forelse ($proposal->sections->take(4) as $section)
                                @include('proposals._pdf-section', ['width' => 460])
                            @empty
                                <div class="empty-text">{{ $label('no_sections', 460, 11) }}</div>
                            @endforelse
                        </td>
                    @else
                        <td class="side-col">
                            <div class="side-block">
                                <div class="side-block-title">{{ $label('summary', 190, 10, true) }}</div>
                                @include('proposals._pdf-totals', ['labelWidth' => 95])
                            </div>

                            <div class="side-block">
                                <div class="side-block-title">{{ $label('details', 190, 10, true) }}</div>

                                <table class="meta-table">
                                    @foreach ($details as [$name, $value])
                                        <tr>
                                            @foreach ($columns(['label', 'value']) as $cell)
                                                @if ($cell === 'label')
                                                    <td class="meta-label">{{ $label($name[0], 85, 10) }}</td>
                                                @else
                                                    <td class="meta-value">{{ $pdfText->render($value, 120, 10, true, $rtl ? 'left' : 'right') }}</td>
                                                @endif
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </table>
                            </div>
                        </td>
                    @endif
                @endforeach
            </tr>
        </table>
    </div>

    <div class="page-break"></div>

    <div class="page">
        @foreach ($proposal->sections->skip(4) as $section)
            @include('proposals._pdf-section', ['width' => 715])
        @endforeach

        <div class="pricing-header">
            <h2 class="pricing-title">{{ $label('pricing', 715, 20, true) }}</h2>
        </div>

        @if ($proposal->items->count())
            <table class="items">
                <thead>
                    <tr>
                        @foreach ($columns([['item', 42], ['quantity', 14], ['unit_price', 20], ['total', 24]]) as [$name, $width])
                            <th style="width: {{ $width }}%;">{{ $label($name, $width * 6, 9, true) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($proposal->items as $item)
                        <tr>
                            @foreach ($columns(['item', 'quantity', 'unit_price', 'total']) as $cell)
                                @if ($cell === 'item')
                                    <td>
                                        <div class="item-name">{{ $pdfText->render($item->name, 270, 11, true) }}</div>
                                        @if ($item->description)
                                            <div class="item-description">{{ $pdfText->render($item->description, 270, 10) }}</div>
                                        @endif
                                    </td>
                                @elseif ($cell === 'quantity')
                                    <td>{{ $item->displayQuantity() }}</td>
                                @else
                                    <td class="nowrap">{{ $proposal->money($item->$cell) }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty-text">{{ $label('no_items', 715, 11) }}</div>
        @endif

        <div class="totals-wrap">
            <div class="totals-box">
                @include('proposals._pdf-totals', ['labelWidth' => 110])
            </div>
        </div>

        <div class="footer">
            @if ($workspace->proposal_footer)
                <div class="footer-text">{{ $pdfText->render($workspace->proposal_footer, 715, 10, align: 'center') }}</div>
            @endif

            @if ($showBranding)
                @foreach ($workspace->contactLines() as $line)
                    <div>{{ $pdfText->render($line, 715, 9, align: 'center') }}</div>
                @endforeach
            @endif

            <div style="margin-top: 6px;">{{ $pdfText->render(__($platform->show_platform_branding ? 'client.generated_with' : 'client.generated', ['app' => $platform->app_name, 'date' => $date(now())]), 715, 9, align: 'center') }}</div>
        </div>
    </div>
</body>

</html>

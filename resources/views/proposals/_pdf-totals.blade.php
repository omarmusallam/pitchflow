<table class="summary-table">
    @foreach ($summary as [$name, $value])
        <tr>
            @foreach ($columns(['label', 'value']) as $cell)
                @if ($cell === 'label')
                    <td class="summary-label">{{ $label($name[0], $labelWidth, 10, false, $name[1] ?? []) }}</td>
                @else
                    <td class="summary-value nowrap">{{ $value }}</td>
                @endif
            @endforeach
        </tr>
    @endforeach

    <tr class="summary-total">
        @foreach ($columns(['label', 'value']) as $cell)
            @if ($cell === 'label')
                <td>{{ $label('total', $labelWidth, 14, true) }}</td>
            @else
                <td class="nowrap" style="text-align: {{ $rtl ? 'left' : 'right' }};">{{ $proposal->money($proposal->total) }}</td>
            @endif
        @endforeach
    </tr>
</table>

@php($workspace = $proposal->workspace)
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
</head>

<body style="margin: 0; padding: 24px 12px; background: #f1f5f9; font-family: Arial, Helvetica, sans-serif; color: #0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                    style="max-width: 600px; background: #ffffff; border: 1px solid #e2e8f0; border-top: 5px solid {{ $workspace->brandColors()['primary'] }}; border-radius: 12px;">
                    <tr>
                        <td style="padding: 32px;">
                            <p dir="auto" style="margin: 0 0 24px; font-size: 18px; font-weight: bold;">{{ $workspace->displayName() }}</p>
                            @foreach (preg_split('/\R/u', $body) as $line)
                                <p dir="auto" style="margin: 0; min-height: 24px; font-size: 15px; line-height: 24px; color: #334155;">{{ $line }}</p>
                            @endforeach
                            <p style="margin: 28px 0 0;">
                                <a href="{{ $url }}"
                                    style="display: inline-block; padding: 13px 24px; background: #0f172a; border-radius: 10px; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none;">{{ __('client.view_proposal') }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>

</html>

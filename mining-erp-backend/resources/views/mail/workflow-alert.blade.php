<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin:0; padding:24px; background:#f3f7fb; font-family:Arial, Helvetica, sans-serif; color:#172033;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:680px; margin:0 auto;">
        <tr>
            <td style="padding:0;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-radius:24px; overflow:hidden; background:#ffffff; box-shadow:0 18px 48px rgba(15, 23, 42, 0.12);">
                    <tr>
                        <td style="padding:28px 32px; background:linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color:#ffffff;">
                            <div style="font-size:12px; font-weight:700; letter-spacing:0.18em; text-transform:uppercase; opacity:0.9;">MineOS Control</div>
                            <h1 style="margin:12px 0 0; font-size:30px; line-height:1.05;">{{ $title }}</h1>
                            <p style="margin:14px 0 0; font-size:14px; line-height:1.6; opacity:0.92;">{{ $meta }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 16px; font-size:16px; line-height:1.7;">{{ $greeting }}</p>
                            <p style="margin:0; font-size:15px; line-height:1.8; color:#52627c;">{{ $body }}</p>

                            @if (filled($actionUrl))
                                <div style="margin-top:28px;">
                                    <a
                                        href="{{ $actionUrl }}"
                                        style="display:inline-block; padding:14px 22px; border-radius:14px; background:#172033; color:#ffffff; text-decoration:none; font-size:14px; font-weight:700;"
                                    >
                                        {{ $actionLabel }}
                                    </a>
                                </div>
                            @endif

                            <div style="margin-top:28px; padding-top:18px; border-top:1px solid #e2e8f0; font-size:13px; line-height:1.7; color:#7b8ca4;">
                                {{ $footer }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

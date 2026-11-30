<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0f172a;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:18px;font-weight:700;letter-spacing:-0.01em;">Andixi Laptop</div>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px;font-size:20px;font-weight:700;color:#0f172a;">{{ $headline }}</h1>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#334155;">{{ $intro }}</p>

                            @if ($details !== [])
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #e2e8f0;border-radius:8px;">
                                    @foreach ($details as $label => $value)
                                        <tr>
                                            <td style="padding:10px 12px;font-size:13px;font-weight:600;color:#475569;background-color:#f8fafc;border-bottom:1px solid #e2e8f0;width:36%;">{{ $label }}</td>
                                            <td style="padding:10px 12px;font-size:13px;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if ($actionLabel && $actionUrl)
                                <div style="margin-top:24px;">
                                    <a href="{{ $actionUrl }}" style="display:inline-block;background-color:#2563eb;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 20px;border-radius:8px;">
                                        {{ $actionLabel }}
                                    </a>
                                </div>
                            @endif
                        </td>
                    </tr>

                    <tr>
                        <td style="background-color:#f8fafc;padding:16px 28px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
                            Email ini dikirim otomatis oleh sistem Andixi Laptop.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

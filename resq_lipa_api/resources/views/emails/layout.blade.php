{{-- Shared frame for ResQ-Lipa emails. Tables and inline styles only, so it
     renders the same in Gmail, Outlook and phone mail apps. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>{{ $title ?? 'ResQ-Lipa' }}</title>
</head>
<body style="margin:0;padding:0;background:#f4efee;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1a2b4a;">
    {{-- Preview line shown next to the subject in the inbox. --}}
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader ?? '' }}</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4efee;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 6px 24px rgba(107,0,19,0.08);">
                    <tr>
                        <td style="background:#7F1024;background-image:linear-gradient(135deg,#7F1024,#B42336);padding:26px 28px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding-right:12px;vertical-align:middle;">
                                        <img src="{{ asset('images/resq-lipa-logo.png') }}" width="44" height="44" alt="" style="display:block;border-radius:10px;background:#ffffff;">
                                    </td>
                                    <td style="vertical-align:middle;">
                                        <div style="font-size:20px;font-weight:800;color:#ffffff;letter-spacing:-0.3px;">ResQ-Lipa</div>
                                        <div style="font-size:12px;color:#f8d7dc;">Lipa City Incident Reporting</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 28px 8px 28px;">
                            @yield('body')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px 26px 28px;">
                            <div style="border-top:1px solid #f1e6e6;padding-top:16px;font-size:12px;line-height:18px;color:#8a94a6;">
                                In an emergency, call <strong style="color:#B42336;">911</strong> first.<br>
                                This email was sent by ResQ-Lipa, the incident reporting system of Lipa City, Batangas.
                                Please don't reply; this inbox isn't monitored.
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

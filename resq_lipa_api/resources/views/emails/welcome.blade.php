@extends('emails.layout', ['title' => 'Your ResQ-Lipa account is ready', 'preheader' => 'You can now report incidents in Lipa City from your phone.'])

@section('body')
    <h1 style="margin:0 0 14px 0;font-size:22px;font-weight:800;color:#1a2b4a;">Your account is ready</h1>
    <p style="margin:0 0 6px 0;font-size:15px;line-height:22px;">Hi {{ $fullName }},</p>
    <p style="margin:0 0 18px 0;font-size:15px;line-height:22px;color:#3b4a63;">
        @if($approved)
            Barangay {{ $barangay }} has verified your registration, and your ResQ-Lipa account is now active.
        @else
            Your email is verified and your ResQ-Lipa account is active.
        @endif
        You can now sign in to the app with your username <strong>{{ $username }}</strong>.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;">
        <tr><td style="padding:16px 18px;font-size:14px;line-height:22px;color:#3b4a63;">
            <strong style="color:#1a2b4a;">What you can do</strong><br>
            &bull; Report fires, accidents, medical emergencies and other incidents, pinned to the exact spot<br>
            &bull; Follow your report as barangay officials review and resolve it<br>
            &bull; Call Lipa City emergency hotlines straight from the app
        </td></tr>
    </table>

    <p style="margin:18px 0 0 0;font-size:13px;line-height:20px;color:#8a94a6;">
        Registered barangay: {{ $barangay }}. If you didn't create this account, contact your barangay hall.
    </p>
@endsection

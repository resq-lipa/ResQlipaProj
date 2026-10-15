@php
    $rejected = $kind === 'rejected';
    $title = $rejected ? 'Your registration was not approved' : 'Your registration is waiting for verification';
@endphp
@extends('emails.layout', ['title' => $title, 'preheader' => $rejected ? 'See the reason and how to register again.' : "Barangay {$barangay} will review your account."])

@section('body')
    <h1 style="margin:0 0 14px 0;font-size:22px;font-weight:800;color:#1a2b4a;">{{ $title }}</h1>
    <p style="margin:0 0 6px 0;font-size:15px;line-height:22px;">Hi {{ $fullName }},</p>

    @if($rejected)
        <p style="margin:0 0 18px 0;font-size:15px;line-height:22px;color:#3b4a63;">
            Your ResQ-Lipa registration under <strong>Barangay {{ $barangay }}</strong> was reviewed and not approved, so the account was removed.
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fef2f2;border-radius:12px;">
            <tr><td style="padding:16px 18px;font-size:14px;line-height:22px;color:#7f1d1d;">
                <strong>Reason</strong><br>{{ $reason }}
            </td></tr>
        </table>
        <p style="margin:18px 0 0 0;font-size:14px;line-height:22px;color:#3b4a63;">
            You can register again in the app with the correct details, or choose a barangay you can easily visit or contact for verification.
        </p>
    @else
        <p style="margin:0 0 18px 0;font-size:15px;line-height:22px;color:#3b4a63;">
            Your email is verified. Before you can sign in, the officials of <strong>Barangay {{ $barangay }}</strong> will verify your registration.
            We will email you as soon as it is approved.
        </p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;">
            <tr><td style="padding:16px 18px;font-size:14px;line-height:22px;color:#3b4a63;">
                <strong style="color:#1a2b4a;">Why this step?</strong><br>
                Barangay officials know their residents, so they confirm that each account belongs to a real person who can be reached.
                You may visit or contact your barangay hall to speed it up.
            </td></tr>
        </table>
    @endif

    <p style="margin:18px 0 0 0;font-size:13px;line-height:20px;color:#8a94a6;">
        In an emergency, call 911 or the hotlines in the app's sign-in screen. If you didn't register, you can ignore this email.
    </p>
@endsection

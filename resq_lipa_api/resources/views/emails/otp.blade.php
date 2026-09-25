@extends('emails.layout', ['title' => $heading, 'preheader' => "Your code is {$otp}. It expires in {$minutes} minutes."])

@section('body')
    <h1 style="margin:0 0 14px 0;font-size:22px;font-weight:800;color:#1a2b4a;">{{ $heading }}</h1>
    <p style="margin:0 0 6px 0;font-size:15px;line-height:22px;">Hi {{ $fullName }},</p>
    <p style="margin:0 0 22px 0;font-size:15px;line-height:22px;color:#3b4a63;">{{ $intro }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td align="center" style="background:#fff5f6;border:1px dashed #e8a3ad;border-radius:12px;padding:18px;">
                <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:#8a94a6;margin-bottom:6px;">Your code</div>
                <div style="font-family:'Courier New',monospace;font-size:36px;font-weight:800;letter-spacing:10px;color:#B42336;">{{ $otp }}</div>
                <div style="font-size:12px;color:#8a94a6;margin-top:6px;">Expires in {{ $minutes }} minutes</div>
            </td>
        </tr>
    </table>

    <p style="margin:22px 0 6px 0;font-size:13px;line-height:20px;color:#3b4a63;">
        <strong>Never share this code.</strong> ResQ-Lipa staff will never ask you for it.
    </p>
    <p style="margin:0;font-size:13px;line-height:20px;color:#8a94a6;">{{ $note }}</p>
@endsection

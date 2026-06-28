<!DOCTYPE html>
<html>
<body style="font-family:Arial,sans-serif;background:#f2f2f2;padding:30px;">
  <div style="max-width:480px;margin:auto;background:#fff;border-radius:12px;padding:32px;">
    <div style="text-align:center;margin-bottom:24px;">
      <h2 style="color:#B71C1C;margin:0;">ResQ-Lipa</h2>
      <p style="color:#666;font-size:13px;">Emergency Response System</p>
    </div>
    <p>Hi <strong>{{ $fullName }}</strong>,</p>
    <p>Your verification code is:</p>
    <div style="text-align:center;margin:24px 0;">
      <span style="font-size:36px;font-weight:bold;letter-spacing:10px;color:#B71C1C;">
        {{ $otp }}
      </span>
    </div>
    <p style="color:#666;font-size:13px;">This code expires in <strong>10 minutes</strong>.</p>
    <p style="color:#666;font-size:13px;">If you did not request this, ignore this email.</p>
    <hr style="border:none;border-top:1px solid #eee;margin:24px 0;">
    <p style="color:#aaa;font-size:11px;text-align:center;">
      Lipa City Emergency Response System
    </p>
  </div>
</body>
</html>
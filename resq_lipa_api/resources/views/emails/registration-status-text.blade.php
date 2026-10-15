@if($kind === 'rejected')
ResQ-Lipa: Your registration was not approved

Hi {{ $fullName }},

Your ResQ-Lipa registration under Barangay {{ $barangay }} was reviewed and not approved, so the account was removed.

Reason: {{ $reason }}

You can register again in the app with the correct details, or choose a barangay you can easily visit or contact for verification.
@else
ResQ-Lipa: Your registration is waiting for verification

Hi {{ $fullName }},

Your email is verified. Before you can sign in, the officials of Barangay {{ $barangay }} will verify your registration. We will email you as soon as it is approved.

Barangay officials know their residents, so they confirm that each account belongs to a real person who can be reached. You may visit or contact your barangay hall to speed it up.
@endif

In an emergency, call 911 first.

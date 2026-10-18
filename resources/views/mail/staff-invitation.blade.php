<x-mail::message>
# You have been invited to join {{ $schoolName }}

{{ $invitedBy }} has added you to the staff of **{{ $schoolName }}** on Academe Portal.

Use the button below to choose your password. Nobody else will ever know it — not even the person who invited you.

<x-mail::button :url="$acceptUrl">
Set up my account
</x-mail::button>

This link works for the next {{ $expiresAfterDays }} days. If it has expired by the time you get to it, ask {{ $invitedBy }} to send a new one.

If you were not expecting this, you can ignore this email and nothing will happen.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

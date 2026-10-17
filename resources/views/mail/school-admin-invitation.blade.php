<x-mail::message>
# You have been invited to set up {{ $schoolName }}

You have been named as the school admin for **{{ $schoolName }}** on Academe Portal.

Use the button below to choose your name and password. Nobody else will ever know your password — not even the person who invited you.

<x-mail::button :url="$acceptUrl">
Set up my account
</x-mail::button>

This link works for the next {{ $expiresAfterDays }} days. If it has expired by the time you get to it, ask whoever invited you to send a new one.

If you were not expecting this, you can ignore this email and nothing will happen.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>

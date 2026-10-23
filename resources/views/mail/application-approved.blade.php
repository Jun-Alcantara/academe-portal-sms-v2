<x-mail::message>
# {{ $studentName }} has been accepted

**{{ $schoolName }}** has approved the application for **{{ $studentName }}** for school year {{ $schoolYearName }} (reference {{ $reference }}).

{{ $studentName }}'s student number is:

<x-mail::panel>
**{{ $studentNumber }}**
</x-mail::panel>

@if ($setupUrl)
We have made you a parent account on Academe Portal, where you will follow {{ $studentName }}'s school life. Use the button below to choose your password. Nobody else will ever know it, not even the school.

<x-mail::button :url="$setupUrl">
Set up my account
</x-mail::button>

This link works for the next {{ $expiresAfterDays }} days.
@else
{{ $studentName }} has been added to your Academe Portal account. Sign in with the email and password you already use.
@endif

The school will contact you about enrollment.

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

<x-mail::message>
# Your application is on the waiting list

**{{ $schoolName }}** has put the application for **{{ $studentName }}** ({{ $gradeLevelName }}, school year {{ $schoolYearName }}, reference {{ $reference }}) on its waiting list. The school will let you know if a place opens.

@if ($note)
The school wrote:

<x-mail::panel>
{{ $note }}
</x-mail::panel>
@endif

You can check where the application stands at any time on the status page, with your reference number and this email address.

<x-mail::button :url="$statusUrl">
Check your application
</x-mail::button>

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

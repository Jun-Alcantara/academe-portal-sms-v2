<x-mail::message>
# We received your application

**{{ $schoolName }}** has received the application for **{{ $studentName }}** for school year {{ $schoolYearName }}.

Your reference number is:

<x-mail::panel>
**{{ $reference }}**
</x-mail::panel>

Keep this number. Quote it whenever you contact the school about this application.

The school will review the application. To see where it stands, open the status page and type your reference number and this email address.

<x-mail::button :url="$statusUrl">
Check your application
</x-mail::button>

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

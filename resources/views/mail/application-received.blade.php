<x-mail::message>
# We received your application

**{{ $schoolName }}** has received the application for **{{ $studentName }}** for school year {{ $schoolYearName }}.

Your reference number is:

<x-mail::panel>
**{{ $reference }}**
</x-mail::panel>

Keep this number. Quote it whenever you contact the school about this application.

The school will review the application and let you know what happens next.

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

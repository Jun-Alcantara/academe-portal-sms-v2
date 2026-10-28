<x-mail::message>
# Your application needs a few changes

**{{ $schoolName }}** has reviewed the application for **{{ $studentName }}** for school year {{ $schoolYearName }} (reference {{ $reference }}) and needs some changes before it can decide.

The school wrote:

<x-mail::panel>
{{ $note }}
</x-mail::panel>

To make the changes, open the status page, type your reference number and this email address, then choose **Update application**. You do not need to fill in a new form.

<x-mail::button :url="$statusUrl">
Update your application
</x-mail::button>

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

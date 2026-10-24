<x-mail::message>
# Your application was not accepted

**{{ $schoolName }}** has reviewed the application for **{{ $studentName }}** for school year {{ $schoolYearName }} (reference {{ $reference }}) and is not able to accept it.

The school gave this reason:

<x-mail::panel>
{{ $reason }}
</x-mail::panel>

If you have questions, or would like to apply again, contact the school and quote the reference number above.

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

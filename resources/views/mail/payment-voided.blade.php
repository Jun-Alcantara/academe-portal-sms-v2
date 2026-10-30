<x-mail::message>
# A payment was voided

**{{ $schoolName }}** voided the payment of **{{ $amount }}** for **{{ $studentName }}** (invoice no. {{ $orNumber }}, paid {{ $paidOn }}). What it paid for is owed again.

The school wrote:

<x-mail::panel>
{{ $reason }}
</x-mail::panel>

If you did not expect this, please contact the school and bring your invoice.

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

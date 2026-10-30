<x-mail::message>
# Payment received

**{{ $schoolName }}** recorded a payment of **{{ $amount }}** for **{{ $studentName }}**.

<x-mail::table>
| | |
| :-- | --: |
| Invoice no. | {{ $orNumber }} |
| Date paid | {{ $paidOn }} |
| Paid by | {{ $category }}@if ($reference) ({{ $reference }})@endif |
</x-mail::table>

It paid for:

<x-mail::table>
| Item | Amount |
| :-- | --: |
@foreach ($lines as $line)
| {{ $line['label'] }} | {{ $line['amount'] }} |
@endforeach
</x-mail::table>

If anything here does not match your invoice, please contact the school.

Thanks,<br>
{{ $schoolName }}
</x-mail::message>

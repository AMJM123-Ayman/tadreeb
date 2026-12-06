@extends('pdf.layout')

@section('content')
    <div class="doc-title">{{ __('Receipt voucher') }}</div>

    @if ($receipt->isCancelled())
        <div class="stamp">
            {{ __('Cancelled') }} &middot; {{ $receipt->cancelled_at->toDateString() }}<br>
            {{ __('Reason') }}: {{ $receipt->cancel_reason }}
        </div>
    @endif

    <table class="fields">
        <tr>
            <td class="label">{{ __('Number') }}</td>
            <td class="ltr">{{ $receipt->number }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Paid on') }}</td>
            <td>{{ $receipt->paid_on->toDateString() }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Received from') }}</td>
            <td>{{ $receipt->student->localName() }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Course') }}</td>
            <td>{{ $receipt->due->enrollment->course->localName('title') }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Amount') }}</td>
            <td class="amount"><span dir="ltr">{{ App\Support\Money::format($receipt->amount) }}</span></td>
        </tr>
        <tr>
            <td class="label">{{ __('Method') }}</td>
            <td>{{ $receipt->method->label() }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Received by') }}</td>
            <td>{{ $receipt->receiver?->name }}</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td><div class="line">{{ __('Accountant signature') }}</div></td>
            <td><div class="line">{{ __('Student signature') }}</div></td>
        </tr>
    </table>
@endsection

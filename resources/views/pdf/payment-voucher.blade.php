@extends('pdf.layout')

@section('content')
    <div class="doc-title">{{ __('Payment voucher') }}</div>

    @if ($voucher->isCancelled())
        <div class="stamp">
            {{ __('Cancelled') }} &middot; {{ $voucher->cancelled_at->toDateString() }}<br>
            {{ __('Reason') }}: {{ $voucher->cancel_reason }}
        </div>
    @endif

    <table class="fields">
        <tr>
            <td class="label">{{ __('Number') }}</td>
            <td class="ltr">{{ $voucher->number }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Paid on') }}</td>
            <td>{{ $voucher->paid_on->toDateString() }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Payee') }}</td>
            <td>{{ $voucher->payee }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Category') }}</td>
            <td>{{ $voucher->category->localName() }}</td>
        </tr>
        <tr>
            <td class="label">{{ __('Amount') }}</td>
            <td class="amount"><span dir="ltr">{{ App\Support\Money::format($voucher->amount) }}</span></td>
        </tr>
        @if ($voucher->note)
            <tr>
                <td class="label">{{ __('Note') }}</td>
                <td>{{ $voucher->note }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">{{ __('Recorded by') }}</td>
            <td>{{ $voucher->creator?->name }}</td>
        </tr>
    </table>

    <table class="signatures">
        <tr>
            <td><div class="line">{{ __('Accountant signature') }}</div></td>
            <td><div class="line">{{ __('Received by') }}</div></td>
        </tr>
    </table>
@endsection

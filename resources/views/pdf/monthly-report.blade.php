@extends('pdf.layout')

@section('content')
    <div class="doc-title">{{ __('Finance report for :month', ['month' => $month->format('Y-m')]) }}</div>

    <table class="fields">
        <tr>
            <td class="label">{{ __('Income') }}</td>
            <td class="amount"><span dir="ltr">{{ App\Support\Money::format($summary['income']) }}</span></td>
        </tr>
        <tr>
            <td class="label">{{ __('Expenses') }}</td>
            <td class="amount"><span dir="ltr">{{ App\Support\Money::format($summary['expenses']) }}</span></td>
        </tr>
        <tr>
            <td class="label">{{ __('Net') }}</td>
            <td class="amount"><span dir="ltr">{{ App\Support\Money::format($summary['net']) }}</span></td>
        </tr>
    </table>

    <h3>{{ __('Expenses by category') }}</h3>
    <table class="fields">
        @forelse ($summary['expensesByCategory'] as $name => $total)
            <tr>
                <td class="label">{{ $name }}</td>
                <td><span dir="ltr">{{ App\Support\Money::format($total) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="2">{{ __('No expenses in this month.') }}</td></tr>
        @endforelse
    </table>

    <h3>{{ __('Collected per course') }}</h3>
    <table class="fields">
        @forelse ($perCourse as $row)
            <tr>
                <td class="label">{{ $row['course']->localName('title') }}</td>
                <td><span dir="ltr">{{ App\Support\Money::format($row['collected']) }}</span></td>
            </tr>
        @empty
            <tr><td colspan="2">{{ __('Nothing collected in this month.') }}</td></tr>
        @endforelse
    </table>

    <p class="muted">{{ __('Cancelled vouchers are not counted.') }} {{ __('Printed on :date', ['date' => now()->format('Y-m-d H:i')]) }}</p>
@endsection

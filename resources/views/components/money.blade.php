@props(['value', 'currency' => null])
<span dir="ltr">{{ App\Support\Money::format($value, $currency) }}</span>

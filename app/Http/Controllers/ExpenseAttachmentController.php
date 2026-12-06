<?php

namespace App\Http\Controllers;

use App\Models\PaymentVoucher;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseAttachmentController extends Controller
{
    public function show(PaymentVoucher $voucher): StreamedResponse
    {
        Gate::authorize('view', $voucher);

        abort_unless($voucher->attachment_path && Storage::disk('local')->exists($voucher->attachment_path), 404);

        return Storage::disk('local')->response(
            $voucher->attachment_path,
            $voucher->number.'.'.pathinfo($voucher->attachment_path, PATHINFO_EXTENSION),
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}

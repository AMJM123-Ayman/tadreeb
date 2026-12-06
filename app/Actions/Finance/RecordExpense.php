<?php

namespace App\Actions\Finance;

use App\Models\PaymentVoucher;
use App\Models\User;
use App\Support\Money;
use App\Support\VoucherNumber;
use Closure;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecordExpense
{
    private const ALLOWED_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

    private static function sniff(UploadedFile $file): ?string
    {
        $path = $file->getRealPath();

        return $path ? ((new finfo(FILEINFO_MIME_TYPE))->file($path) ?: null) : null;
    }

    /**
     * @param  array{expense_category_id: int, amount: string, payee: string, paid_on: string, note: ?string}  $data
     *
     * @throws ValidationException
     */
    public function handle(array $data, ?UploadedFile $file, User $by): PaymentVoucher
    {
        // Checked here and not only in the form. The extension and the size
        // come from the upload; the type is read from the bytes themselves,
        // so a script renamed to .pdf is still refused.
        Validator::make(['attachment' => $file], [
            'attachment' => ['nullable', File::default()->max(5 * 1024), 'extensions:pdf,jpg,jpeg,png', function (string $attribute, mixed $value, Closure $fail) {
                if (! in_array(self::sniff($value), self::ALLOWED_TYPES, true)) {
                    $fail(__('The invoice must be a PDF, JPG or PNG file.'));
                }
            }],
        ])->validate();

        $path = $file?->store('expenses', 'local');

        try {
            return DB::transaction(fn () => PaymentVoucher::create([
                'number' => VoucherNumber::next(VoucherNumber::PAYMENT),
                'expense_category_id' => $data['expense_category_id'],
                'amount' => Money::fromMinor(Money::toMinor($data['amount'])),
                'payee' => $data['payee'],
                'paid_on' => $data['paid_on'],
                'note' => $data['note'] ?? null,
                'attachment_path' => $path ?: null,
                'created_by' => $by->id,
            ]));
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }
    }
}

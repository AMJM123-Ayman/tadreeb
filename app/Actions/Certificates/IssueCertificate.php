<?php

namespace App\Actions\Certificates;

use App\Enums\EnrollmentStatus;
use App\Exceptions\BelowAttendanceThreshold;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\AttendanceRate;
use App\Support\Audit;
use App\Support\Settings;
use App\Support\VoucherNumber;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class IssueCertificate
{
    /**
     * Issues the certificate once per enrollment; asking again returns the
     * one already issued. Below the attendance threshold it needs a reason,
     * which goes to the audit log.
     *
     * @throws BelowAttendanceThreshold
     */
    public function handle(Enrollment $enrollment, User $by, ?string $overrideReason = null): Certificate
    {
        $overrideReason = trim((string) $overrideReason) ?: null;

        return DB::transaction(function () use ($enrollment, $by, $overrideReason) {
            $enrollment = Enrollment::whereKey($enrollment->id)->lockForUpdate()->firstOrFail();

            if ($existing = Certificate::where('enrollment_id', $enrollment->id)->first()) {
                return $existing;
            }

            if ($enrollment->status === EnrollmentStatus::Withdrawn) {
                throw new DomainException('A withdrawn student gets no certificate.');
            }

            $rate = AttendanceRate::forEnrollment($enrollment);
            $threshold = (int) Settings::get('attendance.certificate_threshold');
            $below = $rate === null || $rate < $threshold;

            if ($below && $overrideReason === null) {
                throw new BelowAttendanceThreshold($rate, $threshold);
            }

            $certificate = Certificate::create([
                'enrollment_id' => $enrollment->id,
                'serial' => VoucherNumber::nextCertificate(),
                'issued_on' => CarbonImmutable::today()->toDateString(),
                'issued_by' => $by->id,
                'attendance_rate' => $rate,
                'override_reason' => $below ? $overrideReason : null,
            ]);

            if ($below) {
                Audit::record('certificate_override', $certificate, [], [
                    'serial' => $certificate->serial,
                    'attendance_rate' => $rate,
                    'threshold' => $threshold,
                    'reason' => $overrideReason,
                ], $by->id);
            }

            return $certificate;
        });
    }
}

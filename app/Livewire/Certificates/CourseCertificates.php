<?php

namespace App\Livewire\Certificates;

use App\Actions\Certificates\IssueCertificate;
use App\Enums\EnrollmentStatus;
use App\Exceptions\BelowAttendanceThreshold;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Support\AttendanceRate;
use App\Support\Settings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CourseCertificates extends Component
{
    public Course $course;

    public ?int $overrideId = null;

    public string $overrideReason = '';

    public function mount(Course $course): void
    {
        $this->authorize('viewAny', Certificate::class);
        $this->course = $course;
    }

    public function issue(int $enrollmentId, IssueCertificate $issue): void
    {
        $this->authorize('issue', Certificate::class);

        try {
            $certificate = $issue->handle($this->enrollment($enrollmentId), auth()->user());
        } catch (BelowAttendanceThreshold $below) {
            Flux::toast(variant: 'danger', text: $below->messageForPeople());

            return;
        }

        Flux::toast(variant: 'success', text: __('Certificate :serial issued.', ['serial' => $certificate->serial]));
    }

    public function issueAllEligible(IssueCertificate $issue): void
    {
        $this->authorize('issue', Certificate::class);

        $count = 0;

        foreach ($this->rows() as $row) {
            if ($row['eligible'] && ! $row['enrollment']->certificate) {
                $issue->handle($row['enrollment'], auth()->user());
                $count++;
            }
        }

        Flux::toast(variant: 'success', text: trans_choice('{0} No new certificates.|{1} One certificate issued.|[2,*] :count certificates issued.', $count));
    }

    public function startOverride(int $enrollmentId): void
    {
        $this->authorize('override', Certificate::class);

        $this->overrideId = $this->enrollment($enrollmentId)->id;
        $this->reset('overrideReason');
        $this->resetErrorBag();
        Flux::modal('certificate-override')->show();
    }

    public function issueWithOverride(IssueCertificate $issue): void
    {
        $this->authorize('override', Certificate::class);
        $this->validate(['overrideReason' => ['required', 'string', 'min:5', 'max:255']]);

        $certificate = $issue->handle($this->enrollment((int) $this->overrideId), auth()->user(), $this->overrideReason);

        $this->reset('overrideId', 'overrideReason');
        Flux::modal('certificate-override')->close();
        Flux::toast(variant: 'success', text: __('Certificate :serial issued.', ['serial' => $certificate->serial]));
    }

    private function enrollment(int $id): Enrollment
    {
        return Enrollment::where('course_id', $this->course->id)
            ->where('status', '!=', EnrollmentStatus::Withdrawn)
            ->findOrFail($id);
    }

    /**
     * @return array<int, array{enrollment: Enrollment, rate: ?float, eligible: bool}>
     */
    private function rows(): array
    {
        $threshold = (int) Settings::get('attendance.certificate_threshold');

        return Enrollment::query()
            ->with(['student:id,name,name_en', 'certificate'])
            ->where('course_id', $this->course->id)
            ->where('status', '!=', EnrollmentStatus::Withdrawn)
            ->get()
            ->map(function (Enrollment $enrollment) use ($threshold) {
                $rate = AttendanceRate::forEnrollment($enrollment);

                return ['enrollment' => $enrollment, 'rate' => $rate, 'eligible' => $rate !== null && $rate >= $threshold];
            })
            ->sortBy(fn (array $row) => $row['enrollment']->student->localName())
            ->values()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.certificates.course-certificates', [
            'rows' => $this->rows(),
            'threshold' => (int) Settings::get('attendance.certificate_threshold'),
        ])->title(__('Certificates for :course', ['course' => $this->course->localName('title')]));
    }
}

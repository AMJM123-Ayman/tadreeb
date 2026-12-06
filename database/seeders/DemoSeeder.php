<?php

namespace Database\Seeders;

use App\Actions\Admissions\AcceptApplication;
use App\Actions\Attendance\SaveAttendance;
use App\Actions\Certificates\IssueCertificate;
use App\Actions\Courses\CancelSession;
use App\Actions\Courses\ScheduleCourse;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Enrollments\WithdrawEnrollment;
use App\Actions\Finance\CancelVoucher;
use App\Actions\Finance\RecordExpense;
use App\Actions\Finance\RecordPayment;
use App\Actions\Finance\SetDueTerms;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\AttendanceStatus;
use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Exceptions\BelowAttendanceThreshold;
use App\Models\Application;
use App\Models\Course;
use App\Models\Due;
use App\Models\Enrollment;
use App\Models\ExpenseCategory;
use App\Models\ReceiptVoucher;
use App\Models\Room;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\User;
use App\Support\AttendanceRate;
use App\Support\Money;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Three months of a small institute: four rooms, seven courses, about
 * eighty students. Everything goes through the same actions the screens
 * use, with the clock moved back, so balances, serials and the audit log
 * come out the way they would in real use.
 */
class DemoSeeder extends Seeder
{
    private const ARABIC_MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    private CarbonImmutable $today;

    private User $admin;

    private User $registrar;

    private User $accountant;

    private ?User $trainerUser = null;

    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        fake()->seed(2026);
        fake('ar_SA')->seed(2026);
        mt_srand(2026);

        $this->today = CarbonImmutable::today();

        try {
            $this->users();
            $this->settings();
            $courses = $this->courses();
            $students = $this->students();
            $this->enrollments($courses, $students);
            $this->attendance($courses);
            $this->payments();
            $this->certificates($courses['python']);
            $this->expenses();
            $this->applications($courses);
            $this->closeCourses($courses);
        } finally {
            $this->at(null);
        }
    }

    private function users(): void
    {
        if (! config('tadreeb.demo')) {
            // Outside the demo nobody gets a known password; the data is
            // signed by the admin the normal seeder made.
            $admin = User::role(RolePreset::Admin->value)->first()
                ?? throw new RuntimeException('No admin user. Run db:seed first, or turn on TADREEB_DEMO.');

            $this->admin = $this->registrar = $this->accountant = $admin;

            return;
        }

        $this->admin = $this->demoUser('admin', 'محمد عادل', RolePreset::Admin);
        $this->registrar = $this->demoUser('registrar', 'نورهان سعيد', RolePreset::Registrar);
        $this->accountant = $this->demoUser('accountant', 'خالد فتحي', RolePreset::Accountant);
        $this->trainerUser = $this->demoUser('trainer', 'أحمد سمير عبد الحميد', RolePreset::Trainer);
    }

    private function demoUser(string $handle, string $name, RolePreset $role): User
    {
        $user = User::firstOrNew(['email' => $handle.'@demo.tadreeb.test']);
        $user->fill(['name' => $name, 'password' => 'demo1234', 'locale' => 'ar', 'is_active' => true]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $user->syncRoles([$role->value]);
        $user->syncPermissions($role->permissionValues());

        return $user;
    }

    private function settings(): void
    {
        Settings::setMany([
            'institute.name' => 'أكاديمية المسار للتدريب',
            'institute.name_en' => 'Al Masar Training Academy',
            'institute.address' => '14 شارع مصدق، الدقي، الجيزة',
            'institute.phone' => '0233381450',
            'currency' => 'EGP',
            'attendance.certificate_threshold' => 75,
        ]);
    }

    /**
     * @return array<string, Course>
     */
    private function courses(): array
    {
        $room = fn (string $name, string $en, int $capacity) => Room::create(['name' => $name, 'name_en' => $en, 'capacity' => $capacity, 'is_active' => true]);

        $hallOne = $room('القاعة الأولى', 'Hall 1', 25);
        $hallTwo = $room('القاعة الثانية', 'Hall 2', 20);
        $lab = $room('معمل الحاسب', 'Computer lab', 16);
        $seminar = $room('قاعة المحاضرات', 'Seminar room', 30);

        $trainer = fn (string $name, string $en, string $specialty, string $phone) => Trainer::create([
            'name' => $name, 'name_en' => $en, 'specialty' => $specialty, 'phone' => $phone, 'is_active' => true,
        ]);

        $ahmed = $trainer('أحمد سمير عبد الحميد', 'Ahmed Samir', 'برمجة وتطوير الويب', '01001234871');
        $mona = $trainer('منى عبد الرحمن فؤاد', 'Mona Abdelrahman', 'محاسبة وإكسل', '01114567320');
        $karim = $trainer('كريم يوسف الشاذلي', 'Karim Youssef', 'لغة إنجليزية', '01223349016');
        $sara = $trainer('سارة محمود الجمال', 'Sara Mahmoud', 'تصميم جرافيك', '01550918274');
        $heba = $trainer('هبة الله إبراهيم', 'Heba Ibrahim', 'مهارات التواصل وخدمة العملاء', '01067712093');

        if ($this->trainerUser) {
            $ahmed->update(['user_id' => $this->trainerUser->id]);
        }

        $slot = fn (int $weekday, string $from, string $to) => ['weekday' => $weekday, 'starts_at' => $from, 'ends_at' => $to];

        $plan = [
            'python' => ['أساسيات البرمجة بلغة بايثون', 'Python programming basics', 'course', $lab, $ahmed, '2400.00', 16, -84, -28, [$slot(0, '18:00', '20:00'), $slot(2, '18:00', '20:00')]],
            'accounting' => ['المحاسبة المالية للمبتدئين', 'Financial accounting for beginners', 'course', $hallOne, $mona, '1800.00', 20, -90, -35, [$slot(1, '17:00', '19:00'), $slot(3, '17:00', '19:00')]],
            'english' => ['اللغة الإنجليزية، المستوى المتوسط', 'English, intermediate level', 'course', $hallTwo, $karim, '1500.00', 20, -60, 30, [$slot(6, '16:00', '18:00'), $slot(2, '16:00', '18:00')]],
            'design' => ['دبلومة التصميم الجرافيكي', 'Graphic design diploma', 'diploma', $hallTwo, $sara, '4500.00', 18, -45, 75, [$slot(0, '18:00', '21:00'), $slot(4, '18:00', '21:00')]],
            'excel' => ['إكسل المتقدم لتحليل البيانات', 'Advanced Excel for data analysis', 'course', $lab, $mona, '1200.00', 15, -21, 21, [$slot(1, '18:00', '20:00'), $slot(3, '18:00', '20:00')]],
            'web' => ['تطوير مواقع الويب', 'Web development', 'diploma', $lab, $ahmed, '3500.00', 15, 10, 80, [$slot(6, '18:00', '21:00'), $slot(2, '18:00', '21:00')]],
            'service' => ['مهارات التواصل وخدمة العملاء', 'Communication and customer service', 'course', $seminar, $heba, '900.00', 25, 14, 42, [$slot(4, '16:00', '19:00')]],
        ];

        /** @var array<string, Course> $courses */
        $courses = [];

        foreach ($plan as $key => [$title, $titleEn, $type, $room, $trainer, $fee, $seats, $start, $end, $slots]) {
            $startsOn = $this->today->addDays($start);
            $this->at($startsOn->subDays(21)->min($this->today->subDays(10))->setTime(11, 0));
            Auth::setUser($this->admin);

            $courses[$key] = app(ScheduleCourse::class)->handle([
                'title' => $title,
                'title_en' => $titleEn,
                'type' => $type,
                'status' => CourseStatus::Planned->value,
                'room_id' => $room->id,
                'trainer_id' => $trainer->id,
                'fee' => $fee,
                'max_seats' => $seats,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $this->today->addDays($end)->toDateString(),
                'slots' => $slots,
            ]);
        }

        // A public holiday in the middle of the English course.
        $this->at($this->today->subDays(25));
        $holiday = $courses['english']->sessions()->whereDate('date', '>=', $this->today->subDays(18)->toDateString())->orderBy('date')->first();
        app(CancelSession::class)->handle($holiday, 'إجازة رسمية، تم إبلاغ الطلاب على مجموعة واتساب');

        return $courses;
    }

    /**
     * @return Collection<int, Student>
     */
    private function students(): Collection
    {
        $areas = ['الدقي، الجيزة', 'المهندسين، الجيزة', 'فيصل، الجيزة', 'مدينة نصر، القاهرة', 'شبرا، القاهرة', 'حدائق الأهرام، الجيزة', 'المعادي، القاهرة', 'إمبابة، الجيزة', 'السيدة زينب، القاهرة', 'الهرم، الجيزة'];

        $this->at($this->today->subDays(100));

        return collect(range(1, 75))->map(function (int $n) use ($areas) {
            $male = $n % 5 !== 0 && $n % 3 !== 0;
            $born = CarbonImmutable::create(mt_rand(1994, 2006), mt_rand(1, 12), mt_rand(1, 28));

            return Student::create([
                'name' => $this->personName($male),
                'phone' => $this->phone(),
                'email' => mt_rand(1, 100) <= 35 ? fake()->unique()->userName().'@example.com' : null,
                'national_id' => ($born->year >= 2000 ? '3' : '2').$born->format('ymd').fake()->randomElement(['01', '21', '02', '12', '14']).fake()->numerify('####').($male ? '1' : '2'),
                'birth_date' => $born->toDateString(),
                'address' => fake()->randomElement($areas),
                'is_active' => $n <= 73,
            ]);
        });
    }

    /**
     * @param  array<string, Course>  $courses
     * @param  Collection<int, Student>  $students
     */
    private function enrollments(array $courses, Collection $students): void
    {
        $pool = $students->take(73)->values();
        $sizes = ['python' => 14, 'accounting' => 12, 'english' => 16, 'design' => 15, 'excel' => 12];
        $offset = 0;

        Auth::setUser($this->registrar);

        foreach ($sizes as $key => $size) {
            foreach ($pool->slice($offset, $size) as $i => $student) {
                $this->enroll($student, $courses[$key], $i % 9 === 4);
            }

            $offset += $size;
        }

        // Three of the Python graduates went on to web development.
        foreach ($pool->take(3) as $student) {
            $this->enroll($student, $courses['web']);
        }

        foreach ($pool->slice($offset, 2) as $student) {
            $this->enroll($student, $courses['service']);
        }

        // Two students who stopped coming and asked to leave.
        foreach (['english' => 30, 'design' => 20] as $key => $daysAgo) {
            $this->at($this->today->subDays($daysAgo)->setTime(13, 0));
            $enrollment = $courses[$key]->enrollments()->where('status', EnrollmentStatus::Active)->latest('id')->first();
            app(WithdrawEnrollment::class)->handle($enrollment);
        }
    }

    private function enroll(Student $student, Course $course, bool $late = false): Enrollment
    {
        $day = $late
            ? $course->starts_on->addDays(mt_rand(3, 9))
            : $course->starts_on->subDays(mt_rand(2, 20));

        $this->at(CarbonImmutable::parse($day)->min($this->today)->setTime(mt_rand(10, 19), mt_rand(0, 59)));

        return app(EnrollStudent::class)->handle($student, $course);
    }

    /**
     * @param  array<string, Course>  $courses
     */
    private function attendance(array $courses): void
    {
        foreach ($courses as $course) {
            $enrollments = $course->enrollments()->where('status', EnrollmentStatus::Active)->get();

            // Some students come to almost everything, some much less.
            $habit = $enrollments->mapWithKeys(fn ($e) => [$e->id => mt_rand(55, 99)])->all();

            $sessions = $course->sessions()
                ->where('status', SessionStatus::Scheduled)
                ->whereDate('date', '<', $this->today->toDateString())
                ->orderBy('date')
                ->get();

            $by = $course->trainer->user ?? $this->admin;
            Auth::setUser($by);

            foreach ($sessions as $session) {
                $this->at(CarbonImmutable::parse($session->date->toDateString().' '.$session->ends_at));

                $marks = [];

                foreach ($enrollments as $enrollment) {
                    if ($enrollment->enrolled_on->gt($session->date)) {
                        continue;
                    }

                    $roll = mt_rand(1, 100);
                    $marks[$enrollment->id] = match (true) {
                        $roll <= $habit[$enrollment->id] - 6 => AttendanceStatus::Present,
                        $roll <= $habit[$enrollment->id] => AttendanceStatus::Late,
                        $roll <= $habit[$enrollment->id] + 3 => AttendanceStatus::Excused,
                        default => AttendanceStatus::Absent,
                    };
                }

                app(SaveAttendance::class)->handle($session, $marks, $by);
            }
        }
    }

    private function payments(): void
    {
        Auth::setUser($this->accountant);

        $enrollments = Enrollment::with(['due', 'course'])->orderBy('enrolled_on')->get();

        foreach ($enrollments as $enrollment) {
            $due = $enrollment->due;
            $start = CarbonImmutable::parse($enrollment->enrolled_on);
            $roll = mt_rand(1, 100);

            if ($roll <= 45) {
                $this->pay($due, $due->net_amount, $start->addDays(mt_rand(0, 2)));

                continue;
            }

            if ($roll <= 55) {
                // Early-registration discount, paid in one go.
                $discount = Money::fromMinor(intdiv(Money::toMinor($due->amount), 10));
                $net = Money::fromMinor(Money::toMinor($due->amount) - Money::toMinor($discount));
                $this->at($start);
                $due = app(SetDueTerms::class)->handle($due, $discount, [['amount' => $net, 'due_on' => $start->toDateString()]]);
                $this->pay($due, $due->net_amount, $start->addDays(mt_rand(0, 2)));

                continue;
            }

            if ($roll <= 90) {
                $parts = Money::toMinor($due->amount) >= Money::toMinor('2000') ? 3 : 2;
                $this->at($start);
                $due = app(SetDueTerms::class)->handle($due, '0.00', $this->installments($due->amount, $parts, $start));
                $owed = $due->installments()->whereDate('due_on', '<=', $this->today->toDateString())->orderBy('sequence')->get();

                foreach ($owed as $index => $installment) {
                    // About a third of them are late with the latest one.
                    if ($index === $owed->count() - 1 && $index > 0 && mt_rand(1, 100) <= 35) {
                        break;
                    }

                    $this->pay($due, $installment->amount, CarbonImmutable::parse($installment->due_on)->addDays(mt_rand(0, 4)));
                }
            }

            // The rest have not paid anything yet.
        }

        // A receipt typed in twice by mistake, then cancelled.
        $due = Enrollment::where('status', EnrollmentStatus::Active)->get()
            ->map->due
            ->first(fn ($d) => Money::toMinor($d->balance()) >= Money::toMinor('500'));

        if ($due) {
            $receipt = $this->pay($due, '500.00', $this->today->subDays(6));
            $this->at($this->today->subDays(6)->setTime(17, 40));
            app(CancelVoucher::class)->handle($receipt, 'تم تسجيل نفس المبلغ مرتين بالخطأ', $this->admin);
        }
    }

    /**
     * @return array<int, array{amount: string, due_on: string}>
     */
    private function installments(string $total, int $parts, CarbonImmutable $from): array
    {
        $minor = Money::toMinor($total);
        $each = intdiv($minor, $parts);

        return collect(range(0, $parts - 1))->map(fn (int $i) => [
            'amount' => Money::fromMinor($i === 0 ? $minor - $each * ($parts - 1) : $each),
            'due_on' => $from->addMonths($i)->toDateString(),
        ])->all();
    }

    private function pay(Due $due, string $amount, CarbonImmutable $on): ReceiptVoucher
    {
        // Anything that would land in the future was paid in the last few days.
        if ($on->gte($this->today)) {
            $on = $this->today->subDays(mt_rand(0, 3));
        }

        $on = $on->setTime(mt_rand(10, 20), mt_rand(0, 59));
        $this->at($on);

        $method = fake()->randomElement([
            PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Cash, PaymentMethod::Cash,
            PaymentMethod::Wallet, PaymentMethod::Wallet, PaymentMethod::BankTransfer, PaymentMethod::Card,
        ]);

        return app(RecordPayment::class)->handle($due, $amount, $method, $on->startOfDay(), $this->accountant);
    }

    private function certificates(Course $course): void
    {
        $this->at($course->ends_on->addDays(4)->setTime(12, 0));
        Auth::setUser($this->admin);

        foreach ($course->enrollments()->where('status', EnrollmentStatus::Active)->get() as $enrollment) {
            try {
                app(IssueCertificate::class)->handle($enrollment, $this->admin);
            } catch (BelowAttendanceThreshold) {
                $rate = AttendanceRate::forEnrollment($enrollment);

                if ($rate !== null && $rate >= 65) {
                    app(IssueCertificate::class)->handle($enrollment, $this->admin, 'غاب بعذر مرضي موثق وسلّم كل المشاريع العملية');
                }
            }
        }
    }

    private function expenses(): void
    {
        $category = fn (string $name, string $en) => ExpenseCategory::create(['name' => $name, 'name_en' => $en, 'is_active' => true]);

        $rent = $category('إيجار', 'Rent');
        $fees = $category('أجور المدربين', 'Trainer fees');
        $utilities = $category('كهرباء ومياه', 'Electricity and water');
        $internet = $category('إنترنت', 'Internet');
        $supplies = $category('أدوات مكتبية', 'Office supplies');
        $marketing = $category('دعاية وإعلان', 'Advertising');
        $category('صيانة', 'Maintenance');

        Auth::setUser($this->accountant);

        $month = $this->today->subMonths(3)->startOfMonth();

        while ($month->lte($this->today)) {
            $lines = [
                [$rent, '12000.00', 'الحاج سيد عبد العظيم (مالك العقار)', 1, 'إيجار شهر '.self::ARABIC_MONTHS[$month->month - 1]],
                [$internet, '650.00', 'WE', 5, null],
                [$utilities, Money::fromMinor(mt_rand(1400, 2600) * 100), 'شركة جنوب القاهرة لتوزيع الكهرباء', 10, null],
                [$supplies, Money::fromMinor(mt_rand(300, 900) * 100), 'مكتبة الشروق', mt_rand(3, 20), 'أقلام سبورة وورق طباعة'],
                [$fees, Money::fromMinor(mt_rand(90, 140) * 10000), 'أجور المدربين عن الشهر', 28, null],
            ];

            if ($month->month % 2 === 0) {
                $lines[] = [$marketing, Money::fromMinor(mt_rand(15, 40) * 10000), 'Meta (إعلانات فيسبوك)', 15, 'حملة الدورات الجديدة'];
            }

            foreach ($lines as [$cat, $amount, $payee, $day, $note]) {
                $on = $month->setDay($day);

                if ($on->gt($this->today)) {
                    continue;
                }

                $this->at($on->setTime(14, 0));
                app(RecordExpense::class)->handle([
                    'expense_category_id' => $cat->id,
                    'amount' => $amount,
                    'payee' => $payee,
                    'paid_on' => $on->toDateString(),
                    'note' => $note,
                ], null, $this->accountant);
            }

            $month = $month->addMonth();
        }
    }

    /**
     * @param  array<string, Course>  $courses
     */
    private function applications(array $courses): void
    {
        Auth::setUser($this->registrar);

        $notes = [
            'اتصلت به، يفضل المواعيد المسائية. سيرد بعد ما يرتب مواعيد شغله.',
            'سأل عن التقسيط، أرسلت له الأسعار ونظام الأقساط على واتساب.',
            'لم يرد على المكالمة، نعاود الاتصال يوم الخميس.',
            'سأل هل الشهادة معتمدة، وضحت له أنها شهادة إتمام من الأكاديمية.',
            'حضر المعهد وشاف المعمل، متحمس جدا. ينتظر مرتب أول الشهر.',
        ];

        $plan = [
            // [days ago, status, course]
            [0, 'new', 'web'], [0, 'new', null], [1, 'new', 'service'], [1, 'new', 'web'], [2, 'new', 'design'], [3, 'new', null], [12, 'new', 'english'],
            [4, 'contacted', 'web'], [5, 'contacted', 'service'], [6, 'contacted', 'web'], [8, 'contacted', 'design'], [9, 'contacted', null], [15, 'contacted', 'web'],
            [11, 'accepted', 'web'], [9, 'accepted', 'web'], [7, 'accepted', 'web'], [6, 'accepted', 'service'], [4, 'accepted', 'service'],
            [20, 'rejected', 'design'], [26, 'rejected', null], [33, 'rejected', 'english'], [40, 'rejected', 'accounting'],
        ];

        foreach ($plan as $i => [$daysAgo, $status, $key]) {
            $this->at($this->today->subDays($daysAgo)->setTime(mt_rand(10, 21), mt_rand(0, 59)));
            $male = $i % 3 !== 1;

            $application = Application::create([
                'name' => $this->personName($male),
                'phone' => $this->phone(),
                'email' => mt_rand(1, 100) <= 30 ? fake()->unique()->userName().'@example.com' : null,
                'course_id' => $key ? $courses[$key]->id : null,
                'source' => fake()->randomElement(ApplicationSource::cases()),
                'status' => ApplicationStatus::New,
            ]);

            if ($status === 'new') {
                continue;
            }

            $this->at(CarbonImmutable::now()->addHours(mt_rand(2, 20)));
            $application->notes()->create(['user_id' => $this->registrar->id, 'body' => $notes[$i % count($notes)]]);

            match ($status) {
                'contacted' => $application->update(['status' => ApplicationStatus::Contacted]),
                'accepted' => app(AcceptApplication::class)->handle($application),
                'rejected' => $application->update(['status' => ApplicationStatus::Rejected]),
            };

            if ($status === 'accepted') {
                $due = $application->refresh()->student->enrollments()->latest('id')->first()->due;
                $this->pay($due, Money::fromMinor(intdiv(Money::toMinor($due->net_amount), 2)), CarbonImmutable::now());
            }
        }

    }

    /**
     * @param  array<string, Course>  $courses
     */
    private function closeCourses(array $courses): void
    {
        $this->at(null);

        foreach ($courses as $course) {
            $status = match (true) {
                $course->ends_on->lt($this->today) => CourseStatus::Finished,
                $course->starts_on->lte($this->today) => CourseStatus::Running,
                default => CourseStatus::Planned,
            };

            $course->update(['status' => $status]);
        }
    }

    private function personName(bool $male): string
    {
        // name() adds titles such as the Arabic for "Mr." and "Miss".
        return fake('ar_SA')->firstName($male ? 'male' : 'female').' '.fake('ar_SA')->lastName();
    }

    private function phone(): string
    {
        return '01'.fake()->randomElement(['0', '1', '2', '5']).fake()->unique()->numerify('########');
    }

    private function at(?CarbonImmutable $moment): void
    {
        Carbon::setTestNow($moment);
        CarbonImmutable::setTestNow($moment);
    }
}

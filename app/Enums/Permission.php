<?php

namespace App\Enums;

enum Permission: string
{
    case DashboardView = 'dashboard.view';

    case RoomsView = 'rooms.view';
    case RoomsCreate = 'rooms.create';
    case RoomsUpdate = 'rooms.update';
    case RoomsDelete = 'rooms.delete';

    case TrainersView = 'trainers.view';
    case TrainersCreate = 'trainers.create';
    case TrainersUpdate = 'trainers.update';
    case TrainersDelete = 'trainers.delete';

    case CoursesView = 'courses.view';
    case CoursesCreate = 'courses.create';
    case CoursesUpdate = 'courses.update';
    case CoursesDelete = 'courses.delete';

    case AdmissionsView = 'admissions.view';
    case AdmissionsCreate = 'admissions.create';
    case AdmissionsUpdate = 'admissions.update';
    case AdmissionsDelete = 'admissions.delete';

    case StudentsView = 'students.view';
    case StudentsCreate = 'students.create';
    case StudentsUpdate = 'students.update';
    case StudentsDelete = 'students.delete';

    case AttendanceView = 'attendance.view';
    case AttendanceTake = 'attendance.take';
    case AttendanceAll = 'attendance.all';
    case AttendanceEditOld = 'attendance.edit_old';

    case FinanceView = 'finance.view';
    case FinanceCreate = 'finance.create';
    case FinanceUpdate = 'finance.update';
    case FinanceDelete = 'finance.delete';
    case FinanceReports = 'finance.reports';

    case CertificatesView = 'certificates.view';
    case CertificatesIssue = 'certificates.issue';
    case CertificatesOverride = 'certificates.override';

    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';

    case AuditView = 'audit.view';

    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';

    public function module(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    public function action(): string
    {
        return explode('.', $this->value, 2)[1];
    }

    /**
     * @return list<self>
     */
    public static function forModule(string $module): array
    {
        return array_values(array_filter(self::cases(), fn (self $p) => $p->module() === $module));
    }

    /**
     * @return array<string, list<self>>
     */
    public static function grouped(): array
    {
        $groups = [];

        foreach (self::cases() as $permission) {
            $groups[$permission->module()][] = $permission;
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

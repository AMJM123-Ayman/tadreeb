<?php

namespace App\Enums;

/**
 * Roles are labels. What a user may do is the set of direct permissions saved
 * on that user; the preset only fills the checkboxes when a role is picked.
 */
enum RolePreset: string
{
    case Admin = 'admin';
    case Registrar = 'registrar';
    case Accountant = 'accountant';
    case Trainer = 'trainer';

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Registrar => [
                Permission::DashboardView,
                Permission::RoomsView,
                Permission::TrainersView,
                ...Permission::forModule('courses'),
                ...Permission::forModule('admissions'),
                ...Permission::forModule('students'),
                Permission::AttendanceView,
                Permission::AttendanceTake,
                Permission::AttendanceAll,
                Permission::CertificatesView,
            ],
            self::Accountant => [
                Permission::DashboardView,
                Permission::StudentsView,
                Permission::CoursesView,
                ...Permission::forModule('finance'),
            ],
            self::Trainer => [
                Permission::DashboardView,
                Permission::CoursesView,
                Permission::AttendanceView,
                Permission::AttendanceTake,
            ],
        };
    }

    /**
     * @return list<string>
     */
    public function permissionValues(): array
    {
        return array_map(fn (Permission $p) => $p->value, $this->permissions());
    }

    public function label(): string
    {
        return __('roles.'.$this->value);
    }
}

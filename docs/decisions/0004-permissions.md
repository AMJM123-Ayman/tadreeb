# 0004. Permissions are set per user; roles are presets

Date: 2026-12-06. Status: accepted.

## Context

Small institutes do not have clean job titles. The registrar may also collect money on Saturdays; one trainer may also handle admissions. Fixed roles do not fit, and a role editor is more than most owners want to learn.

## Decision

spatie/laravel-permission, used in one specific way: only permissions given directly to the user count (`User::hasPermissionTo` is overridden to check direct permissions only). The four roles (Admin, Registrar, Accountant, Trainer) are labels with a preset list of permissions. Picking a role in the staff form ticks its preset boxes; the admin can then add or remove single permissions for that person.

## Consequences

- What a person can do is exactly the ticked boxes on their staff page. Changing a role's preset later does not silently change existing users.
- Every check goes through policies and `can()`, so hidden buttons are never the only protection. Tests call the actions directly as users without the permission.
- An admin cannot remove their own access to staff accounts or disable their own account.

# 0001. Blade and Livewire for the screens

Date: 2026-12-06. Status: accepted.

## Context

The system is a staff back office: forms, tables, a weekly schedule and an attendance sheet. It has to work in Arabic (right to left) and English, and it should run on ordinary PHP hosting, often cPanel, where Node.js is not available on the server.

## Decision

Server-rendered Blade with Livewire 4 components and Flux UI, from the Laravel Livewire starter kit. Tailwind is built locally with Vite and the built files are deployed.

## Rejected

- **Filament.** Fast to build, but every Filament app looks like Filament, and the screens would be mostly configuration rather than code that can be read and reviewed.
- **Inertia with Vue or React.** A second application to maintain, an API layer between the two, and a JavaScript build in every deploy. Nothing in this app needs that.

## Consequences

- Every screen is a PHP class plus a Blade view; authorization lives in the same request as the action.
- Livewire actions all go through one endpoint, so anything that must be blocked by component (the demo mode, for example) has to hook into Livewire rather than into routes.
- RTL comes from `dir="rtl"` on the layout and logical Tailwind classes (`ms-`, `pe-`, `text-start`).

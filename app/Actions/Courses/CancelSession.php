<?php

namespace App\Actions\Courses;

use App\Enums\SessionStatus;
use App\Models\CourseSession;
use App\Support\Audit;
use DomainException;

class CancelSession
{
    public function handle(CourseSession $session, string $note): void
    {
        if ($session->status === SessionStatus::Held) {
            throw new DomainException('A session with attendance cannot be cancelled.');
        }

        $session->update([
            'status' => SessionStatus::Cancelled,
            'note' => trim($note) ?: null,
        ]);

        Audit::record('session_cancelled', $session, new: ['date' => $session->date->toDateString(), 'note' => $session->note]);
    }
}

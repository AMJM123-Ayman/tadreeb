<?php

namespace App\Actions\Students;

use App\Models\Student;
use DomainException;

class DeleteStudent
{
    /**
     * A student with any receipt, cancelled or not, stays in the books and
     * can only be marked inactive.
     */
    public function handle(Student $student): void
    {
        if ($student->receipts()->exists()) {
            throw new DomainException('A student with payments can only be deactivated.');
        }

        $student->delete();
    }
}

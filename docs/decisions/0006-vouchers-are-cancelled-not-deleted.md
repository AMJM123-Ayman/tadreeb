# 0006. Vouchers are cancelled, never deleted

Date: 2026-12-06. Status: accepted.

## Context

Receipt vouchers (money in) and payment vouchers (money out) are numbered documents that may already be printed and handed to a student or a supplier. A deleted voucher leaves a gap in the numbering and a hole in the books.

## Decision

There is no delete. A voucher is cancelled with a reason, the user and the time are recorded, and the cancellation is written to the audit log. Cancelled vouchers stay in lists, are marked as cancelled, and are left out of every total and balance. Numbers come from a counter row per type and year (`R-2026-00001`, `P-2026-00001`), taken under a row lock inside the same transaction as the voucher.

## Consequences

- Numbers never repeat and never skip, even with two accountants working at once.
- A mistake is fixed by cancelling and issuing a new voucher, which is how paper receipt books work too.
- Refunds are not part of version 1; they would be a third voucher type, not an edit.

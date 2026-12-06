# 0005. Clash check under row locks

Date: 2026-12-06. Status: accepted.

## Context

A course is saved with a weekly pattern (for example Sunday and Tuesday, 18:00 to 20:00) and the sessions are generated from it. No session may overlap another session in the same room or with the same trainer. Two staff members can save at the same moment.

## Decision

`ScheduleCourse` and `MoveSession` lock the room row and the trainer row (`lockForUpdate`) inside one transaction, then check every generated session for overlaps, and roll the whole save back on the first clash. Overlap means `start < other_end AND end > other_start` on the same date, so back-to-back sessions are allowed. Cancelled sessions do not block.

## Consequences

- A second save that touches the same room or trainer waits for the first to commit, so both cannot pass the check.
- The person sees which session clashes, with what, and when.
- Rescheduling only rebuilds sessions from today on. Past sessions and sessions with attendance stay as they are.

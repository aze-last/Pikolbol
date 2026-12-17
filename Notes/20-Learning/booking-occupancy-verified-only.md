---
tags: [instinct, project]
---
# booking-occupancy-verified-only
trigger: when displaying live "In play" court occupancy on `/book`
action: query only `Confirmed` and `CheckedIn` bookings for live occupancy while keeping `booking_slots` for holds
evidence: `Book.php:450-454` previously included `PendingPayment` and `PendingVerification` in `$occupying`
scope: project
Origin: `BookHomeTest` · 2026-12-15

---
tags: [instinct, project]
---
# local-disk-asset-route
trigger: when reading an admin-uploaded asset stored on the private `local` disk from a customer-facing view
action: serve the file via a dedicated controller route instead of `Storage::disk('public')->url()`
evidence: `SettingsIndex` saved `payment_qr_path` to `local` while `PayBooking.php:116-119` checked `public`, fixed via `VenuePaymentQrController`
scope: project
Origin: `PayAndPassTest` · 2026-12-15

---
tags: [decision]
---
# Decision Log — Pikolbol v1

## 2026-12-17 — Hostinger Shared Deployment via `public_html -> app/public` Symlink
- Context: Deploying Laravel 13 + PHP 8.3 on Hostinger shared PHP/HTML hosting (`pikolbol.cids.io`) where `exec()` and `proc_open()` are disabled.
- Decision: Clone repo to `~/domains/pikolbol.cids.io/app`, symlink `public_html -> app/public`, use bash `ln -s` for `public/storage`, and upload `public/build/` via File Manager.
- Consequence: `.env`, `storage/`, and `vendor/` stay outside webroot; `git pull && php artisan optimize` updates production cleanly.
- Reversal path: none

## 2026-12-16 — Serve Admin-Uploaded Payment QR via Dedicated Controller Route
- Context: `SettingsIndex` stores `payment_qr_path` on the private `local` disk, so `Storage::disk('public')->url()` failed on `/bookings/{token}/pay`.
- Decision: Add `VenuePaymentQrController` (`GET /venue/payment-qr`, `?download=1`) checking `local` then `public`.
- Consequence: Works without a `public/storage` symlink and enables one-tap `Save QR` on mobile.
- Reversal path: none

## 2026-12-15 — Centered Tabbed Modal for Front Desk Booking Details
- Context: Right-edge sidebar in `calendar.blade.php` stacked 7 forms in a narrow column.
- Decision: Use a centered `sm:max-w-2xl` modal (draggable bottom sheet on mobile) with 5 Alpine tabs (`Overview`, `Payment`, `Rentals`, `Move / Cancel`, `History`).
- Consequence: Faster staff workflow and cleaner hierarchy while preserving all Livewire bindings.
- Reversal path: none

---
tags: [instinct, project]
---
# livewire-alpine-root-hydration
trigger: when adding Alpine `x-data` to a Livewire v4 component
action: place `x-data` on an inner wrapper (`<div class="contents ...">`), never on the Livewire root element (`wire:id`)
evidence: Livewire v4 throws `Snapshot missing` during Alpine `initTree` and aborts directive binding (`book.blade.php`, `calendar.blade.php`)
scope: project
Origin: `AI-HANDOFF.md` · 2026-12-11

<?php

namespace Tests\Concurrency\StaffDesk;

use RuntimeException;

/**
 * Harness flake marker — retryable, never treated as an application defect.
 */
final class BarrierSkewException extends RuntimeException {}

<?php

namespace Tests\Concurrency\StaffDesk;

use RuntimeException;

/**
 * Harness flake markers — retryable, never treated as application defects.
 */
final class DeadlockDetectedException extends RuntimeException {}

final class BarrierSkewException extends RuntimeException {}

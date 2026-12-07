<?php

namespace Tests\Unit;

use App\Enums\CourtType;
use App\Enums\OvertimePolicy;
use App\Models\Court;
use PHPUnit\Framework\TestCase;

class CourtModelTest extends TestCase
{
    public function test_court_type_enum_values(): void
    {
        self::assertSame('indoor', CourtType::Indoor->value);
        self::assertSame('outdoor', CourtType::Outdoor->value);
    }

    public function test_overtime_policy_enum_values(): void
    {
        self::assertSame('charge', OvertimePolicy::Charge->value);
        self::assertSame('block', OvertimePolicy::Block->value);
    }

    public function test_court_model_preserves_fillable_attributes(): void
    {
        $court = new Court([
            'name' => 'Court 1',
            'type' => CourtType::Indoor,
            'surface' => 'Acrylic',
            'notes' => 'Main',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        self::assertSame(CourtType::Indoor, $court->type);
        self::assertTrue($court->is_active);
        self::assertContains('type', $court->getFillable());
        self::assertContains('is_active', $court->getFillable());
        self::assertContains('name', $court->getFillable());
        self::assertContains('surface', $court->getFillable());
        self::assertContains('notes', $court->getFillable());
        self::assertContains('sort_order', $court->getFillable());
    }
}

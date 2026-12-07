<?php

namespace Tests\Unit;

use App\Models\Role;
use App\Models\User;
use App\Support\SlotRules;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the reservation time rules. No database, no HTTP:
 * these are plain functions, so they run in milliseconds.
 */
class SlotRulesTest extends TestCase
{
    public function test_mins_converts_a_clock_time_to_minutes_since_midnight(): void
    {
        $this->assertSame(0, SlotRules::mins('00:00'));
        $this->assertSame(360, SlotRules::mins('06:00'));
        $this->assertSame(870, SlotRules::mins('14:30:00'));
    }

    public function test_hhmmss_always_returns_a_full_time_string(): void
    {
        $this->assertSame('09:05:00', SlotRules::hhmmss('9:5'));
        $this->assertSame('14:00:00', SlotRules::hhmmss('14:00:45'));
    }

    #[DataProvider('prettyTimes')]
    public function test_pretty_shows_a_12_hour_time(string $input, string $expected): void
    {
        $this->assertSame($expected, SlotRules::pretty($input));
    }

    public static function prettyTimes(): array
    {
        return [
            'midnight' => ['00:30', '12:30 AM'],
            'morning' => ['06:00', '6:00 AM'],
            'noon' => ['12:00', '12:00 PM'],
            'afternoon' => ['14:00', '2:00 PM'],
            'night' => ['21:45', '9:45 PM'],
        ];
    }

    public function test_an_empty_day_is_not_full(): void
    {
        $this->assertFalse(SlotRules::isFullFromIntervals([]));
    }

    public function test_a_day_booked_from_open_to_close_is_full(): void
    {
        $this->assertTrue(SlotRules::isFullFromIntervals([[360, 1320]])); // 06:00 to 22:00
    }

    public function test_a_gap_of_30_minutes_or_more_keeps_the_day_open(): void
    {
        // 06:00-10:00 and 10:30-22:00 leave a 30 minute gap, the minimum slot
        $this->assertFalse(SlotRules::isFullFromIntervals([[360, 600], [630, 1320]]));
    }

    public function test_a_gap_shorter_than_30_minutes_does_not_count(): void
    {
        // The gap is only 29 minutes, so nobody can book it
        $this->assertTrue(SlotRules::isFullFromIntervals([[360, 600], [629, 1320]]));
    }

    public function test_the_order_of_the_intervals_does_not_matter(): void
    {
        $this->assertTrue(SlotRules::isFullFromIntervals([[600, 1320], [360, 600]]));
    }

    public function test_free_time_at_the_end_of_the_day_keeps_it_open(): void
    {
        $this->assertFalse(SlotRules::isFullFromIntervals([[360, 1200]])); // free from 20:00
    }

    #[DataProvider('roles')]
    public function test_only_the_hoa_admin_and_facility_staff_are_staff(string $role, bool $isStaff): void
    {
        $user = new User();
        $user->setRelation('role', (new Role())->forceFill(['name' => $role]));

        $this->assertSame($isStaff, SlotRules::isStaff($user));
    }

    public static function roles(): array
    {
        return [
            'admin' => ['HOA Admin', true],
            'staff' => ['Facility Staff', true],
            'resident' => ['Resident', false],
            'unknown role' => ['Visitor', false],
        ];
    }
}
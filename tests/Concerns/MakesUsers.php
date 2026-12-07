<?php

namespace Tests\Concerns;

use App\Models\Facility;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

/**
 * Small helpers shared by the feature tests: seed the three roles,
 * then create users and facilities without repeating the same lines.
 */
trait MakesUsers
{
    private int $userCounter = 0;

    protected function seedRoles(): void
    {
        $this->seed(RoleSeeder::class);
    }

    protected function makeUser(string $role = 'Resident', array $attributes = []): User
    {
        $this->userCounter++;

        return User::factory()->create(array_merge([
            'role_id' => Role::where('name', $role)->value('id'),
            'block' => $role === 'Resident' ? '4' : null,
            'lot' => $role === 'Resident' ? (string) $this->userCounter : null,
            'mobile_number' => '09'.str_pad((string) $this->userCounter, 9, '0', STR_PAD_LEFT),
        ], $attributes));
    }

    protected function makeFacility(string $name = 'Community House'): Facility
    {
        return Facility::create(['name' => $name, 'description' => 'Test facility']);
    }
}
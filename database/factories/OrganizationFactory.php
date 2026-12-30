<?php

namespace Database\Factories;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => fake()->unique()->slug(3),
        ];
    }

    public function ownedBy(User $user): static
    {
        return $this->afterCreating(function (Organization $organization) use ($user): void {
            $organization->members()->create(['user_id' => $user->id, 'role' => OrganizationRole::Owner]);
        });
    }
}

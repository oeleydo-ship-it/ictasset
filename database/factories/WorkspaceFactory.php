<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Workspace>
 */
class WorkspaceFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'email' => fake()->companyEmail(),
            'status' => 'active',
            'timezone' => 'UTC',
            'currency' => 'USD',
            'owner_id' => null,
        ];
    }

    public function withOwner(?User $user = null): static
    {
        return $this->afterCreating(function (Workspace $workspace) use ($user) {
            $owner = $user ?: User::factory()->create([
                'role' => 'admin',
                'current_workspace_id' => $workspace->id,
            ]);
            $workspace->update(['owner_id' => $owner->id]);
            $owner->workspaces()->syncWithoutDetaching([$workspace->id => ['role' => 'owner']]);
            $owner->update(['current_workspace_id' => $workspace->id]);
        });
    }
}

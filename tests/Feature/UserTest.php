<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_their_own_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_user_cannot_view_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/users/{$other->id}");

        $response->assertStatus(403);
    }

    public function test_user_can_update_their_own_profile(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->putJson("/api/v1/users/{$user->id}", [
            'name' => 'New Name',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
        ]);
    }

    public function test_user_cannot_update_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->putJson("/api/v1/users/{$other->id}", [
            'name' => 'Hacked Name',
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('users', ['name' => 'Hacked Name']);
    }

    public function test_user_cannot_delete_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/v1/users/{$other->id}");

        $response->assertStatus(403);
    }

    public function test_user_can_delete_their_own_account(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->deleteJson("/api/v1/users/{$user->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_listing_all_users_route_is_not_available(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/users');

        $response->assertStatus(404);
    }

    public function test_deleting_account_soft_deletes_its_notes_only(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = \App\Models\Note::factory()->count(2)->create(['user_id' => $user->id]);
        $theirs = \App\Models\Note::factory()->create(['user_id' => $other->id]);
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/users/{$user->id}")->assertStatus(200);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        foreach ($mine as $note) {
            $this->assertSoftDeleted('notes', ['id' => $note->id]);
        }
        $this->assertNotSoftDeleted('notes', ['id' => $theirs->id]);
    }

    public function test_update_email_to_deleted_account_email_is_allowed(): void
    {
        User::factory()->create(['email' => 'taken@example.com'])->delete();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/v1/users/{$user->id}", ['email' => 'taken@example.com'])->assertStatus(200);
    }

    public function test_update_email_to_active_account_email_fails(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/v1/users/{$user->id}", ['email' => 'taken@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_password_change_requires_current_password(): void
    {
        $user = User::factory()->create(['password' => 'oldpassword1']);
        Sanctum::actingAs($user);
        $new = ['password' => 'newpassword1', 'password_confirmation' => 'newpassword1'];

        $this->putJson("/api/v1/users/{$user->id}", $new)
            ->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->putJson("/api/v1/users/{$user->id}", $new + ['current_password' => 'wrong'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
    }

    public function test_password_change_with_correct_current_password(): void
    {
        $user = User::factory()->create(['email' => 'john@example.com', 'password' => 'oldpassword1']);
        Sanctum::actingAs($user);

        $response = $this->putJson("/api/v1/users/{$user->id}", [
            'current_password' => 'oldpassword1',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ]);

        $response->assertStatus(200)->assertJsonMissingPath('data.current_password');

        $this->postJson('/api/v1/users/login', ['email' => 'john@example.com', 'password' => 'newpassword1'])
            ->assertStatus(200);
        $this->postJson('/api/v1/users/login', ['email' => 'john@example.com', 'password' => 'oldpassword1'])
            ->assertStatus(401);
    }

    public function test_updating_name_does_not_require_current_password(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson("/api/v1/users/{$user->id}", ['name' => 'Other'])->assertStatus(200);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Favorite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_favorite(): void
    {
        $this->post(route('favorites.store'), ['source' => 'gutendex', 'external_id' => '1342'])
            ->assertRedirect(route('login'));
    }

    public function test_user_can_favorite_and_duplicate_is_prevented(): void
    {
        $user = User::factory()->create();

        $payload = ['source' => 'gutendex', 'external_id' => '1342', 'title' => 'Pride and Prejudice'];

        $this->actingAs($user)->post(route('favorites.store'), $payload)->assertRedirect();
        $this->actingAs($user)->post(route('favorites.store'), $payload)->assertRedirect();

        $this->assertSame(1, $user->favorites()->count());
    }

    public function test_user_cannot_delete_another_users_favorite(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $favorite = Favorite::create([
            'user_id' => $owner->id,
            'source' => 'gutendex',
            'external_id' => '1342',
            'snapshot' => ['title' => 'Pride and Prejudice', 'authors' => 'Austen', 'cover' => null],
        ]);

        $this->actingAs($other)
            ->delete(route('favorites.destroy', $favorite))
            ->assertForbidden();

        $this->assertDatabaseHas('favorites', ['id' => $favorite->id]);
    }

    public function test_reading_progress_is_saved_and_restored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('history.store'), [
            'source' => 'gutendex',
            'external_id' => '1342',
            'progress' => 48000,
            'title' => 'Pride and Prejudice',
        ])->assertOk();

        $this->actingAs($user)->post(route('history.store'), [
            'source' => 'gutendex',
            'external_id' => '1342',
            'progress' => 96000,
            'title' => 'Pride and Prejudice',
        ])->assertOk();

        $this->assertSame(96000, $user->readingHistories()->first()->progress);
    }

    public function test_invalid_favorite_identity_is_rejected(): void
    {
        $user = User::factory()->create();

        // external source without external_id must fail
        $this->actingAs($user)
            ->post(route('favorites.store'), ['source' => 'gutendex', 'title' => 'x'])
            ->assertStatus(422);
    }
}

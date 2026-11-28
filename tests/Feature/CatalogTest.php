<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_home_and_search_catalog(): void
    {
        Http::fake([
            'gutendex.com/*' => Http::response([
                'count' => 1,
                'results' => [[
                    'id' => 1342,
                    'title' => 'Pride and Prejudice',
                    'authors' => [['name' => 'Austen, Jane', 'birth_year' => 1775, 'death_year' => 1817]],
                    'languages' => ['en'],
                    'subjects' => ['Love stories'],
                    'formats' => ['text/plain; charset=utf-8' => 'https://www.gutenberg.org/ebooks/1342.txt.utf-8'],
                ]],
            ]),
            'www.googleapis.com/*' => Http::response(['totalItems' => 1, 'items' => [[
                'id' => 'abc123',
                'volumeInfo' => [
                    'title' => 'Fiksi Mini',
                    'authors' => ['Penulis Satu'],
                    'previewLink' => 'https://books.google.com/books?id=abc123',
                ],
                'accessInfo' => ['viewability' => 'NO_PAGES'],
            ]]]),
        ]);

        $this->get(route('home'))->assertOk();

        $response = $this->get(route('books.search', ['q' => 'pride']));
        $response->assertOk();
        $response->assertSee('Pride and Prejudice');
        $response->assertSee('Fiksi Mini');
    }

    public function test_search_shows_friendly_error_when_all_providers_fail(): void
    {
        Http::fake(fn () => Http::response(status: 500));

        $response = $this->get(route('books.search', ['q' => 'anything']));

        $response->assertOk();
        $response->assertSee('Waduh');
    }

    public function test_external_book_detail_404s_for_unknown_id(): void
    {
        Http::fake(['gutendex.com/*' => Http::response(status: 404)]);

        $this->get(route('books.external.show', ['source' => 'gutendex', 'id' => '999999']))
            ->assertNotFound();
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $user = \App\Models\User::factory()->create(['is_admin' => false]);

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = \App\Models\User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }
}

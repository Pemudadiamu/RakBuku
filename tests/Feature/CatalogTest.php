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
            'archive.org/*' => Http::response(['response' => ['numFound' => 0, 'docs' => []]]),
            'id.wikisource.org/*' => Http::response(['query' => ['search' => []]]),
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

    public function test_search_renders_books_even_when_gutendex_uses_popular_fallback(): void
    {
        Http::fake([
            'gutendex.com/books/*search=*' => Http::response(status: 503),
            'gutendex.com/books/*' => Http::response([
                'count' => 1,
                'results' => [[
                    'id' => 84,
                    'title' => 'Frankenstein',
                    'authors' => [['name' => 'Shelley, Mary']],
                    'languages' => ['en'],
                    'formats' => ['text/plain; charset=utf-8' => 'https://www.gutenberg.org/ebooks/84.txt.utf-8'],
                ]],
            ]),
            'www.googleapis.com/*' => Http::response(status: 500),
        ]);

        $response = $this->get(route('books.search', ['q' => 'frankenstein']));

        $response->assertOk();
        $response->assertSee('Pencarian spesifik Gutenberg sedang melambat');
        $response->assertSee('Frankenstein');
    }

    public function test_search_prefers_matching_google_results_over_gutendex_fallback(): void
    {
        Http::fake([
            'gutendex.com/books/*search=*' => Http::response(status: 503),
            'gutendex.com/books/*' => Http::response([
                'count' => 1,
                'results' => [[
                    'id' => 1342,
                    'title' => 'Unrelated Popular Book',
                    'authors' => [['name' => 'Author']],
                    'languages' => ['en'],
                    'formats' => ['text/plain; charset=utf-8' => 'https://www.gutenberg.org/ebooks/1342.txt.utf-8'],
                ]],
            ]),
            'www.googleapis.com/*' => Http::response(['totalItems' => 1, 'items' => [[
                'id' => 'hp001',
                'volumeInfo' => [
                    'title' => 'Harry Potter and the Philosopher Stone',
                    'authors' => ['J.K. Rowling'],
                    'previewLink' => 'https://books.google.com/books?id=hp001',
                ],
                'accessInfo' => ['viewability' => 'PARTIAL_PAGES'],
            ]]]),
        ]);

        $response = $this->get(route('books.search', ['q' => 'harry potter']));

        $response->assertOk();
        $response->assertSee('Harry Potter and the Philosopher Stone');
        $response->assertDontSee('Unrelated Popular Book');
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

    public function test_reader_back_button_exits_to_book_detail_instead_of_looping_on_page_2(): void
    {
        $longText = str_repeat("Paragraph content for testing reader pagination.\n\n", 800);

        Http::fake([
            'gutendex.com/*' => Http::response([
                'count' => 1,
                'results' => [[
                    'id' => 1342,
                    'title' => 'Pride and Prejudice',
                    'authors' => [['name' => 'Austen, Jane']],
                    'languages' => ['en'],
                    'formats' => ['text/plain; charset=utf-8' => 'https://www.gutenberg.org/ebooks/1342.txt.utf-8'],
                ]],
            ]),
            'www.gutenberg.org/*' => Http::response($longText),
        ]);

        // Also seed the cached text directly so curl mirror isn't hit during test
        $textKey = 'guttext:'.hash('sha256', 'https://www.gutenberg.org/ebooks/1342.txt.utf-8');
        \Illuminate\Support\Facades\Cache::put($textKey, $longText, 600);

        $page1Url = route('reader.gutendex', ['id' => '1342']);
        $page2Url = route('reader.gutendex', ['id' => '1342', 'offset' => 24000]);
        $detailUrl = route('books.external.show', ['source' => 'gutendex', 'id' => '1342', 'title' => 'Pride and Prejudice']);

        $response = $this->from($page1Url)->get($page2Url);

        $response->assertOk();
        $response->assertSee('href="'.e($detailUrl).'"', false);
        $response->assertSee('Halaman Sebelumnya');
    }
}

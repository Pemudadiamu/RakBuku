<?php

namespace Tests\Unit;

use App\DTOs\BookData;
use App\Services\GoogleBooksService;
use App\Services\GutendexService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BookServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_service_handles_empty_response(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(['totalItems' => 0])]);

        $result = app(GoogleBooksService::class)->search('xyzzy');

        $this->assertSame([], $result['items']);
        $this->assertFalse($result['failed']);
    }

    public function test_google_service_marks_failure_on_error(): void
    {
        Http::fake(['www.googleapis.com/*' => Http::response(status: 500)]);

        $result = app(GoogleBooksService::class)->search('anything');

        $this->assertTrue($result['failed']);
        $this->assertSame([], $result['items']);
    }

    public function test_gutendex_service_normalizes_results(): void
    {
        Http::fake(['gutendex.com/*' => Http::response([
            'count' => 1,
            'results' => [[
                'id' => 1342,
                'title' => 'Pride and Prejudice',
                'authors' => [['name' => 'Austen, Jane']],
                'languages' => ['en'],
                'formats' => ['text/plain; charset=utf-8' => 'https://www.gutenberg.org/ebooks/1342.txt.utf-8'],
            ]],
        ])]);

        $result = app(GutendexService::class)->search('pride');

        $this->assertCount(1, $result['items']);
        $book = $result['items'][0];
        $this->assertInstanceOf(BookData::class, $book);
        $this->assertSame('read_now', $book->availability);
        $this->assertSame('Austen, Jane', $book->authorsLabel());
    }

    public function test_safe_url_blocks_unknown_hosts_and_non_https(): void
    {
        $this->assertNull(\App\Services\BookApi::safeUrl(null));
        $this->assertNull(\App\Services\BookApi::safeUrl('http://www.gutenberg.org/ebooks/1.txt'));
        $this->assertNull(\App\Services\BookApi::safeUrl('https://evil.example.com/steal'));
        $this->assertSame('https://www.gutenberg.org/ebooks/1.txt', \App\Services\BookApi::safeUrl('https://www.gutenberg.org/ebooks/1.txt'));
    }

    public function test_http_options_uses_guzzle_force_ip_resolve_instead_of_curl_option(): void
    {
        $options = \App\Services\BookApi::httpOptions();

        $this->assertSame('v4', $options['force_ip_resolve'] ?? null);
        $this->assertArrayNotHasKey('curl', $options);
    }
}

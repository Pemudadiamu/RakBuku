<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Category;
use App\Models\CommunityPost;
use App\Models\LocalBook;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CommunityAndContributionTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_can_submit_book_and_admin_can_approve_with_badge_and_notification(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);
        $category = Category::create(['name' => 'Fiksi', 'slug' => 'fiksi']);

        $file = UploadedFile::fake()->createWithContent('cerpen.txt', str_repeat("Bab 1. Cerita pendek Nusantara.\n\n", 10));

        // Member submits a contribution linked to an empty external book
        $this->actingAs($member)->post(route('submissions.store'), [
            'title' => 'Laskar Nusantara',
            'authors' => 'Penulis Komunitas',
            'category_id' => $category->id,
            'description' => 'Kisah petualangan di pulau tropis.',
            'language' => 'id',
            'file' => $file,
            'rights_confirmed' => '1',
            'external_source' => 'google_books',
            'external_id' => 'OL9999W',
        ])->assertRedirect(route('submissions.index'));

        $book = LocalBook::firstOrFail();
        $this->assertSame('pending', $book->submission_status);
        $this->assertFalse($book->is_published);

        // Admin receives pending notification
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'type' => 'submission_pending',
        ]);

        // Creator can preview their own pending book
        $this->actingAs($member)->get(route('books.local.show', $book))
            ->assertOk()
            ->assertSee('Menunggu Validasi Admin');

        // Another user and guest cannot see pending book yet
        $otherUser = User::factory()->create(['is_admin' => false]);
        $this->actingAs($otherUser)->get(route('books.local.show', $book))->assertNotFound();
        auth()->logout();
        $this->get(route('books.local.show', $book))->assertNotFound();

        // Non-admin cannot approve
        $this->actingAs($member)
            ->post(route('admin.submissions.approve', $book->id))
            ->assertForbidden();

        // Admin approves the submission
        $this->actingAs($admin)
            ->post(route('admin.submissions.approve', $book->id))
            ->assertRedirect();

        $book->refresh();
        $this->assertSame('approved', $book->submission_status);
        $this->assertTrue($book->is_published);

        // Member receives approval notification + Contributor badge!
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $member->id,
            'type' => 'submission_approved',
        ]);
        $this->assertDatabaseHas('user_badges', [
            'user_id' => $member->id,
            'badge_key' => 'contributor',
        ]);

        // Guest can now view, read, download, and search the approved book
        $this->get(route('books.local.show', $book))->assertOk()->assertSee('Laskar Nusantara');
        $this->get(route('reader.local', $book->id))->assertOk()->assertSee('Cerita pendek Nusantara');
        $this->get(route('books.local.download', $book->id))->assertOk();

        Http::fake(fn () => Http::response(['count' => 0, 'results' => [], 'totalItems' => 0]));
        $this->get(route('books.search', ['q' => 'Laskar', 'filter' => 'local']))
            ->assertOk()
            ->assertSee('Laskar Nusantara');
    }

    public function test_admin_can_reject_submission_with_reason_and_notify_user(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);

        $book = LocalBook::create([
            'title' => 'Draf Belum Rapi',
            'authors' => ['Member'],
            'file_path' => 'books/draf.txt',
            'reading_format' => 'txt',
            'is_published' => false,
            'submission_status' => 'pending',
            'created_by' => $member->id,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.submissions.reject', $book->id), [
                'rejection_reason' => 'Mohon lengkapi sinopsis dan cek hak cipta.',
            ])
            ->assertRedirect();

        $book->refresh();
        $this->assertSame('rejected', $book->submission_status);
        $this->assertSame('Mohon lengkapi sinopsis dan cek hak cipta.', $book->rejection_reason);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $member->id,
            'type' => 'submission_rejected',
        ]);
    }

    public function test_community_posts_comments_likes_badges_and_authorization(): void
    {
        $alice = User::factory()->create(['name' => 'Alice', 'is_admin' => false]);
        $bob = User::factory()->create(['name' => 'Bob', 'is_admin' => false]);
        $admin = User::factory()->create(['name' => 'Admin', 'is_admin' => true]);

        // Alice creates a community post
        $this->actingAs($alice)->post(route('community.store'), [
            'topic' => 'rekomendasi',
            'title' => 'Rekomendasi Novel Klasik Seru',
            'body' => 'Sherlock Holmes seru banget buat dibaca sore-sore.',
            'book_title' => 'The Adventures of Sherlock Holmes',
        ])->assertRedirect(route('community.index'));

        $post = CommunityPost::firstOrFail();

        // Alice unlocks Suara Komunitas badge
        $this->assertDatabaseHas('user_badges', [
            'user_id' => $alice->id,
            'badge_key' => 'community_voice',
        ]);

        // Bob likes and comments on Alice's post
        $this->actingAs($bob)->post(route('community.like', $post))->assertRedirect();
        $this->actingAs($bob)->post(route('community.comments.store', $post), [
            'body' => 'Setuju, cerita misterinya bikin nagih!',
        ])->assertRedirect();

        // Alice gets like + reply notifications
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $alice->id,
            'type' => 'community_like',
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $alice->id,
            'type' => 'community_reply',
        ]);

        // Community page shows post, reply, and user badge
        $this->get(route('community.index'))
            ->assertOk()
            ->assertSee('Rekomendasi Novel Klasik Seru')
            ->assertSee('Suara Komunitas')
            ->assertSee('Setuju, cerita misterinya bikin nagih!');

        // Bob cannot delete Alice's post, but Admin can
        $this->actingAs($bob)->delete(route('community.destroy', $post))->assertForbidden();
        $this->actingAs($admin)->delete(route('community.destroy', $post))->assertRedirect();
        $this->assertDatabaseMissing('community_posts', ['id' => $post->id]);
    }

    public function test_book_reviews_indonesian_readers_and_translation_endpoint(): void
    {
        $user = User::factory()->create(['is_admin' => false]);

        Http::fake([
            'id.wikisource.org/*' => Http::response([
                'query' => [
                    'pages' => [
                        '30069' => [
                            'pageid' => 30069,
                            'title' => 'Habis Gelap Terbitlah Terang',
                            'extract' => "Surat-surat R. A. Kartini kepada sahabatnya.\n\nParagraf kedua naskah klasik Nusantara.",
                        ],
                    ],
                ],
            ]),
            'archive.org/metadata/*' => Http::response([
                'metadata' => [
                    'title' => 'Cerita Rakyat Nusantara',
                    'creator' => 'Arsip Indonesia',
                    'description' => 'Kumpulan cerita rakyat berbahasa Indonesia.',
                    'language' => 'ind',
                ],
            ]),
            'api.mymemory.translated.net/*' => Http::response([
                'responseData' => [
                    'translatedText' => 'Halo dunia',
                ],
            ]),
        ]);

        // Wikisource detail + in-site text reader auto-saves history & unlocks Pembaca Baru badge
        $this->actingAs($user)
            ->get(route('reader.wikisource', ['id' => '30069']))
            ->assertOk()
            ->assertSee('Habis Gelap Terbitlah Terang')
            ->assertSee('Paragraf kedua naskah klasik Nusantara.');

        $this->assertDatabaseHas('reading_histories', [
            'user_id' => $user->id,
            'source' => 'wikisource',
            'external_id' => '30069',
        ]);
        $this->assertDatabaseHas('user_badges', [
            'user_id' => $user->id,
            'badge_key' => 'first_read',
        ]);

        // Internet Archive detail + in-site flipbook embed reader
        $this->actingAs($user)
            ->get(route('reader.archive', ['id' => 'CeritaAnak']))
            ->assertOk()
            ->assertSee('https://archive.org/embed/CeritaAnak');

        // Review submission
        $this->actingAs($user)->post(route('reviews.store'), [
            'source' => 'wikisource',
            'external_id' => '30069',
            'rating' => 5,
            'body' => 'Sangat inspiratif!',
        ])->assertRedirect();

        $this->get(route('books.external.show', ['source' => 'wikisource', 'id' => '30069']))
            ->assertOk()
            ->assertSee('Sangat inspiratif!')
            ->assertSee('5.0 / 5');

        // Selection translation endpoint
        $this->actingAs($user)
            ->postJson(route('reader.translate'), ['text' => 'Hello world'])
            ->assertOk()
            ->assertJson(['translation' => 'Halo dunia']);

        // Notification mark-all-read & featured badge selection
        $notif = AppNotification::where('user_id', $user->id)->first();
        $this->assertNotNull($notif);
        $this->actingAs($user)->post(route('notifications.readAll'))->assertRedirect();
        $this->assertEquals(0, $user->fresh()->unreadNotificationsCount());

        $this->actingAs($user)->post(route('badges.feature'), ['badge_key' => 'first_read'])->assertRedirect();
        $this->assertSame('first_read', $user->fresh()->featured_badge);
    }

    public function test_admin_has_official_badge_and_can_grant_or_revoke_special_badges(): void
    {
        $admin = User::factory()->create(['name' => 'Admin Utama', 'is_admin' => true]);
        $member = User::factory()->create(['name' => 'Rina', 'is_admin' => false]);

        // Admin automatically has official 'Admin' badge as primary badge
        $this->assertSame('admin_official', $admin->primaryBadge()['key'] ?? null);
        $this->assertSame('Admin', $admin->primaryBadge()['name'] ?? null);

        // Non-admin cannot access admin badge panel or grant special badges
        $this->actingAs($member)->get(route('admin.badges.index'))->assertForbidden();
        $this->actingAs($member)->post(route('admin.badges.grant'), [
            'user_id' => $member->id,
            'badge_key' => 'vip_reader',
        ])->assertForbidden();

        // Admin grants 'vip_reader' special badge to Rina
        $this->actingAs($admin)->get(route('admin.badges.index'))->assertOk()->assertSee('Kelola Lencana Khusus');
        $this->actingAs($admin)->post(route('admin.badges.grant'), [
            'user_id' => $member->id,
            'badge_key' => 'vip_reader',
        ])->assertRedirect();

        $this->assertDatabaseHas('user_badges', [
            'user_id' => $member->id,
            'badge_key' => 'vip_reader',
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $member->id,
            'type' => 'badge_special',
        ]);
        $this->assertSame('Pembaca VIP', $member->fresh()->primaryBadge()['name'] ?? null);

        // Admin revokes special badge from Rina
        $this->actingAs($admin)->post(route('admin.badges.revoke'), [
            'user_id' => $member->id,
            'badge_key' => 'vip_reader',
        ])->assertRedirect();

        $this->assertDatabaseMissing('user_badges', [
            'user_id' => $member->id,
            'badge_key' => 'vip_reader',
        ]);
    }

    public function test_open_lounge_chat_and_qa_best_answer_workflow(): void
    {
        $asker = User::factory()->create(['name' => 'Dina', 'is_admin' => false]);
        $helper = User::factory()->create(['name' => 'Budi', 'is_admin' => false]);
        $stranger = User::factory()->create(['name' => 'Tamu', 'is_admin' => false]);

        // 1. Open lounge chat: anyone logged in can chime in
        $this->actingAs($helper)->post(route('community.lounge.store'), [
            'body' => 'Halo semuanya, lagi baca buku apa nih malam ini?',
        ])->assertRedirect();

        $this->get(route('community.index', ['tab' => 'nimbrung']))
            ->assertOk()
            ->assertSee('Ruang Nimbrung (Obrolan Bebas)')
            ->assertSee('Halo semuanya, lagi baca buku apa nih malam ini?');

        // 2. Q&A discussion: Dina asks a question
        $this->actingAs($asker)->post(route('community.store'), [
            'topic' => 'tanya',
            'title' => 'Ada rekomendasi buku sejarah Indonesia?',
            'body' => 'Cari bacaan sejarah Nusantara yang bahasanya ringan buat pemula.',
        ])->assertRedirect(route('community.index', ['tab' => 'pertanyaan']));

        $question = CommunityPost::where('topic', 'tanya')->firstOrFail();

        // Budi answers the question
        $this->actingAs($helper)->post(route('community.comments.store', $question), [
            'body' => 'Coba baca Habis Gelap Terbitlah Terang di bagian Bacaan Indonesia!',
        ])->assertRedirect();

        $answer = $question->comments()->firstOrFail();

        // Stranger cannot mark best answer (403)
        $this->actingAs($stranger)
            ->post(route('community.bestAnswer', [$question, $answer]))
            ->assertForbidden();

        // Dina (the asker) marks Budi's reply as Best Answer
        $this->actingAs($asker)
            ->post(route('community.bestAnswer', [$question, $answer]))
            ->assertRedirect();

        $this->assertSame($answer->id, $question->fresh()->best_comment_id);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $helper->id,
            'type' => 'best_answer',
        ]);

        // Q&A page shows Solved status and Best Answer badge
        $this->get(route('community.index', ['tab' => 'pertanyaan']))
            ->assertOk()
            ->assertSee('Terjawab')
            ->assertSee('Jawaban Terbaik');
    }
}

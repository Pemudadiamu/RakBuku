<?php

namespace App\Http\Controllers;

use App\Models\CommunityComment;
use App\Models\CommunityLike;
use App\Models\CommunityPost;
use App\Models\LoungeMessage;
use App\Services\BadgeService;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class CommunityController extends Controller
{
    public function __construct(
        private readonly BadgeService $badges,
        private readonly NotificationService $notifications,
    ) {
    }

    public function index(Request $request)
    {
        $tab = (string) $request->query('tab', 'semua'); // semua | nimbrung | pertanyaan
        if (! in_array($tab, ['semua', 'nimbrung', 'pertanyaan'], true)) {
            $tab = 'semua';
        }

        $topic = (string) $request->query('topic', 'all');
        $q = trim((string) $request->query('q', ''));

        // If user clicked the Q&A tab directly, focus on question topics
        $effectiveTopic = $tab === 'pertanyaan' ? 'tanya' : $topic;

        $posts = CommunityPost::with(['user.badges', 'localBook', 'comments.user.badges', 'likes'])
            ->withCount(['comments', 'likes'])
            ->when(array_key_exists($effectiveTopic, CommunityPost::TOPICS), fn ($query) => $query->where('topic', $effectiveTopic))
            ->when($q !== '', function ($query) use ($q) {
                $escaped = str_replace(['%', '_'], ['\%', '\_'], $q);
                $query->where(function ($sub) use ($escaped) {
                    $sub->where('title', 'like', "%{$escaped}%")
                        ->orWhere('body', 'like', "%{$escaped}%")
                        ->orWhere('book_title', 'like', "%{$escaped}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $loungeMessages = LoungeMessage::with('user.badges')
            ->latest()
            ->limit($tab === 'nimbrung' ? 50 : 12)
            ->get()
            ->reverse()
            ->values();

        return view('community.index', [
            'tab' => $tab,
            'posts' => $posts,
            'loungeMessages' => $loungeMessages,
            'topic' => $effectiveTopic,
            'q' => $q,
            'topics' => CommunityPost::TOPICS,
            'unansweredCount' => CommunityPost::where('topic', 'tanya')->whereNull('best_comment_id')->count(),
            'prefillBook' => [
                'book_source' => $request->query('book_source'),
                'book_external_id' => $request->query('book_external_id'),
                'local_book_id' => $request->query('local_book_id'),
                'book_title' => $request->query('book_title'),
                'book_cover' => $request->query('book_cover'),
            ],
        ]);
    }

    /** Send a quick message to the open community lounge where everyone can chime in. */
    public function storeLounge(Request $request)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:1', 'max:600'],
        ], [
            'body.required' => 'Ketik pesan singkatmu dulu sebelum mengirim.',
        ]);

        LoungeMessage::create([
            'user_id' => $request->user()->id,
            'body' => trim($validated['body']),
        ]);

        $this->badges->syncFor($request->user());

        return back()->with('status', 'Pesanmu terkirim ke Ruang Nimbrung!');
    }

    public function destroyLounge(Request $request, LoungeMessage $message)
    {
        $user = $request->user();
        abort_unless($user->is_admin || $message->user_id === $user->id, 403, 'Kamu tidak berhak menghapus pesan ini.');

        $message->delete();

        return back()->with('status', 'Pesan di Ruang Nimbrung dihapus.');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'topic' => ['required', 'in:diskusi,rekomendasi,tanya,kutipan'],
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'body' => ['required', 'string', 'min:5', 'max:3000'],
            'is_spoiler' => ['nullable', 'boolean'],
            'book_source' => ['nullable', 'in:google_books,gutendex,archive,wikisource,local'],
            'book_external_id' => ['nullable', 'string', 'max:255'],
            'local_book_id' => ['nullable', 'integer', 'exists:local_books,id'],
            'book_title' => ['nullable', 'string', 'max:255'],
            'book_cover' => ['nullable', 'url:http,https', 'max:500'],
        ]);

        $post = CommunityPost::create([
            'user_id' => $request->user()->id,
            'topic' => $validated['topic'],
            'title' => $validated['title'],
            'body' => $validated['body'],
            'is_spoiler' => $request->boolean('is_spoiler'),
            'book_source' => $validated['book_source'] ?? null,
            'book_external_id' => $validated['book_external_id'] ?? null,
            'local_book_id' => $validated['local_book_id'] ?? null,
            'book_title' => $validated['book_title'] ?? null,
            'book_cover' => $validated['book_cover'] ?? null,
        ]);

        $this->badges->syncFor($request->user());

        $redirectParams = $post->isQuestion() ? ['tab' => 'pertanyaan'] : [];

        return redirect()
            ->route('community.index', $redirectParams)
            ->with('status', $post->isQuestion()
                ? 'Pertanyaanmu berhasil diterbitkan! Tunggu jawaban dari teman pembaca lainnya.'
                : 'Topik diskusimu sudah terbit di Komunitas!');
    }

    public function destroy(Request $request, CommunityPost $post)
    {
        $user = $request->user();
        abort_unless($user->is_admin || $post->user_id === $user->id, 403, 'Kamu tidak berhak menghapus postingan ini.');

        $post->delete();

        return back()->with('status', 'Postingan komunitas dihapus.');
    }

    public function storeComment(Request $request, CommunityPost $post)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:1500'],
            'is_spoiler' => ['nullable', 'boolean'],
        ]);

        $post->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'is_spoiler' => $request->boolean('is_spoiler'),
        ]);

        $this->badges->syncFor($request->user());

        if ($post->user_id !== $request->user()->id && $post->user) {
            $this->notifications->notify(
                $post->user,
                'community_reply',
                $request->user()->name.($post->isQuestion() ? ' menjawab pertanyaanmu' : ' membalas diskusimu'),
                'Di "'.$post->title.'": '.mb_substr($validated['body'], 0, 100),
                route('community.index', $post->isQuestion() ? ['tab' => 'pertanyaan'] : []).'#post-'.$post->id
            );
        }

        return back()->with('status', $post->isQuestion() ? 'Jawabanmu ditambahkan.' : 'Balasanmu ditambahkan.');
    }

    /** Question author (or Admin) marks a reply as the Best Answer / Solution. */
    public function markBestAnswer(Request $request, CommunityPost $post, CommunityComment $comment)
    {
        $user = $request->user();
        abort_unless($post->isQuestion(), 422, 'Hanya topik Pertanyaan (Q&A) yang bisa memiliki jawaban terbaik.');
        abort_unless($comment->community_post_id === $post->id, 422, 'Balasan tidak cocok dengan pertanyaan ini.');
        abort_unless($user->is_admin || $post->user_id === $user->id, 403, 'Hanya penanya atau Admin yang bisa memilih jawaban terbaik.');

        $isUnmarking = $post->best_comment_id === $comment->id;
        $post->update(['best_comment_id' => $isUnmarking ? null : $comment->id]);

        if (! $isUnmarking && $comment->user && $comment->user_id !== $user->id) {
            $this->notifications->notify(
                $comment->user,
                'best_answer',
                'Jawabanmu dipilih sebagai Jawaban Terbaik!',
                $user->name.' menandai balasanmu sebagai jawaban terbaik pada pertanyaan "'.$post->title.'".',
                route('community.index', ['tab' => 'pertanyaan']).'#post-'.$post->id
            );
        }

        return back()->with('status', $isUnmarking
            ? 'Tanda jawaban terbaik dilepas.'
            : 'Jawaban terbaik dipilih! Pertanyaan sekarang berstatus Terjawab.');
    }

    public function destroyComment(Request $request, CommunityComment $comment)
    {
        $user = $request->user();
        abort_unless($user->is_admin || $comment->user_id === $user->id, 403, 'Kamu tidak berhak menghapus balasan ini.');

        $comment->delete();

        return back()->with('status', 'Balasan dihapus.');
    }

    public function toggleLike(Request $request, CommunityPost $post)
    {
        $user = $request->user();

        $existing = CommunityLike::where('community_post_id', $post->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            CommunityLike::create([
                'community_post_id' => $post->id,
                'user_id' => $user->id,
            ]);
            $liked = true;

            if ($post->user_id !== $user->id && $post->user) {
                $this->notifications->notify(
                    $post->user,
                    'community_like',
                    $user->name.' menyukai postinganmu',
                    'Topik: "'.$post->title.'"',
                    route('community.index').'#post-'.$post->id
                );
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'liked' => $liked,
                'count' => $post->likes()->count(),
            ]);
        }

        return back();
    }
}

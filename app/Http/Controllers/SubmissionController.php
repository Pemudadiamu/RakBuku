<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LocalBook;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubmissionController extends Controller
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /** List the logged-in member's own book contributions and their moderation status. */
    public function index(Request $request)
    {
        $submissions = $request->user()
            ->localBooks()
            ->with('category')
            ->latest()
            ->paginate(12);

        return view('submissions.index', [
            'submissions' => $submissions,
        ]);
    }

    /** Form to upload a new work OR contribute a readable file for an empty external book. */
    public function create(Request $request)
    {
        return view('submissions.create', [
            'categories' => Category::orderBy('name')->get(),
            'prefill' => [
                'external_source' => $request->query('external_source'),
                'external_id' => $request->query('external_id'),
                'title' => $request->query('title'),
                'authors' => $request->query('authors'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'authors' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'language' => ['nullable', 'string', 'max:10'],
            'published_at' => ['nullable', 'date'],
            'cover' => ['nullable', 'image', 'max:2048'],
            'file' => ['required', 'file', 'mimes:txt,pdf', 'max:20480'],
            'rights_confirmed' => ['accepted'],
            'external_source' => ['nullable', 'in:google_books,gutendex,archive,wikisource'],
            'external_id' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required' => 'Berkas buku (.txt atau .pdf) wajib diunggah.',
            'file.mimes' => 'Format berkas yang didukung untuk dibaca di web adalah .txt atau .pdf.',
            'rights_confirmed.accepted' => 'Kamu wajib menyatakan bahwa berkas ini bebas hak cipta atau milikmu sendiri.',
        ]);

        $coverPath = $request->hasFile('cover')
            ? $request->file('cover')->store('covers', 'public')
            : null;

        $file = $request->file('file');
        $filePath = $file->store('books', 'local');
        $format = strtolower($file->getClientOriginalExtension());

        $authors = collect(explode(',', $validated['authors']))
            ->map(fn ($a) => trim($a))
            ->filter()
            ->values()
            ->all();

        $book = LocalBook::create([
            'category_id' => $validated['category_id'] ?? null,
            'title' => $validated['title'],
            'authors' => $authors,
            'description' => $validated['description'] ?? null,
            'language' => $validated['language'] ?: 'id',
            'published_at' => $validated['published_at'] ?? null,
            'cover_path' => $coverPath,
            'file_path' => $filePath,
            'reading_format' => $format,
            'is_published' => false,
            'submission_status' => 'pending',
            'external_source' => $validated['external_source'] ?? null,
            'external_id' => $validated['external_id'] ?? null,
            'rights_confirmed_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        $this->notifications->notifyAdmins(
            'submission_pending',
            'Kiriman buku baru menunggu validasi',
            $request->user()->name.' mengunggah "'.$book->title.'" untuk ditinjau.',
            route('admin.submissions.index')
        );

        return redirect()
            ->route('submissions.index')
            ->with('status', 'Karyamu berhasil dikirim! Statusnya saat ini Menunggu Validasi Admin.');
    }

    public function destroy(Request $request, LocalBook $localBook)
    {
        abort_unless($localBook->created_by === $request->user()->id, 403, 'Ini bukan kirimanmu.');
        abort_if($localBook->submission_status === 'approved', 403, 'Buku yang sudah terbit hanya bisa dihapus oleh Admin.');

        if ($localBook->cover_path) {
            Storage::disk('public')->delete($localBook->cover_path);
        }
        if ($localBook->file_path) {
            Storage::disk('local')->delete($localBook->file_path);
        }

        $localBook->delete();

        return back()->with('status', 'Kiriman dibatalkan dan dihapus.');
    }
}

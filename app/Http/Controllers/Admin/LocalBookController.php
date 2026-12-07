<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\LocalBook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LocalBookController extends Controller
{
    public function index()
    {
        return view('admin.books.index', [
            'books' => LocalBook::with('category')->latest()->paginate(10),
        ]);
    }

    public function create()
    {
        return view('admin.books.form', [
            'book' => new LocalBook(['is_published' => false]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $files = $this->storeFiles($request);

        LocalBook::create([
            ...$validated,
            ...$files,
            'created_by' => $request->user()->id,
            'rights_confirmed_at' => $request->boolean('rights_confirmed') && ! empty($files['file_path']) ? now() : null,
        ]);

        return redirect()->route('admin.books.index')->with('status', 'Buku lokal ditambahkan.');
    }

    public function edit(LocalBook $book)
    {
        return view('admin.books.form', [
            'book' => $book,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, LocalBook $book)
    {
        $validated = $this->validated($request, $book->id);
        $files = $this->storeFiles($request, $book);

        $rightsConfirmed = $request->boolean('rights_confirmed') && ! empty($book->file_path ?? $files['file_path'] ?? null);

        $book->update([
            ...$validated,
            ...$files,
            'submission_status' => ! empty($validated['is_published']) ? 'approved' : $book->submission_status,
            'rights_confirmed_at' => $rightsConfirmed ? ($book->rights_confirmed_at ?? now()) : null,
        ]);

        return redirect()->route('admin.books.index')->with('status', 'Buku lokal diperbarui.');
    }

    public function destroy(LocalBook $book)
    {
        foreach (['cover_path' => 'public', 'file_path' => 'local'] as $field => $disk) {
            if ($book->{$field}) {
                Storage::disk($disk)->delete($book->{$field});
            }
        }

        $book->delete();

        return redirect()->route('admin.books.index')->with('status', 'Buku lokal dihapus.');
    }

    /** Stream a private book file to users. */
    public function download(LocalBook $book)
    {
        abort_if(! $book->file_path, 404);
        abort_unless($book->is_published && $book->rights_confirmed_at, 403, 'File buku belum bisa dibagikan.');

        return Storage::disk('local')->download($book->file_path);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'authors' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'],
            'language' => ['nullable', 'string', 'max:10'],
            'published_at' => ['nullable', 'date'],
            'reading_format' => ['nullable', Rule::in(['txt', 'pdf', 'epub'])],
            'is_published' => ['boolean'],
            'rights_confirmed' => ['boolean'],
            'cover' => ['nullable', 'image', 'max:2048'],
            'file' => ['nullable', 'file', 'max:20480'],
        ]);

        // Authors come in as a comma-separated string; store as JSON array.
        $validated['authors'] = collect(explode(',', (string) $validated['authors']))
            ->map(fn ($a) => trim($a))
            ->filter()
            ->values()
            ->all();

        return $validated;
    }

    private function storeFiles(Request $request, ?LocalBook $book = null): array
    {
        $stored = [];

        if ($request->hasFile('cover')) {
            if ($book?->cover_path) {
                Storage::disk('public')->delete($book->cover_path);
            }
            $stored['cover_path'] = $request->file('cover')->store('covers', 'public');
        }

        if ($request->hasFile('file')) {
            if ($book?->file_path) {
                Storage::disk('local')->delete($book->file_path);
            }
            $stored['file_path'] = $request->file('file')->store('books', 'local'); // private disk
            $stored['reading_format'] = strtolower($request->file('file')->getClientOriginalExtension());
        }

        return $stored;
    }
}

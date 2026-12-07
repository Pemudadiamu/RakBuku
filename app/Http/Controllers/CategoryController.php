<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LocalBook;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(private readonly BookCatalogService $catalog)
    {
    }

    public function show(Category $category, Request $request)
    {
        $books = LocalBook::publiclyVisible()
            ->with('creator')
            ->where('category_id', $category->id)
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.str_replace('%', '\%', $request->string('q')).'%'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $externalBooks = $this->catalog->forCategory($category, 10);

        return view('categories.show', [
            'category' => $category,
            'books' => $books,
            'externalBooks' => $externalBooks,
        ]);
    }
}

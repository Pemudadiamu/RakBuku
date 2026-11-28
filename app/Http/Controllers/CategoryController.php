<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LocalBook;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function show(Category $category, Request $request)
    {
        $books = LocalBook::where('category_id', $category->id)
            ->where('is_published', true)
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.str_replace('%', '\%', $request->string('q')).'%'))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('categories.show', ['category' => $category, 'books' => $books]);
    }
}

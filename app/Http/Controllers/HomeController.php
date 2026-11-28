<?php

namespace App\Http\Controllers;

use App\Services\BookCatalogService;
use Illuminate\Contracts\Database\Eloquent\Builder;
use App\Models\LocalBook;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function __construct(private readonly BookCatalogService $catalog)
    {
    }

    public function index()
    {
        $continue = Auth::user()
            ? Auth::user()->readingHistories()->with('localBook')->latest('last_read_at')->limit(4)->get()
            : collect();

        $categories = \App\Models\Category::withCount(['localBooks' => function (Builder $q) {
            $q->where('is_published', true);
        }])->orderBy('name')->get();

        return view('home', [
            'readable' => $this->catalog->popularReadable(10),
            'curated' => $this->catalog->curated('fiction', 10),
            'continue' => $continue,
            'categories' => $categories,
            'localBooks' => LocalBook::where('is_published', true)->latest()->limit(4)->get(),
        ]);
    }
}

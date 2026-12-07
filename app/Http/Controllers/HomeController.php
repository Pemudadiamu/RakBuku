<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LocalBook;
use App\Services\BookCatalogService;
use Illuminate\Contracts\Database\Eloquent\Builder;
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

        $categories = Category::withCount(['localBooks' => function (Builder $q) {
            $q->where('is_published', true)->where('submission_status', 'approved');
        }])->orderBy('name')->get();

        return view('home', [
            'indonesianBooks' => $this->catalog->indonesianPicks(5),
            'readable' => $this->catalog->popularReadable(10),
            'curated' => $this->catalog->curated('fiction', 5),
            'continue' => $continue,
            'categories' => $categories,
            'localBooks' => LocalBook::publiclyVisible()->with(['category', 'creator'])->latest()->limit(6)->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use App\Models\ReadingHistory;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('library.index', [
            'continue' => $user->readingHistories()->with('localBook')->latest('last_read_at')->limit(4)->get(),
            'recentFavorites' => $user->favorites()->with('localBook')->latest()->limit(4)->get(),
        ]);
    }

    public function favorites(Request $request)
    {
        return view('library.favorites', [
            'favorites' => $request->user()->favorites()->with('localBook')->latest()->paginate(12),
        ]);
    }

    public function bookmarks(Request $request)
    {
        return view('library.bookmarks', [
            'bookmarks' => $request->user()->bookmarks()->with('localBook')->latest()->paginate(20),
        ]);
    }

    public function history(Request $request)
    {
        return view('library.history', [
            'history' => $request->user()->readingHistories()->with('localBook')->latest('last_read_at')->paginate(12),
        ]);
    }
}

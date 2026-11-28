<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocalBookController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\ReadingHistoryController;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/search', [BookController::class, 'search'])->name('books.search');
Route::get('/books/local/{localBook:slug}', [BookController::class, 'showLocal'])->name('books.local.show');
Route::get('/books/{source}/{id}', [BookController::class, 'show'])->name('books.external.show')
    ->whereIn('source', ['google_books', 'gutendex']);
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

// ---------- Auth ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---------- Reader (public for readable public-domain books) ----------
Route::get('/read/google_books/{id}', [ReaderController::class, 'google'])->name('reader.google');
Route::get('/read/gutendex/{id}', [ReaderController::class, 'gutendex'])->name('reader.gutendex');
Route::get('/read/local/{book}', [ReaderController::class, 'local'])
    ->whereNumber('book')->name('reader.local');

// ---------- Authenticated: personal library ----------
Route::middleware('auth')->group(function () {
    Route::get('/my-library', [LibraryController::class, 'index'])->name('library.index');
    Route::get('/favorites', [LibraryController::class, 'favorites'])->name('favorites.index');
    Route::post('/favorites', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{favorite}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

    Route::get('/reading-history', [LibraryController::class, 'history'])->name('history.index');
    Route::post('/reading-progress', [ReadingHistoryController::class, 'store'])->name('history.store');

    Route::post('/bookmarks', [BookmarkController::class, 'store'])->name('bookmarks.store');
    Route::delete('/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');
    Route::get('/my-library/bookmarks', [LibraryController::class, 'bookmarks'])->name('bookmarks.index');

    Route::middleware('auth')->get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::middleware('auth')->put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
});

// ---------- Admin ----------
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::resource('books', LocalBookController::class)->except(['show']);
    Route::get('books/{book}/file', [LocalBookController::class, 'download'])->name('books.file');
});


<?php

use App\Http\Controllers\Admin\BadgeController as AdminBadgeController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LocalBookController;
use App\Http\Controllers\Admin\SubmissionController as AdminSubmissionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\BookReviewController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReaderController;
use App\Http\Controllers\ReadingHistoryController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

// ---------- Public ----------
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::get('/books/search', [BookController::class, 'search'])->name('books.search');
Route::get('/books/local/{localBook:slug}', [BookController::class, 'showLocal'])->name('books.local.show');
Route::get('/books/local/{localBook}/download', [BookController::class, 'downloadLocal'])
    ->whereNumber('localBook')->name('books.local.download');
Route::get('/books/{source}/{id}', [BookController::class, 'show'])->name('books.external.show')
    ->whereIn('source', ['google_books', 'gutendex', 'archive', 'wikisource']);
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');

// ---------- Community Feed (public view, auth to interact) ----------
Route::get('/community', [CommunityController::class, 'index'])->name('community.index');

// ---------- Auth ----------
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---------- Reader (public for readable books) ----------
Route::get('/read/google_books/{id}', [ReaderController::class, 'google'])->name('reader.google');
Route::get('/read/gutendex/{id}', [ReaderController::class, 'gutendex'])->name('reader.gutendex');
Route::get('/read/archive/{id}', [ReaderController::class, 'archive'])->name('reader.archive');
Route::get('/read/wikisource/{id}', [ReaderController::class, 'wikisource'])->name('reader.wikisource');
Route::get('/read/local/{book}', [ReaderController::class, 'local'])
    ->whereNumber('book')->name('reader.local');
Route::get('/read/local/{book}/stream', [ReaderController::class, 'streamLocalPdf'])
    ->whereNumber('book')->name('reader.local.stream');
Route::post('/reader/translate', [ReaderController::class, 'translate'])
    ->middleware('throttle:30,1')->name('reader.translate');

// ---------- Authenticated: personal library, submissions, community & notifications ----------
Route::middleware('auth')->group(function () {
    Route::get('/my-library', [LibraryController::class, 'index'])->name('library.index');
    Route::post('/my-library/featured-badge', [LibraryController::class, 'setFeaturedBadge'])->name('badges.feature');

    Route::get('/favorites', [LibraryController::class, 'favorites'])->name('favorites.index');
    Route::post('/favorites', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{favorite}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');

    Route::get('/reading-history', [LibraryController::class, 'history'])->name('history.index');
    Route::post('/reading-progress', [ReadingHistoryController::class, 'store'])->name('history.store');

    Route::post('/bookmarks', [BookmarkController::class, 'store'])->name('bookmarks.store');
    Route::delete('/bookmarks/{bookmark}', [BookmarkController::class, 'destroy'])->name('bookmarks.destroy');
    Route::get('/my-library/bookmarks', [LibraryController::class, 'bookmarks'])->name('bookmarks.index');

    // Member book contributions (require Admin validation before publishing)
    Route::get('/my-library/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('/my-library/submissions/create', [SubmissionController::class, 'create'])->name('submissions.create');
    Route::post('/my-library/submissions', [SubmissionController::class, 'store'])->name('submissions.store');
    Route::delete('/my-library/submissions/{localBook}', [SubmissionController::class, 'destroy'])
        ->whereNumber('localBook')->name('submissions.destroy');

    // Community interactions (Open Lounge + Forum/Q&A)
    Route::post('/community/lounge', [CommunityController::class, 'storeLounge'])->name('community.lounge.store');
    Route::delete('/community/lounge/{message}', [CommunityController::class, 'destroyLounge'])
        ->whereNumber('message')->name('community.lounge.destroy');
    Route::post('/community', [CommunityController::class, 'store'])->name('community.store');
    Route::delete('/community/{post}', [CommunityController::class, 'destroy'])->name('community.destroy');
    Route::post('/community/{post}/comments', [CommunityController::class, 'storeComment'])->name('community.comments.store');
    Route::post('/community/{post}/best-answer/{comment}', [CommunityController::class, 'markBestAnswer'])
        ->whereNumber(['post', 'comment'])->name('community.bestAnswer');
    Route::delete('/community/comments/{comment}', [CommunityController::class, 'destroyComment'])->name('community.comments.destroy');
    Route::post('/community/{post}/like', [CommunityController::class, 'toggleLike'])->name('community.like');

    // Book ratings & reviews
    Route::post('/reviews', [BookReviewController::class, 'store'])->name('reviews.store');
    Route::delete('/reviews/{review}', [BookReviewController::class, 'destroy'])->name('reviews.destroy');

    // In-app notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

// ---------- Admin ----------
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('categories', AdminCategoryController::class)->except(['show']);
    Route::resource('books', LocalBookController::class)->except(['show']);
    Route::get('books/{book}/file', [LocalBookController::class, 'download'])->name('books.file');

    // Moderation queue for member book submissions
    Route::get('submissions', [AdminSubmissionController::class, 'index'])->name('submissions.index');
    Route::post('submissions/{localBook}/approve', [AdminSubmissionController::class, 'approve'])
        ->whereNumber('localBook')->name('submissions.approve');
    Route::post('submissions/{localBook}/reject', [AdminSubmissionController::class, 'reject'])
        ->whereNumber('localBook')->name('submissions.reject');

    // Special badge management (grant/revoke exclusive badges)
    Route::get('badges', [AdminBadgeController::class, 'index'])->name('badges.index');
    Route::post('badges/grant', [AdminBadgeController::class, 'grant'])->name('badges.grant');
    Route::post('badges/revoke', [AdminBadgeController::class, 'revoke'])->name('badges.revoke');
});


<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommentAdminController;


// Home page
Route::get('/', function () {
    return redirect('/login');
});


// Register
Route::get('/register', [AuthController::class, 'showRegister']);
Route::post('/register', [AuthController::class, 'register']);


// Login
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);


// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth');


// Dashboard
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware('auth');


// All logged-in users
Route::middleware('auth')->group(function () {

    // View all posts
    Route::get('/posts', [PostController::class, 'index'])
        ->name('posts.index');

    // AJAX search
    Route::get('/posts/search', [PostController::class, 'search'])
        ->name('posts.search');


    // Authors and admins can manage posts
    Route::middleware('role:author,admin')->group(function () {

        Route::resource('posts', PostController::class)
            ->except(['index', 'show']);

    });


    // View one post
    Route::get('/posts/{post}', [PostController::class, 'show'])
        ->name('posts.show');

    // Submit comments
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
        ->name('comments.store');


    // Only admins can manage categories, tags, and comments
    Route::middleware('role:admin')->group(function () {

        // Categories CRUD
        Route::resource('categories', CategoryController::class);

        // Tags CRUD
        Route::resource('tags', TagController::class);

        // View all comments
        Route::get('/admin/comments', [CommentAdminController::class, 'index'])
            ->name('admin.comments.index');

        // Approve comments
        Route::patch('/admin/comments/{comment}/approve', [CommentAdminController::class, 'approve'])
            ->name('admin.comments.approve');

        // Delete comments
        Route::delete('/admin/comments/{comment}', [CommentAdminController::class, 'destroy'])
            ->name('admin.comments.destroy');

    });

});

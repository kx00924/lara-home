<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\DesignRequestController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/designs', [DesignController::class, 'index'])->name('designs.index');
Route::get('/designs/suggest', [DesignController::class, 'suggest'])->name('designs.suggest');
Route::get('/designs/{design:slug}', [DesignController::class, 'show'])->name('designs.show');
Route::get('/designs/{design:slug}/download', [DesignController::class, 'download'])->name('designs.download');
Route::post('/designs/{design:slug}/like', [DesignController::class, 'like'])->name('designs.like');
Route::post('/newsletter', fn () => back()->with('success', __('messages.newsletter.subscribed')))->name('newsletter');

Route::get('/theme/{theme}', function (string $theme) {
    abort_unless($theme === 'site' || in_array($theme, available_themes(), true), 404);
    $theme === 'site' ? session()->forget('theme') : session(['theme' => $theme]);

    return redirect()->to(url()->previous() ?: route('home'));
})->name('theme');

Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, SetLocale::LOCALES), 404);
    session(['locale' => $locale]);

    return back();
})->name('lang');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/designs/{design:slug}/checkout', [CheckoutController::class, 'start'])->name('checkout.start');
    Route::get('/checkout/success', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::get('/checkout/{order}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{order}/pay', [CheckoutController::class, 'demoPay'])->name('checkout.pay');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('/dashboard/profile', [DashboardController::class, 'updateProfile'])->name('dashboard.profile');

    // Custom design orders
    Route::get('/custom-orders/new', [DesignRequestController::class, 'create'])->name('requests.create');
    Route::post('/custom-orders', [DesignRequestController::class, 'store'])->name('requests.store');
    Route::get('/custom-orders/{designRequest}', [DesignRequestController::class, 'show'])->name('requests.show');
    Route::get('/custom-orders/{designRequest}/files/{file}', [DesignRequestController::class, 'file'])->name('requests.file');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::post('/designs/recompute-trending', [Admin\DesignController::class, 'recomputeTrending'])->name('designs.recompute');
    Route::post('/designs/bulk', [Admin\DesignController::class, 'bulk'])->name('designs.bulk');
    Route::post('/categories/bulk', [Admin\CategoryController::class, 'bulk'])->name('categories.bulk');
    Route::post('/room-types/bulk', [Admin\RoomTypeController::class, 'bulk'])->name('room-types.bulk');
    Route::post('/floor-plans/bulk', [Admin\FloorPlanController::class, 'bulk'])->name('floor-plans.bulk');
    Route::post('/labels/bulk', [Admin\LabelController::class, 'bulk'])->name('labels.bulk');
    Route::resource('floor-plans', Admin\FloorPlanController::class)->except(['show', 'create', 'edit'])->parameters(['floor-plans' => 'floorPlan']);
    Route::resource('labels', Admin\LabelController::class)->except(['show', 'create', 'edit']);
    Route::post('/orders/bulk', [Admin\OrderController::class, 'bulk'])->name('orders.bulk');
    Route::post('/users/bulk', [Admin\UserController::class, 'bulk'])->name('users.bulk');
    Route::patch('/designs/{design}/toggle', [Admin\DesignController::class, 'toggle'])->name('designs.toggle');
    Route::resource('designs', Admin\DesignController::class)->except('show');
    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create', 'edit']);
    Route::resource('room-types', Admin\RoomTypeController::class)->except(['show', 'create', 'edit'])->parameters(['room-types' => 'roomType']);
    Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
    Route::delete('/orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');
    Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::get('/themes', [Admin\ThemeController::class, 'index'])->name('themes.index');
    Route::post('/themes/{theme}/activate', [Admin\ThemeController::class, 'activate'])->name('themes.activate');
    Route::get('/settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    Route::post('/upload', Admin\UploadController::class)->name('upload');
    Route::post('/images/crop', Admin\ImageCropController::class)->name('images.crop');
    Route::post('/media/bulk', [Admin\MediaController::class, 'bulk'])->name('media.bulk');
    Route::post('/media/upload-file', [Admin\MediaController::class, 'uploadFile'])->name('media.upload-file');
    Route::patch('/media/{medium}/toggle', [Admin\MediaController::class, 'toggle'])->name('media.toggle');
    Route::resource('media', Admin\MediaController::class)->except('show');
    Route::resource('media-categories', Admin\MediaCategoryController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['media-categories' => 'mediaCategory']);
    Route::get('/requests', [Admin\RequestController::class, 'index'])->name('requests.index');
    Route::post('/requests/bulk', [Admin\RequestController::class, 'bulk'])->name('requests.bulk');
    Route::get('/requests/{designRequest}', [Admin\RequestController::class, 'show'])->name('requests.show');
    Route::put('/requests/{designRequest}', [Admin\RequestController::class, 'update'])->name('requests.update');
    Route::delete('/requests/{designRequest}', [Admin\RequestController::class, 'destroy'])->name('requests.destroy');
    Route::delete('/requests/{designRequest}/files/{file}', [Admin\RequestController::class, 'destroyFile'])->name('requests.files.destroy');
    Route::get('/request-options', [Admin\RequestOptionController::class, 'index'])->name('request-options.index');
    Route::post('/request-options/groups', [Admin\RequestOptionController::class, 'storeGroup'])->name('request-options.groups.store');
    Route::put('/request-options/groups/{group}', [Admin\RequestOptionController::class, 'updateGroup'])->name('request-options.groups.update');
    Route::delete('/request-options/groups/{group}', [Admin\RequestOptionController::class, 'destroyGroup'])->name('request-options.groups.destroy');
    Route::post('/request-options/groups/{group}/options', [Admin\RequestOptionController::class, 'storeOption'])->name('request-options.options.store');
    Route::put('/request-options/options/{option}', [Admin\RequestOptionController::class, 'updateOption'])->name('request-options.options.update');
    Route::delete('/request-options/options/{option}', [Admin\RequestOptionController::class, 'destroyOption'])->name('request-options.options.destroy');
});

// Books and videos: /books, /videos, their detail pages, the protected file and checkout.
Route::get('/{type}', [MediaController::class, 'index'])->where('type', 'books|videos')->name('media.index');
Route::get('/{type}/{item:slug}', [MediaController::class, 'show'])->where('type', 'books|videos')->name('media.show');
Route::get('/{type}/{item:slug}/file', [MediaController::class, 'file'])->where('type', 'books|videos')->name('media.file');
Route::post('/{type}/{item:slug}/checkout', [CheckoutController::class, 'startMedia'])->middleware('auth')->where('type', 'books|videos')->name('checkout.media');

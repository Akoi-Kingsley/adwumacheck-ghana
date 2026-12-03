<?php

use App\Http\Controllers\AdminVettingController;
use App\Http\Controllers\ArtisanWalletController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerAddressController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\FavoriteArtisanController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\SecureFileController;
use App\Http\Controllers\ServiceJobController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public-first Verified Artisan Directory (supports live fetch partial & corridor fallback)
Route::get('/', [DirectoryController::class, 'index'])->name('home');

// English / Twi UI Language Toggle
Route::post('/locale/{lang}', function (Request $request, string $lang) {
    if (in_array($lang, ['en', 'tw'], true)) {
        $request->session()->put('adwuma_locale', $lang);
    }

    return back();
})->name('locale.switch');

// Paystack Payment Webhook (HMAC-SHA512 verified, CSRF-exempt) & Redirect Callback
Route::post('/webhooks/paystack', [PaystackWebhookController::class, 'handle'])->name('webhooks.paystack');
Route::get('/payments/paystack/callback', [BookingController::class, 'paystackCallback'])->name('payments.paystack.callback');

// Guest-Accessible Quick-Book & Escrow Lock (also works for authenticated customers)
Route::get('/book/{artisan}', [BookingController::class, 'create'])->name('book.create');
Route::post('/book/{artisan}', [BookingController::class, 'store'])
    ->middleware('throttle:booking-actions')
    ->name('book.store');

// Guest Authentication Routes (rate limited)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:auth-attempts')
        ->name('login.store');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:auth-attempts')
        ->name('register.store');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
        ->middleware('throttle:auth-attempts')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])
        ->middleware('throttle:auth-attempts')
        ->name('password.update');
});

// Authenticated Customer, Artisan & Admin Routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Favorite Artisans Shortlist
    Route::post('/favorites/{artisanProfile}/toggle', [FavoriteArtisanController::class, 'toggle'])->name('favorites.toggle');

    // Saved Customer Addresses
    Route::get('/addresses', [CustomerAddressController::class, 'index'])->name('addresses.index');
    Route::post('/addresses', [CustomerAddressController::class, 'store'])->name('addresses.store');
    Route::delete('/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('addresses.destroy');

    // Artisan MoMo Payout Wallet & Availability Toggle
    Route::get('/wallet', [ArtisanWalletController::class, 'show'])->name('wallet.show');
    Route::post('/wallet', [ArtisanWalletController::class, 'update'])->name('wallet.update');
    Route::post('/artisan/availability', [ServiceJobController::class, 'toggleAvailability'])->name('artisan.availability.toggle');

    // Service Jobs Tracking, Proof Photos, Voice Notes, Change Orders, Warranty & Receipts
    Route::get('/jobs', [ServiceJobController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/{serviceJob}', [ServiceJobController::class, 'show'])->name('jobs.show');
    Route::get('/jobs/{serviceJob}/receipt', [ServiceJobController::class, 'receipt'])->name('jobs.receipt');
    Route::post('/jobs/{serviceJob}/quote', [ServiceJobController::class, 'submitQuote'])->name('jobs.quote.store');
    Route::post('/jobs/{serviceJob}/quote/accept', [ServiceJobController::class, 'acceptQuote'])->name('jobs.quote.accept');
    Route::post('/jobs/{serviceJob}/in-transit', [ServiceJobController::class, 'markInTransit'])->name('jobs.in-transit');
    Route::post('/jobs/{serviceJob}/verify-arrival', [ServiceJobController::class, 'verifyArrival'])
        ->middleware('throttle:arrival-pin')
        ->name('jobs.verify-arrival');
    Route::post('/jobs/{serviceJob}/proof', [ServiceJobController::class, 'uploadProof'])->name('jobs.proof.store');
    Route::get('/jobs/{serviceJob}/proof/{type}', [SecureFileController::class, 'showProof'])->name('jobs.proof.show');
    Route::get('/jobs/{serviceJob}/voice-note', [SecureFileController::class, 'showVoiceNote'])->name('jobs.voice-note.show');
    Route::post('/jobs/{serviceJob}/change-orders', [ServiceJobController::class, 'storeChangeOrder'])->name('jobs.change-orders.store');
    Route::post('/jobs/{serviceJob}/change-orders/{changeOrder}/approve', [ServiceJobController::class, 'approveChangeOrder'])->name('jobs.change-orders.approve');
    Route::post('/jobs/{serviceJob}/change-orders/{changeOrder}/reject', [ServiceJobController::class, 'rejectChangeOrder'])->name('jobs.change-orders.reject');
    Route::post('/jobs/{serviceJob}/complete', [ServiceJobController::class, 'complete'])
        ->middleware('throttle:finish-code')
        ->name('jobs.complete');
    Route::post('/jobs/{serviceJob}/review', [ServiceJobController::class, 'storeReview'])->name('jobs.review.store');
    Route::post('/jobs/{serviceJob}/warranty-claim', [ServiceJobController::class, 'claimWarranty'])->name('jobs.warranty.claim');
    Route::post('/jobs/{serviceJob}/cancel', [ServiceJobController::class, 'cancel'])->name('jobs.cancel');
    Route::post('/jobs/{serviceJob}/dispute', [ServiceJobController::class, 'dispute'])->name('jobs.dispute');

    // Admin Ghana Card Vetting, Escrow Audit Ledger & MoMo Payout Reconciliation
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', [AdminVettingController::class, 'index'])->name('index');
        Route::get('/escrow/export', [AdminVettingController::class, 'exportCsv'])->name('escrow.export');
        Route::post('/artisans/{artisanProfile}/approve', [AdminVettingController::class, 'approve'])->name('artisans.approve');
        Route::post('/artisans/{artisanProfile}/reject', [AdminVettingController::class, 'reject'])->name('artisans.reject');
        Route::post('/payouts/{workerPayout}/reconcile', [AdminVettingController::class, 'reconcilePayout'])->name('payouts.reconcile');
    });
});

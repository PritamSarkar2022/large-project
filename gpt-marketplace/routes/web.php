<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Worker\DashboardController as WorkerDashboardController;
use App\Http\Controllers\Advertiser\DashboardController as AdvertiserDashboardController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\PtcAdController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\GigController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\WithdrawalController;
use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorAuthController;
use App\Http\Controllers\VerificationController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/page/{slug}', [PageController::class, 'show'])->name('page.show');

// User profile (SEO-friendly)
Route::get('/@{username}', [ProfileController::class, 'show'])->name('profile.show');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| 2FA Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->prefix('2fa')->name('2fa.')->group(function () {
    Route::get('/verify', [TwoFactorAuthController::class, 'showVerifyForm'])->name('verify');
    Route::post('/verify', [TwoFactorAuthController::class, 'verify']);
    Route::get('/setup', [TwoFactorAuthController::class, 'showSetupForm'])->name('setup');
    Route::post('/setup', [TwoFactorAuthController::class, 'enable']);
    Route::post('/disable', [TwoFactorAuthController::class, 'disable'])->name('disable');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'check.account.status', 'track.ip'])->group(function () {
    
    // Dashboard redirect based on role
    Route::get('/dashboard', function () {
        if (auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff')) {
            return redirect()->route('admin.dashboard');
        } elseif (auth()->user()->hasRole('advertiser')) {
            return redirect()->route('advertiser.dashboard');
        } else {
            return redirect()->route('worker.dashboard');
        }
    })->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Worker Routes
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('worker')->name('worker.')->group(function () {
        Route::get('/dashboard', [WorkerDashboardController::class, 'index'])->name('dashboard');
        
        // PTC Ads
        Route::get('/ptc-ads', [PtcAdController::class, 'index'])->name('ptc-ads.index');
        Route::get('/ptc-ads/{ptcAd}', [PtcAdController::class, 'view'])->name('ptc-ads.view');
        Route::post('/ptc-ads/{ptcAd}/complete', [PtcAdController::class, 'complete'])->name('ptc-ads.complete');
        
        // Micro Jobs/Tasks
        Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
        Route::post('/tasks/{task}/accept', [TaskController::class, 'accept'])->name('tasks.accept');
        Route::post('/tasks/{task}/submit', [TaskController::class, 'submit'])->name('tasks.submit');
        Route::get('/my-submissions', [TaskController::class, 'mySubmissions'])->name('tasks.submissions');
        
        // Gigs (Seller)
        Route::resource('gigs', GigController::class);
        Route::post('/gigs/{gig}/images', [GigController::class, 'uploadImages'])->name('gigs.upload-images');
        
        // Affiliate
        Route::get('/affiliate', [AffiliateController::class, 'index'])->name('affiliate.index');
        Route::get('/affiliate/referrals', [AffiliateController::class, 'referrals'])->name('affiliate.referrals');
        Route::get('/affiliate/commissions', [AffiliateController::class, 'commissions'])->name('affiliate.commissions');
    });

    /*
    |--------------------------------------------------------------------------
    | Advertiser Routes
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('advertiser')->name('advertiser.')->group(function () {
        Route::get('/dashboard', [AdvertiserDashboardController::class, 'index'])->name('dashboard');
        
        // Campaigns
        Route::resource('campaigns', CampaignController::class);
        Route::post('/campaigns/{campaign}/fund', [CampaignController::class, 'fund'])->name('campaigns.fund');
        
        // Tasks
        Route::get('/tasks/manage', [TaskController::class, 'manageTasks'])->name('tasks.manage');
        Route::get('/tasks/{task}/submissions', [TaskController::class, 'submissions'])->name('tasks.submissions');
        Route::post('/submissions/{submission}/approve', [TaskController::class, 'approveSubmission'])->name('submissions.approve');
        Route::post('/submissions/{submission}/reject', [TaskController::class, 'rejectSubmission'])->name('submissions.reject');
        
        // Reviews
        Route::post('/submissions/{submission}/review', [TaskController::class, 'submitReview'])->name('submissions.review');
        
        // Wallet transfer
        Route::post('/wallet/transfer-to-ads', [WalletController::class, 'transferToAds'])->name('wallet.transfer-to-ads');
    });

    /*
    |--------------------------------------------------------------------------
    | Admin Routes
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('admin')->name('admin.')->middleware('role:admin|staff')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        
        // Users
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        Route::post('/users/{user}/freeze', [\App\Http\Controllers\Admin\UserController::class, 'freeze'])->name('users.freeze');
        Route::post('/users/{user}/unfreeze', [\App\Http\Controllers\Admin\UserController::class, 'unfreeze'])->name('users.unfreeze');
        Route::post('/users/{user}/balance', [\App\Http\Controllers\Admin\UserController::class, 'adjustBalance'])->name('users.balance');
        
        // Campaign Moderation
        Route::get('/campaigns/pending', [\App\Http\Controllers\Admin\CampaignController::class, 'pending'])->name('campaigns.pending');
        Route::post('/campaigns/{campaign}/approve', [\App\Http\Controllers\Admin\CampaignController::class, 'approve'])->name('campaigns.approve');
        Route::post('/campaigns/{campaign}/reject', [\App\Http\Controllers\Admin\CampaignController::class, 'reject'])->name('campaigns.reject');
        
        // Verifications
        Route::get('/verifications/pending', [VerificationController::class, 'pending'])->name('verifications.pending');
        Route::post('/verifications/{verification}/approve', [VerificationController::class, 'approve'])->name('verifications.approve');
        Route::post('/verifications/{verification}/reject', [VerificationController::class, 'reject'])->name('verifications.reject');
        
        // Withdrawals
        Route::get('/withdrawals/pending', [\App\Http\Controllers\Admin\WithdrawalController::class, 'pending'])->name('withdrawals.pending');
        Route::post('/withdrawals/{withdrawal}/approve', [\App\Http\Controllers\Admin\WithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [\App\Http\Controllers\Admin\WithdrawalController::class, 'reject'])->name('withdrawals.reject');
        
        // Deposits
        Route::get('/deposits', [\App\Http\Controllers\Admin\DepositController::class, 'index'])->name('deposits.index');
        
        // Settings
        Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
        
        // Cache Management
        Route::post('/cache/clear', [\App\Http\Controllers\Admin\CacheController::class, 'clear'])->name('cache.clear');
        
        // CMS
        Route::resource('blog-posts', \App\Http\Controllers\Admin\BlogPostController::class);
        Route::resource('pages', \App\Http\Controllers\Admin\PageController::class);
        
        // Offerwall Providers
        Route::resource('offerwall-providers', \App\Http\Controllers\Admin\OfferwallProviderController::class);
        
        // Chat Moderation
        Route::get('/chat/messages', [\App\Http\Controllers\Admin\ChatController::class, 'index'])->name('chat.index');
        Route::delete('/chat/messages/{message}', [\App\Http\Controllers\Admin\ChatController::class, 'destroy'])->name('chat.destroy');
        Route::post('/chat/users/{user}/mute', [\App\Http\Controllers\Admin\ChatController::class, 'mute'])->name('chat.mute');
        Route::post('/chat/users/{user}/ban', [\App\Http\Controllers\Admin\ChatController::class, 'ban'])->name('chat.ban');
        
        // Staff Management
        Route::get('/staff', [\App\Http\Controllers\Admin\StaffController::class, 'index'])->name('staff.index');
        Route::post('/staff/invite', [\App\Http\Controllers\Admin\StaffController::class, 'invite'])->name('staff.invite');
    });

    /*
    |--------------------------------------------------------------------------
    | Wallet & Payment Routes
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('wallet')->name('wallet.')->group(function () {
        Route::get('/', [WalletController::class, 'index'])->name('index');
        Route::get('/transactions', [WalletController::class, 'transactions'])->name('transactions');
        
        // Deposits
        Route::get('/deposit', [DepositController::class, 'index'])->name('deposit.index');
        Route::post('/deposit/crypto', [DepositController::class, 'crypto'])->name('deposit.crypto');
        Route::post('/deposit/bkash', [DepositController::class, 'bkash'])->name('deposit.bkash');
        Route::get('/deposit/callback/{method}', [DepositController::class, 'callback'])->name('deposit.callback');
        
        // Webhooks
        Route::post('/webhook/cryptomus', [DepositController::class, 'cryptomusWebhook'])->name('webhook.cryptomus');
        
        // Withdrawals
        Route::get('/withdraw', [WithdrawalController::class, 'create'])->name('withdraw.create');
        Route::post('/withdraw', [WithdrawalController::class, 'store'])->name('withdraw.store');
        Route::get('/withdraw/history', [WithdrawalController::class, 'history'])->name('withdraw.history');
    });

    /*
    |--------------------------------------------------------------------------
    | Support & Tickets
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('support')->name('support.')->group(function () {
        Route::resource('tickets', TicketController::class);
        Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    });

    /*
    |--------------------------------------------------------------------------
    | Community Chat (AJAX Polling)
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::get('/messages', [ChatController::class, 'getMessages'])->name('messages');
        Route::post('/messages', [ChatController::class, 'sendMessage'])->name('messages.send');
        Route::get('/online-users', [ChatController::class, 'onlineUsers'])->name('online-users');
    });

    /*
    |--------------------------------------------------------------------------
    | Profile Settings
    |--------------------------------------------------------------------------
    */
    
    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::put('/', [ProfileController::class, 'update'])->name('update');
        Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');
        Route::delete('/avatar', [ProfileController::class, 'deleteAvatar'])->name('avatar.delete');
    });
});

/*
|--------------------------------------------------------------------------
| Sitemap
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', [BlogController::class, 'sitemap'])->name('sitemap');

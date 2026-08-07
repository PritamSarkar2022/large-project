<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Process pending crypto deposits every 5 minutes
        $schedule->call(function () {
            Log::info('Processing pending crypto deposits...');
            
            $pendingDeposits = DB::table('deposits')
                ->where('status', 'pending')
                ->whereIn('method', ['btc', 'trx', 'eth'])
                ->where('created_at', '>', now()->subHours(24))
                ->get();

            foreach ($pendingDeposits as $deposit) {
                try {
                    $cryptoService = app(\App\Services\CryptoPaymentService::class);
                    $cryptoService->processDeposit(
                        \App\Models\Deposit::find($deposit->id)
                    );
                } catch (\Exception $e) {
                    Log::error('Failed to process deposit ' . $deposit->id . ': ' . $e->getMessage());
                }
            }
        })->everyFiveMinutes()->name('Process Crypto Deposits');

        // Release offerwall rewards after hold period (30 days) every hour
        $schedule->call(function () {
            Log::info('Releasing matured offerwall rewards...');
            
            $holdDays = config('app.offerwall_hold_days', 30);
            $maturedRewards = DB::table('offerwall_rewards')
                ->where('status', 'verified')
                ->where('created_at', '<=', now()->subDays($holdDays))
                ->get();

            foreach ($maturedRewards as $reward) {
                try {
                    DB::beginTransaction();
                    
                    // Credit user's earning wallet
                    $wallet = \App\Models\Wallet::firstOrCreate([
                        'user_id' => $reward->user_id,
                        'type' => 'earning',
                    ]);
                    
                    $wallet->credit(
                        $reward->amount,
                        'offerwall_reward',
                        "Offerwall reward released after {$holdDays} day hold",
                        \App\Models\OfferwallReward::class,
                        $reward->id
                    );
                    
                    // Update reward status
                    DB::table('offerwall_rewards')
                        ->where('id', $reward->id)
                        ->update([
                            'status' => 'credited',
                            'credited_at' => now(),
                        ]);
                    
                    DB::commit();
                    Log::info("Released offerwall reward #{$reward->id} for user {$reward->user_id}");
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('Failed to release reward ' . $reward->id . ': ' . $e->getMessage());
                }
            }
        })->hourly()->name('Release Offerwall Rewards');

        // Publish scheduled blog posts every minute
        $schedule->call(function () {
            Log::info('Publishing scheduled blog posts...');
            
            DB::table('blog_posts')
                ->where('status', 'scheduled')
                ->where('scheduled_for', '<=', now())
                ->update([
                    'status' => 'published',
                    'published_at' => now(),
                ]);
        })->everyMinute()->name('Publish Scheduled Blog Posts');

        // Generate sitemap daily at 2 AM
        $schedule->call(function () {
            Log::info('Generating sitemap...');
            
            // Generate sitemap XML
            $sitemap = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
            $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;
            
            // Homepage
            $sitemap .= '  <url>' . PHP_EOL;
            $sitemap .= '    <loc>' . config('app.url') . '</loc>' . PHP_EOL;
            $sitemap .= '    <lastmod>' . now()->toIso8601String() . '</lastmod>' . PHP_EOL;
            $sitemap .= '    <changefreq>daily</changefreq>' . PHP_EOL;
            $sitemap .= '    <priority>1.0</priority>' . PHP_EOL;
            $sitemap .= '  </url>' . PHP_EOL;
            
            // Blog posts
            $posts = DB::table('blog_posts')
                ->where('status', 'published')
                ->orderBy('published_at', 'desc')
                ->get();
            
            foreach ($posts as $post) {
                $sitemap .= '  <url>' . PHP_EOL;
                $sitemap .= '    <loc>' . config('app.url') . '/blog/' . $post->slug . '</loc>' . PHP_EOL;
                $sitemap .= '    <lastmod>' . $post->updated_at . '</lastmod>' . PHP_EOL;
                $sitemap .= '    <changefreq>monthly</changefreq>' . PHP_EOL;
                $sitemap .= '    <priority>0.8</priority>' . PHP_EOL;
                $sitemap .= '  </url>' . PHP_EOL;
            }
            
            // User profiles
            $users = DB::table('users')
                ->whereNotNull('username')
                ->where('is_frozen', false)
                ->get();
            
            foreach ($users as $user) {
                $sitemap .= '  <url>' . PHP_EOL;
                $sitemap .= '    <loc>' . config('app.url') . '/@' . $user->username . '</loc>' . PHP_EOL;
                $sitemap .= '    <lastmod>' . $user->updated_at . '</lastmod>' . PHP_EOL;
                $sitemap .= '    <changefreq>weekly</changefreq>' . PHP_EOL;
                $sitemap .= '    <priority>0.6</priority>' . PHP_EOL;
                $sitemap .= '  </url>' . PHP_EOL;
            }
            
            $sitemap .= '</urlset>';
            
            // Save sitemap to public folder
            file_put_contents(public_path('sitemap.xml'), $sitemap);
            
            Log::info('Sitemap generated successfully with ' . ($posts->count() + $users->count() + 1) . ' URLs');
        })->dailyAt('02:00')->name('Generate Sitemap');

        // Update quality scores weekly (Sunday at 3 AM)
        $schedule->call(function () {
            Log::info('Updating user quality scores...');
            
            $users = \App\Models\User::has('taskSubmissions')->get();
            
            foreach ($users as $user) {
                $user->calculateQualityScore();
            }
            
            Log::info('Quality scores updated for ' . $users->count() . ' users');
        })->weeklyOn(0, '3:00')->name('Update Quality Scores');

        // Clean old sessions daily
        $schedule->command('session:table')->dailyAt('03:00');
        
        // Clean old IP logs monthly (keep last 90 days)
        $schedule->call(function () {
            Log::info('Cleaning old IP logs...');
            
            $deleted = DB::table('ip_logs')
                ->where('created_at', '<', now()->subDays(90))
                ->delete();
            
            Log::info("Deleted {$deleted} old IP log entries");
        })->monthly()->name('Clean Old IP Logs');

        // Clear expired cache tags weekly
        $schedule->command('cache:prune-stale-tags')->weekly();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}

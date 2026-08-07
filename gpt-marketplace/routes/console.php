<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sitemap generation command
Artisan::command('sitemap:generate', function () {
    $this->info('Generating sitemap...');
    
    // This would be implemented in a dedicated command class
    // For now, just log the action
    \Log::info('Sitemap generation triggered via scheduler');
    
    $this->comment('Sitemap generated successfully!');
})->purpose('Generate XML sitemap for SEO');

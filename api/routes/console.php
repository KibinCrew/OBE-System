<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Paste into routes/console.php, then: php artisan obe:admin you@example.com
use App\Models\User;

Artisan::command('obe:admin {email}', function (string $email) {
    User::create(['name' => 'Admin', 'email' => $email, 'role' => 'admin', 'active' => true,
        'password' => $this->secret('Password (10+ characters)')]);
});

<?php

use App\Enums\Role;
use App\Models\Crop;
use App\Models\User;
use App\Services\CycleTick;
use Database\Seeders\BaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('app:seed-if-empty', function () {
    if (User::exists() || Crop::exists()) {
        return;
    }
    // Demo accounts share a simple password, so they are only ever made in demo mode.
    $this->call('db:seed', ['--class' => config('app.demo') ? DemoSeeder::class : BaseSeeder::class, '--force' => true]);
})->purpose('Load the starting data the first time the app starts');

Artisan::command('app:create-admin', function () {
    $data = ['name' => $this->ask('Name'), 'email' => Str::lower((string) $this->ask('Email')), 'password' => $this->secret('Password (8 or more characters)')];
    $check = Validator::make($data, ['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email', 'password' => 'required|string|min:8']);
    if ($check->fails()) {
        collect($check->errors()->all())->each(fn ($message) => $this->error($message));

        return 1;
    }
    $user = new User($data);
    $user->role = Role::Admin;
    $user->save();
    $this->info("Admin account created for {$data['email']}.");
})->purpose('Create an admin account');

Artisan::command('app:tick', function () {
    if (Schema::hasTable('activity_logs')) { // missing for a moment while the demo is being reset
        app(CycleTick::class)->run();
    }
})->purpose('Run every cut-off and settlement that is due');

Schedule::command('app:tick')->everyMinute()->withoutOverlapping(5);

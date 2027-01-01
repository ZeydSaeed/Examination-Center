<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    config([
        'platform.identity.local_auto_login' => $this->user->email,
        'platform.identity.require_second_factor' => false,
    ]);
});

it('opens the dashboard without the sign-in page on the local machine', function () {
    app()->instance('env', 'local');

    $this->get('/dashboard')->assertOk();
    $this->assertAuthenticatedAs($this->user);
    $this->get('/')->assertRedirect(route('dashboard'));
});

it('does nothing outside the local environment', function (string $environment) {
    app()->instance('env', $environment);

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
})->with(['production', 'staging', 'testing']);

it('does nothing for another machine', function () {
    app()->instance('env', 'local');

    $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])
        ->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('does nothing when it is not configured', function () {
    app()->instance('env', 'local');
    config(['platform.identity.local_auto_login' => null]);

    $this->get('/dashboard')->assertRedirect(route('login'));
});

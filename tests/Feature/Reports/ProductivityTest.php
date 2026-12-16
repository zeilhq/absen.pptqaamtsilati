<?php

use App\Models\TimeEntry;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function entryFor(User $user, int $productive = 300, int $idle = 60): TimeEntry
{
    return TimeEntry::factory()->create([
        'user_id' => $user->id,
        'date' => now()->toDateString(),
        'productive_minutes' => $productive,
        'idle_minutes' => $idle,
        'offline_minutes' => 0,
    ]);
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('reports.productivity'));

    $response->assertRedirect(route('login'));
});

test('admins see every person in the report', function () {
    $admin = User::factory()->admin()->create();
    $designer = User::factory()->create(['team' => 'Design']);

    entryFor($admin);
    entryFor($designer);

    $response = $this->actingAs($admin)->get(route('reports.productivity'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('reports/productivity')
        ->has('mostIdle', 2)
        ->has('teamHours', 2));
});

test('regular users only see their own numbers', function () {
    $designer = User::factory()->create(['team' => 'Design']);
    $engineer = User::factory()->create(['team' => 'Engineering']);

    entryFor($designer);
    entryFor($engineer);

    $response = $this->actingAs($designer)->get(route('reports.productivity'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->has('mostIdle', 1)
        ->where('mostIdle.0.name', $designer->name)
        ->has('teamHours', 1));
});

test('the team filter narrows the report', function () {
    $admin = User::factory()->admin()->create();
    $designer = User::factory()->create(['team' => 'Design']);
    $engineer = User::factory()->create(['team' => 'Engineering']);

    entryFor($admin);
    entryFor($designer);
    entryFor($engineer);

    $response = $this->actingAs($admin)->get(
        route('reports.productivity', ['team' => 'Design']),
    );

    $response->assertInertia(fn (Assert $page) => $page
        ->where('team', 'Design')
        ->has('mostIdle', 1)
        ->has('teamHours', 1));
});

test('the range filter changes the label', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(
        route('reports.productivity', ['range' => 'last_90_days']),
    );

    $response->assertInertia(fn (Assert $page) => $page
        ->where('range.key', 'last_90_days')
        ->where('range.label', 'Last 90 days'));
});

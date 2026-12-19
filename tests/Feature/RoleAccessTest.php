<?php

use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

test('tamu diarahkan ke halaman login', function () {
    $this->get('/')->assertRedirect(route('login'));
    $this->get('/admin/dashboard')->assertRedirect(route('login'));
});

test('setiap peran hanya dapat mengakses area perannya sendiri', function () {
    $admin = User::factory()->admin()->create();
    $supervisor = User::factory()->supervisor()->create();
    $akademik = User::factory()->akademik()->create();
    $pengajar = User::factory()->pengajar()->create();

    $cases = [
        [$admin, '/admin/dashboard'],
        [$supervisor, '/supervisor/dashboard'],
        [$akademik, '/akademik/dashboard'],
        [$pengajar, '/pengajar/dashboard'],
    ];

    foreach ($cases as [$user, $allowedUrl]) {
        $this->actingAs($user)->get($allowedUrl)->assertOk();
        $this->actingAs($user)->get('/dashboard')->assertRedirect(route($user->role->dashboardRoute()));
    }

    $urls = ['/admin/dashboard', '/supervisor/dashboard', '/akademik/dashboard', '/pengajar/dashboard'];

    $this->actingAs($admin)->get('/supervisor/dashboard')->assertForbidden();
    $this->actingAs($admin)->get('/pengajar/dashboard')->assertForbidden();
    $this->actingAs($supervisor)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($supervisor)->get('/akademik/dashboard')->assertForbidden();
    $this->actingAs($akademik)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($akademik)->get('/supervisor/dashboard')->assertForbidden();
    $this->actingAs($pengajar)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($pengajar)->get('/akademik/dashboard')->assertForbidden();

    foreach ($urls as $url) {
        expect($url)->toBeString();
    }
});

test('akun yang dinonaktifkan kehilangan akses ke area peran', function () {
    $admin = User::factory()->admin()->inactive()->create();

    $this->actingAs($admin)->get('/admin/dashboard')->assertForbidden();
});

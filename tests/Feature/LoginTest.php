<?php

use App\Models\User;

test('pengguna dapat login dengan email dan diarahkan ke dashboard sesuai peran', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@example.test',
        'password' => 'rahasia123',
    ]);

    $response = $this->post('/login', [
        'login' => 'admin@example.test',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
});

test('pengguna dapat login dengan username', function () {
    $pengajar = User::factory()->pengajar()->create([
        'username' => 'ustadz.satu',
        'password' => 'rahasia123',
    ]);

    $response = $this->post('/login', [
        'login' => 'ustadz.satu',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('pengajar.dashboard'));
    $this->assertAuthenticatedAs($pengajar);
});

test('password salah ditolak dengan pesan validasi', function () {
    User::factory()->supervisor()->create([
        'email' => 'supervisor@example.test',
        'password' => 'rahasia123',
    ]);

    $response = $this->from('/login')->post('/login', [
        'login' => 'supervisor@example.test',
        'password' => 'salah-total',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('akun nonaktif tidak dapat login meskipun password benar', function () {
    $user = User::factory()->akademik()->inactive()->create([
        'email' => 'nonaktif@example.test',
        'password' => 'rahasia123',
    ]);

    $response = $this->from('/login')->post('/login', [
        'login' => 'nonaktif@example.test',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('login');
    $this->assertGuest();
    expect($user->is_active)->toBeFalse();
});

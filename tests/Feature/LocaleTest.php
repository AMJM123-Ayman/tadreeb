<?php

use App\Models\User;

it('renders rtl for arabic users', function () {
    $user = User::factory()->create(['locale' => 'ar']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('lang="ar"', false);
});

it('renders ltr for english users', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('lang="en"', false);
});

it('shows the login page in arabic to guests', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});

it('lets a user switch to english', function () {
    $user = User::factory()->create(['locale' => 'ar']);

    $this->actingAs($user)
        ->post(route('locale.update'), ['locale' => 'en'])
        ->assertRedirect();

    expect($user->refresh()->locale)->toBe('en');
});

it('ignores a locale that is not supported', function () {
    $user = User::factory()->create(['locale' => 'ar']);

    $this->actingAs($user)
        ->post(route('locale.update'), ['locale' => 'fr'])
        ->assertSessionHasErrors('locale');

    expect($user->refresh()->locale)->toBe('ar');
});

<?php

use App\Models\User;

it('shows the sign-in page', function () {
    $this->get('/login')->assertOk()->assertSee('Sign in');
});

it('signs a user in and sends guests to sign in', function () {
    $f = faculty();

    $this->get('/facilities')->assertRedirect('/login');

    $this->post('/login', ['email' => $f->staff->email, 'password' => 'password'])
        ->assertRedirect('/facilities');

    $this->assertAuthenticatedAs($f->staff);
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'nope'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

<?php

use App\Models\User;

test('guest is redirected to login when accessing protected profile route', function () {
    $this->get(route('profile'))->assertRedirect(route('login'));
});

test('authenticated user is redirected away from login page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('login'))->assertRedirect();
});

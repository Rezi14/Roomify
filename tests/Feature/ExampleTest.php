<?php

it('redirects root to dashboard and renders dashboard successfully', function () {
    $this->get('/')->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertStatus(200);
});

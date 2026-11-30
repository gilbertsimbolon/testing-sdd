<?php

test('the root url redirects guests to the login page', function () {
    $this->get('/')->assertRedirect('/dashboard');

    $this->followingRedirects()->get('/')->assertOk()->assertSee('Lupa password?');
});

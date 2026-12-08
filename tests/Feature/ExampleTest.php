<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('Trash Hunters')
        ->assertSee('Caçamos')
        ->assertSee('href="/dashboard"', false)
        ->assertSee(route('login'), false);
});

<?php

use App\Models\User;

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response
        ->assertOk()
        ->assertSee('Trash Hunters')
        ->assertSee('Caçamos')
        ->assertSee('href="/dashboard"', false)
        ->assertSee(route('login'), false)
        ->assertSee('Entrar')
        ->assertSee(route('register'), false)
        ->assertSee('Cadastrar-se')
        ->assertDontSee('Meu Marketplace')
        ->assertDontSee('Explore por material')
        ->assertDontSee('Seu resíduo tem um destino melhor');
});

test('authenticated users can open login or registration from the welcome page', function () {
    $user = User::factory()->create();

    foreach (['login', 'register'] as $destination) {
        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('name="destination" value="'.$destination.'"', false);

        $this->post(route('auth.guest-destination'), [
            'destination' => $destination,
        ])->assertRedirect(route($destination));

        $this->assertGuest();
        $formResponse = $this->get(route($destination))->assertOk();

        if ($destination === 'register') {
            $formResponse->assertSee('Crie sua conta')
                ->assertSee('Tipo de conta')
                ->assertSee('Criar conta');
        }
    }
});

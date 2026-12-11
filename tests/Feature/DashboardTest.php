<?php

use App\Models\Categoria;
use App\Models\Coleta;
use App\Models\Post;
use App\Models\User;
use Carbon\WeekDay;
use Illuminate\Support\Facades\DB;

test('guests can browse marketplace listings but must log in to collect items', function () {
    $user = User::factory()->create();
    $post = Post::factory()->for($user)->create([
        'content' => 'Item público para reaproveitamento.',
        'post_type' => 'marketplace',
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee($post->content)
        ->assertSee('Entrar')
        ->assertSee('Entrar para coletar')
        ->assertDontSee('data-save-url=')
        ->assertDontSee('action="'.route('posts.store').'"', false);

    $this->post(route('posts.coletar', $post))
        ->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard with posts linked to their authors', function () {
    $user = User::factory()->create();
    $post = Post::factory()->for($user)->create([
        'content' => 'Material disponível para reaproveitamento.',
        'post_type' => 'marketplace',
    ]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertSee($post->content)
        ->assertSee($user->name)
        ->assertSee('Anunciar material')
        ->assertDontSee('Anunciar Venda')
        ->assertSee('Status: disponível')
        ->assertDontSee('disnível')
        ->assertSee('fa-regular fa-bookmark', false)
        ->assertSee('O que você está oferecendo?')
        ->assertSee('Categoria')
        ->assertSee('Onde está o item?')
        ->assertSee('Imagem do item')
        ->assertSee('Como será disponibilizado?')
        ->assertSee('Valor em reais');
});

test('marketplace uses the application sidebar and keeps the announcement action', function () {
    $user = User::factory()->create();
    Post::factory()->for($user)->marketplace()->paid()->create([
        'content' => 'Anúncio exibido no novo cartão compacto.',
        'price' => 100,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('marketplace-layout', false)
        ->assertSee('trash-sidebar', false)
        ->assertDontSee('marketplace-header-nav', false)
        ->assertSeeInOrder([
            'class="recovery-home-header"',
            'id="open-publish-panel"',
            'class="recovery-publish-panel"',
        ], false)
        ->assertSee('recovery-grid', false)
        ->assertSeeInOrder([
            'class="recovery-card-offer is-paid"',
            'R$ 100,00',
            'Anúncio exibido no novo cartão compacto.',
        ], false)
        ->assertSee('Status:', false)
        ->assertDontSee('recovery-availability', false)
        ->assertSee('Anúncio exibido no novo cartão compacto.')
        ->assertSee('R$ 100,00')
        ->assertDontSee('recovery-promo-banner', false)
        ->assertSee('data-open-publish-panel', false);
});

test('empty marketplace does not show a second announcement button', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Ainda não há resíduos publicados')
        ->assertSee('<button class="recovery-publish-button"', false)
        ->assertDontSee('<a class="recovery-publish-button" href="'.route('posts.create').'"', false);
});

test('dashboard groups marketplace listings into sales and donations or exchanges', function () {
    $user = User::factory()->create();
    $sale = Post::factory()->for($user)->marketplace()->paid()->create([
        'content' => 'Oferta agrupada na seção de vendas.',
    ]);
    $donation = Post::factory()->for($user)->marketplace()->create([
        'content' => 'Item agrupado na seção de doações e trocas.',
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder([
            'data-type-section="paid"',
            $sale->content,
            'data-type-section="free"',
            $donation->content,
        ], false)
        ->assertSee('Vendas')
        ->assertSee('Doações e trocas')
        ->assertDontSee('is-sale', false);
});

test('marketplace category filters use recycling colors and omit other', function () {
    $categoryColors = [
        'Eletrônico' => ['background' => '#f97316', 'text' => '#ffffff'],
        'Metal' => ['background' => '#facc15', 'text' => '#1f2937'],
        'Orgânico' => ['background' => '#8b4513', 'text' => '#ffffff'],
        'Papel' => ['background' => '#2563eb', 'text' => '#ffffff'],
        'Plástico' => ['background' => '#dc2626', 'text' => '#ffffff'],
        'Vidro' => ['background' => '#16a34a', 'text' => '#ffffff'],
    ];

    foreach ($categoryColors as $categoryName => $color) {
        $category = Categoria::factory()->create(['nome' => $categoryName]);
        $categoryColors[$categoryName]['id'] = $category->id;
    }

    $otherCategory = Categoria::factory()->create(['nome' => 'Outros']);
    $response = $this->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertSee('data-category-filter="all"', false)
        ->assertDontSee('data-category-filter="'.$otherCategory->id.'"', false);

    foreach ($categoryColors as $categoryName => $color) {
        $response->assertSeeInOrder([
            'data-category-filter="'.$color['id'].'"',
            'style="--filter-active-color: '.$color['background'].'; --filter-active-text: '.$color['text'].'"',
            $categoryName,
        ], false);
    }
});

test('sidebar groups navigation into sections and removes the create-post shortcut', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Navegação', 'Você', 'Descobrir', 'Comunidade'])
        ->assertSee('trash-main-header', false)
        ->assertSee('trash-main-brand', false)
        ->assertSee('trash-sidebar-menu-toggle', false)
        ->assertSee('data-flux-sidebar-toggle', false)
        ->assertDontSee('Criar post')
        ->assertDontSee(route('posts.index').'#criar-post', false);
});

test('guests can browse the public discovery areas without logging in', function () {
    $user = User::factory()->create();
    $feedPost = Post::factory()->for($user)->create([
        'content' => 'Publicação visível para visitantes.',
        'post_type' => 'feed',
    ]);

    $this->get(route('posts.index'))
        ->assertOk()
        ->assertSeeInOrder([
            'class="posts-explore-hero"',
            'Fique por dentro do',
            'mundo sustentável',
            'Eventos, notícias e ações de reciclagem da comunidade.',
            'class="new-post"',
        ], false)
        ->assertSee($feedPost->content);

    $this->get(route('collection-points.index'))
        ->assertOk()
        ->assertSee('Pontos de coleta perto de você');

    $this->get(route('jogo'))
        ->assertOk()
        ->assertSee('Trashinho tá com fome');
});

test('feed and marketplace posts stay in their own areas', function () {
    $user = User::factory()->create();
    $feedPost = Post::factory()->for($user)->create([
        'content' => 'Publicação exclusiva do feed.',
        'post_type' => 'feed',
    ]);
    $marketplacePost = Post::factory()->for($user)->create([
        'content' => 'Oferta exclusiva de venda.',
        'post_type' => 'marketplace',
        'price_type' => 'paid',
        'price' => 25,
    ]);

    $this->actingAs($user)
        ->get(route('posts.index'))
        ->assertOk()
        ->assertSee($feedPost->content)
        ->assertSee('Mídia')
        ->assertSee('Local')
        ->assertSee('Categoria')
        ->assertDontSee($marketplacePost->content)
        ->assertDontSee('Para doação')
        ->assertDontSee('Pede-se uma contribuição');

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($marketplacePost->content)
        ->assertDontSee($feedPost->content);
});

test('users can collect a free item from the dashboard and see it in their history', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();
    $firstPost = Post::factory()->for($firstUser)->create([
        'content' => 'Latas para reutilização.',
        'post_type' => 'marketplace',
        'price_type' => 'free',
    ]);
    $secondPost = Post::factory()->for($secondUser)->create([
        'content' => 'Garrafas de vidro para reutilização.',
        'post_type' => 'marketplace',
        'price_type' => 'paid',
        'price' => 20,
    ]);

    $firstUserDashboard = $this->actingAs($firstUser)
        ->get(route('dashboard'))
        ->assertOk();

    expect(substr_count($firstUserDashboard->getContent(), 'posts/'.$secondPost->id.'/coletar'))->toBe(1)
        ->and(substr_count($firstUserDashboard->getContent(), 'posts/'.$firstPost->id.'/coletar'))->toBe(0);

    $this->actingAs($firstUser)
        ->from(route('dashboard'))
        ->post(route('posts.coletar', $secondPost))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', 'Item coletado! Ele já aparece no seu histórico de coletas.');

    $coleta = Coleta::query()->where('post_id', $secondPost->id)->first();

    expect($coleta)->not->toBeNull()
        ->and($coleta->coletor_id)->toBe($firstUser->id)
        ->and($coleta->doador_id)->toBe($secondUser->id);

    $this->actingAs($firstUser)
        ->get(route('historico.coletas'))
        ->assertOk()
        ->assertSee('Garrafas de vidro para reutilização.');

    $secondUserDashboard = $this->actingAs($secondUser)
        ->get(route('dashboard'))
        ->assertOk();

    expect(substr_count($secondUserDashboard->getContent(), 'posts/'.$firstPost->id.'/coletar'))->toBe(1)
        ->and(substr_count($secondUserDashboard->getContent(), 'posts/'.$secondPost->id.'/coletar'))->toBe(0);
});

test('guests can visit the collection points page', function () {
    $this->get(route('collection-points.index'))
        ->assertOk()
        ->assertSee('Pontos de coleta perto de você')
        ->assertSee('Igarassu')
        ->assertSee('Ver no mapa');
});

test('users can save posts and view their saved post history', function () {
    $user = User::factory()->create();
    $author = User::factory()->create();
    $post = Post::factory()->for($author)->create([
        'content' => 'Post salvo para consultar depois.',
        'post_type' => 'marketplace',
    ]);

    $this->actingAs($user)
        ->postJson(route('posts.salvar', $post))
        ->assertOk()
        ->assertJson(['salvo' => true]);

    $this->assertDatabaseHas('post_salvos', [
        'user_id' => $user->id,
        'post_id' => $post->id,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('recovery-favorite is-saved')
        ->assertSee('fa-solid fa-bookmark', false)
        ->assertSeeInOrder([
            'class="recovery-card-media"',
            'class="recovery-favorite is-saved"',
            'class="recovery-card-body"',
        ], false)
        ->assertSee(route('posts.salvar', $post), false);

    $this->actingAs($user)
        ->get(route('posts.saved', ['tab' => 'marketplace']))
        ->assertOk()
        ->assertSee('Post salvo para consultar depois.')
        ->assertSee('Posts salvos')
        ->assertSee(route('dashboard').'#post-'.$post->id, false);

    $this->actingAs($user)
        ->from(route('posts.saved', ['tab' => 'marketplace']))
        ->post(route('posts.salvar', $post))
        ->assertRedirect(route('posts.saved', ['tab' => 'marketplace']));

    $this->assertDatabaseMissing('post_salvos', [
        'user_id' => $user->id,
        'post_id' => $post->id,
    ]);
});

test('liked feed posts are kept in the saved screen and can be removed', function () {
    $user = User::factory()->create();
    $author = User::factory()->create();
    $post = Post::factory()->for($author)->create([
        'content' => 'Post curtido que deve aparecer nos salvos.',
        'post_type' => 'feed',
    ]);

    $this->actingAs($user)
        ->postJson(route('posts.curtir', $post))
        ->assertOk()
        ->assertJson(['curtido' => true]);

    $this->assertDatabaseHas('post_curtidas', [
        'user_id' => $user->id,
        'post_id' => $post->id,
    ]);

    $this->actingAs($user)
        ->get(route('posts.saved', ['tab' => 'feed']))
        ->assertOk()
        ->assertSee('Post curtido que deve aparecer nos salvos.')
        ->assertSee(route('posts.curtir', $post), false);

    $this->actingAs($user)
        ->from(route('posts.saved', ['tab' => 'feed']))
        ->post(route('posts.curtir', $post))
        ->assertRedirect(route('posts.saved', ['tab' => 'feed']));

    $this->assertDatabaseMissing('post_curtidas', [
        'user_id' => $user->id,
        'post_id' => $post->id,
    ]);
});

test('saved posts are separated by type and grouped by saving date', function () {
    $this->travelTo(now()->startOfMonth()->addDays(19));

    $user = User::factory()->create();
    $feedPosts = [
        'feed_week' => Post::factory()->for($user)->create([
            'content' => 'Post do Feed salvo esta semana.',
            'post_type' => 'feed',
        ]),
        'feed_month' => Post::factory()->for($user)->create([
            'content' => 'Post do Feed salvo este mês.',
            'post_type' => 'feed',
        ]),
        'feed_older' => Post::factory()->for($user)->create([
            'content' => 'Post antigo do Feed salvo.',
            'post_type' => 'feed',
        ]),
    ];
    $marketplacePost = Post::factory()->for($user)->create([
        'content' => 'Item salvo no Marketplace.',
        'post_type' => 'marketplace',
    ]);
    $feedPosts['feed_week']->attachments()->create([
        'file_path' => 'posts/feed-thumb.jpg',
        'file_type' => 'image',
        'file_size' => 1024,
    ]);
    $marketplacePost->attachments()->create([
        'file_path' => 'posts/marketplace-preview.mp4',
        'file_type' => 'video',
        'file_size' => 2048,
    ]);

    $savedAtByPost = [
        $feedPosts['feed_week']->id => now()->startOfWeek(WeekDay::Monday->value),
        $feedPosts['feed_month']->id => now()->startOfMonth(),
        $feedPosts['feed_older']->id => now()->subMonth()->startOfMonth(),
        $marketplacePost->id => now(),
    ];

    foreach ($savedAtByPost as $postId => $savedAt) {
        $user->savedPosts()->attach($postId);
        DB::table('post_salvos')
            ->where('user_id', $user->id)
            ->where('post_id', $postId)
            ->update([
                'created_at' => $savedAt,
                'updated_at' => $savedAt,
            ]);
    }

    $this->actingAs($user)
        ->get(route('posts.saved', ['tab' => 'feed']))
        ->assertOk()
        ->assertSeeInOrder([
            'Esta semana',
            'Post do Feed salvo esta semana.',
            'Este mês',
            'Post do Feed salvo este mês.',
            'Anteriores',
            'Post antigo do Feed salvo.',
        ])
        ->assertSee('Todos os posts')
        ->assertSee('grid grid-cols-3 gap-3', false)
        ->assertSee('aspect-square overflow-hidden rounded-lg', false)
        ->assertSee(asset('storage/posts/feed-thumb.jpg'), false)
        ->assertDontSee('Item salvo no Marketplace.');

    $this->actingAs($user)
        ->get(route('posts.saved', ['tab' => 'marketplace']))
        ->assertOk()
        ->assertSee('Todos os itens')
        ->assertSee(asset('storage/posts/marketplace-preview.mp4'), false)
        ->assertSee('aria-label="Vídeo da publicação"', false)
        ->assertSee('Item salvo no Marketplace.')
        ->assertDontSee('Post do Feed salvo esta semana.')
        ->assertDontSee('Post do Feed salvo este mês.')
        ->assertDontSee('Post antigo do Feed salvo.');

    $this->actingAs($user)
        ->get(route('posts.saved', ['tab' => 'other']))
        ->assertNotFound();
});

test('privileged users can edit and delete any post while owners can edit and delete their own post or marketplace item', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $premium = User::factory()->create(['role' => 'premium']);
    $regular = User::factory()->create();
    $regularPost = Post::factory()->for($regular)->create(['content' => 'Post do usuário comum.']);
    $ownPost = Post::factory()->for($regular)->create(['content' => 'Post próprio.']);
    $adminPost = Post::factory()->for($admin)->create(['content' => 'Post do administrador.']);

    $this->actingAs($admin)
        ->get(route('posts.edit', $regularPost))
        ->assertOk();

    $this->actingAs($premium)
        ->put(route('posts.update', $regularPost), ['content' => 'Editado pelo premium.'])
        ->assertRedirect(route('posts.index'));

    $regularPost->refresh();

    $this->actingAs($premium)
        ->put(route('posts.update', $regularPost), ['content' => 'Editado novamente pelo premium.'])
        ->assertRedirect(route('posts.index'));

    $this->actingAs($regular)
        ->put(route('posts.update', $ownPost), ['content' => 'Editado pelo próprio autor.'])
        ->assertRedirect(route('posts.index'));

    $this->actingAs($regular)
        ->put(route('posts.update', $ownPost), ['content' => 'Segunda edição permitida pelo próprio autor.'])
        ->assertRedirect(route('posts.index'));

    $marketplacePost = Post::factory()->for($regular)->create([
        'content' => 'Anúncio original.',
        'post_type' => 'marketplace',
        'price_type' => 'free',
    ]);

    $this->actingAs($regular)
        ->put(route('posts.update', $marketplacePost), [
            'content' => 'Anúncio editado.',
            'price_type' => 'paid',
            'price' => 30,
        ])
        ->assertRedirect(route('dashboard'));

    $marketplacePost->refresh();
    expect($marketplacePost->content)->toBe('Anúncio editado.')
        ->and((float) $marketplacePost->price)->toBe(30.0);

    $this->actingAs($regular)
        ->put(route('posts.update', $adminPost), ['content' => 'Alteração indevida.'])
        ->assertForbidden();

    $this->actingAs($regular)
        ->delete(route('posts.destroy', $ownPost))
        ->assertRedirect(route('posts.index'));

    $this->actingAs($regular)
        ->delete(route('posts.destroy', $regularPost))
        ->assertRedirect(route('posts.index'));

    $this->actingAs($premium)
        ->delete(route('posts.destroy', $adminPost))
        ->assertRedirect(route('posts.index'));
});

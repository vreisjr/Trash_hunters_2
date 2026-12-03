<?php

use App\Models\Post;
use App\Models\User;
use App\Notifications\SystemNotification;
use Carbon\WeekDay;
use Illuminate\Support\Str;

test('users can view and mark notifications as read', function () {
    $user = User::factory()->create();
    $user->notify(new SystemNotification('test', 'Você recebeu uma atualização.'));

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Você recebeu uma atualização.');

    $notification = $user->fresh()->notifications()->first();

    $this->actingAs($user)
        ->post(route('notifications.mark-read', $notification->id))
        ->assertRedirect();

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('notifications are separated into feed and marketplace tabs', function () {
    $user = User::factory()->create();
    $feedActor = User::factory()->create([
        'name' => 'Ator do Feed',
        'profile_photo_path' => 'profile-photos/feed-actor.jpg',
    ]);
    $marketplaceActor = User::factory()->create([
        'name' => 'Ator Marketplace',
        'profile_photo_path' => 'profile-photos/marketplace-actor.jpg',
    ]);
    $legacyActor = User::factory()->create([
        'name' => 'Ator Legado',
        'profile_photo_path' => 'profile-photos/legacy-actor.jpg',
    ]);

    $user->notify(new SystemNotification('post_like', 'Ator do Feed curtiu sua postagem.', route('posts.index'), 'feed', $feedActor));
    $user->notify(new SystemNotification('new_post', 'Ator Marketplace publicou um item.', route('dashboard'), 'marketplace', $marketplaceActor));
    $user->notify(new SystemNotification('comment', 'Ator Legado comentou em uma postagem antiga.', route('dashboard')));

    $this->actingAs($user)
        ->get(route('notifications.index', ['tab' => 'feed']))
        ->assertOk()
        ->assertSee(' curtiu sua postagem.')
        ->assertSee('<strong class="font-semibold">Ator do Feed</strong>', false)
        ->assertSee('src="'.$feedActor->profilePhotoUrl().'"', false)
        ->assertDontSee('Ator Marketplace')
        ->assertDontSee('Ator Legado');

    $this->actingAs($user)
        ->get(route('notifications.index', ['tab' => 'marketplace']))
        ->assertOk()
        ->assertSee('<strong class="font-semibold">Ator Marketplace</strong>', false)
        ->assertSee('src="'.$marketplaceActor->profilePhotoUrl().'"', false)
        ->assertSee('<strong class="font-semibold">Ator Legado</strong>', false)
        ->assertSee('src="'.$legacyActor->profilePhotoUrl().'"', false)
        ->assertDontSee('Ator do Feed');
});

test('notifications are grouped by week, month, and older periods', function () {
    $this->travelTo(now()->startOfMonth()->addDays(19));

    $user = User::factory()->create();
    $messages = [
        'Notificação desta semana.',
        'Notificação deste mês.',
        'Notificação anterior.',
    ];

    foreach ($messages as $message) {
        $user->notify(new SystemNotification('post_like', $message, null, 'feed'));
    }

    $createdAtByMessage = [
        'Notificação desta semana.' => now()->startOfWeek(WeekDay::Monday->value),
        'Notificação deste mês.' => now()->startOfMonth(),
        'Notificação anterior.' => now()->subMonth()->startOfMonth(),
    ];

    foreach ($createdAtByMessage as $message => $createdAt) {
        $user->notifications()
            ->where('data->message', $message)
            ->firstOrFail()
            ->forceFill(['created_at' => $createdAt])
            ->save();
    }

    $this->actingAs($user)
        ->get(route('notifications.index', ['tab' => 'feed']))
        ->assertOk()
        ->assertSee('Esta semana')
        ->assertSee('Este mês')
        ->assertSee('Anteriores');
});

test('new posts notify other users', function () {
    $author = User::factory()->create();
    $recipient = User::factory()->create();

    $this->actingAs($author)
        ->post(route('posts.store'), [
            'content' => 'Nova publicação para reaproveitamento.',
            'post_type' => 'feed',
        ])
        ->assertRedirect(route('posts.index'));

    expect($recipient->fresh()->unreadNotifications)->toHaveCount(1)
        ->and($author->fresh()->notifications)->toBeEmpty();
});

test('post owners are notified about likes and comments', function () {
    $author = User::factory()->create();
    $interactor = User::factory()->create();
    $post = Post::factory()->for($author)->create(['post_type' => 'feed']);

    $this->actingAs($interactor)
        ->postJson(route('posts.curtir', $post))
        ->assertOk();

    $this->actingAs($interactor)
        ->postJson(route('comentarios.store', $post), ['texto' => 'Ótimo material!'])
        ->assertOk();

    $notifications = $author->fresh()->unreadNotifications;

    expect($notifications)->toHaveCount(2)
        ->and($notifications->pluck('data.message')->toArray())->toContain(
            $interactor->name.' curtiu sua postagem "'.Str::limit($post->content, 120).'".',
            ''.$interactor->name.' comentou "Ótimo material!" na sua postagem.',
        );
});

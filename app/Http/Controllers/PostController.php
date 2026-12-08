<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Coleta;
use App\Models\Post;
use App\Models\PostSalvo;
use App\Models\User;
use App\Notifications\SystemNotification;
use Carbon\Carbon;
use Carbon\WeekDay;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(): View
    {
        $posts = Post::where('post_type', 'feed')->with([
            'user',
            'categorias',
            'comentarios.user',
            'comentarios.curtidas',
            'comentarios.filhos.user',
            'comentarios.filhos.curtidas',
            'curtidas',
            'savedByUsers' => fn ($query) => $query->whereKey(auth()->id()),
            'attachments',
        ])->latest()->get();

        $categorias = Categoria::orderBy('nome')->get();

        // Cada usuário só deve ver como coletados os itens que ele próprio coletou.
        $coletados = Coleta::whereIn('post_id', $posts->pluck('id'))
            ->where('coletor_id', auth()->id())
            ->pluck('post_id')
            ->all();

        return view('pages.posts.index', [
            'posts' => $posts,
            'categorias' => $categorias,
            'coletados' => $coletados,
        ]);
    }

    public function dashboard(): View
    {
        $posts = Post::where('post_type', 'marketplace')->with([
            'user',
            'categorias',
            'attachments',
            'savedByUsers' => fn ($query) => $query->whereKey(auth()->id()),
        ])
            ->latest()
            ->get();

        $categorias = Categoria::orderBy('nome')->get();

        // Cada usuário só deve ver como coletados os itens que ele próprio coletou.
        $coletados = Coleta::whereIn('post_id', $posts->pluck('id'))
            ->where('coletor_id', auth()->id())
            ->pluck('post_id')
            ->all();

        return view('dashboard', [
            'posts' => $posts,
            'categorias' => $categorias,
            'coletados' => $coletados,
        ]);
    }

    public function create(): View
    {
        $categorias = Categoria::orderBy('nome')->get();

        return view('pages.posts.create', [
            'categorias' => $categorias,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'post_type' => ['required', 'in:feed,marketplace'],
            'price_type' => ['nullable', 'in:free,paid'],
            'price' => ['nullable', 'required_if:price_type,paid', 'numeric', 'min:0.01', 'max:99999999.99'],
            'categoria_ids' => ['nullable', 'array'],
            'categoria_ids.*' => ['exists:categorias,id'],
            'media' => ['nullable', 'array', 'max:5'],
            'media.*' => ['file', 'max:102400'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:255'],
        ]);

        $data = [
            'content' => $validated['content'],
            'post_type' => $validated['post_type'],
            'price_type' => $validated['post_type'] === 'marketplace' ? ($validated['price_type'] ?? 'free') : 'free',
            'price' => $validated['post_type'] === 'marketplace' && ($validated['price_type'] ?? 'free') === 'paid'
                ? $validated['price']
                : null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'address' => $validated['address'] ?? null,
            'district' => $request->user()->district,
        ];

        $videoCount = 0;
        $imageCount = 0;

        foreach ($request->file('media', []) as $index => $file) {
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');

            $request->validate([
                "media.{$index}" => $isVideo
                    ? ['file', 'mimes:mp4,mov,webm', 'max:102400']
                    : ['file', 'mimes:jpg,jpeg,png,gif', 'max:10240'],
            ]);

            if (str_starts_with((string) $file->getMimeType(), 'video/')) {
                $videoCount++;
            } else {
                $imageCount++;
            }
        }

        if ($videoCount > 1 || $imageCount > 4) {
            throw ValidationException::withMessages([
                'media' => ['Cada postagem pode conter até 4 imagens e 1 vídeo.'],
            ]);
        }

        $post = $request->user()->posts()->create($data);

        User::query()
            ->where('id', '!=', $request->user()->id)
            ->each(fn (User $user) => $user->notify(new SystemNotification(
                'new_post',
                $request->user()->name.' publicou uma nova postagem: "'.Str::limit($post->content, 120).'".',
                route($validated['post_type'] === 'marketplace' ? 'dashboard' : 'posts.index'),
                $post->post_type,
                $request->user(),
            )));

        if (! empty($validated['categoria_ids'])) {
            $post->categorias()->attach($validated['categoria_ids']);
        }

        foreach (Arr::wrap($request->file('media')) as $file) {
            $isVideo = str_starts_with((string) $file->getMimeType(), 'video/');

            $post->attachments()->create([
                'file_path' => $file->store('posts', 'public'),
                'file_type' => $isVideo ? 'video' : 'image',
                'file_size' => $file->getSize(),
            ]);
        }

        return redirect()
            ->route($validated['post_type'] === 'marketplace' ? 'dashboard' : 'posts.index')
            ->with('status', 'Postagem publicada com sucesso!');
    }

    public function edit(Request $request, Post $post): View
    {
        $user = $request->user();
        $isPrivileged = $user->isModerator();

        if (! $isPrivileged && $post->user_id !== $user->id) {
            abort(403);
        }

        return view('pages.posts.edit', [
            'post' => $post,
        ]);
    }

    public function update(
        Request $request,
        Post $post
    ): RedirectResponse {
        $user = $request->user();
        $isPrivileged = $user->isModerator();

        if (! $isPrivileged && $post->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:5000'],
            'price_type' => ['nullable', 'in:free,paid'],
            'price' => ['nullable', 'required_if:price_type,paid', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        $post->update([
            'content' => $validated['content'],
            'price_type' => $post->post_type === 'marketplace'
                ? ($validated['price_type'] ?? $post->price_type)
                : 'free',
            'price' => $post->post_type === 'marketplace'
                && ($validated['price_type'] ?? $post->price_type) === 'paid'
                    ? $validated['price']
                    : null,
            'edited_at' => now(),
        ]);

        return redirect()
            ->route($post->post_type === 'marketplace' ? 'dashboard' : 'posts.index')
            ->with('status', 'Publicação atualizada com sucesso!');
    }

    // Coleta um item "Para doação": grava no histórico de quem doou e de quem coletou
    public function coletar(Request $request, Post $post): RedirectResponse
    {
        $user = $request->user();

        if ($post->user_id === $user->id) {
            return back()->withErrors(['coleta' => 'Você não pode coletar o seu próprio item.']);
        }

        $coleta = Coleta::firstOrCreate(
            ['post_id' => $post->id],
            [
                'doador_id' => $post->user_id,
                'coletor_id' => $user->id,
                'item' => Str::limit($post->content, 80),
                'data_hora' => now(),
            ]
        );

        if (! $coleta->wasRecentlyCreated) {
            return back()->withErrors(['coleta' => 'Este item já foi coletado por outra pessoa.']);
        }

        $post->user->notify(new SystemNotification(
            'collection',
            $user->name.' demonstrou interesse em coletar seu item "'.Str::limit($post->content, 120).'".',
            route('historico.doacoes'),
            'marketplace',
            $user,
        ));

        return back()->with('status', 'Item coletado! Ele já aparece no seu histórico de coletas.');
    }

    public function toggleLike(
        Request $request,
        Post $post
    ): JsonResponse|RedirectResponse {
        $userId = $request->user()->id;

        $curtida = $post->curtidas()
            ->where('user_id', $userId)
            ->first();

        if ($curtida) {
            $curtida->delete();
            $curtido = false;
        } else {
            $post->curtidas()->create([
                'user_id' => $userId,
            ]);

            $curtido = true;

            if ($post->user_id !== $userId) {
                $post->user->notify(new SystemNotification(
                    'post_like',
                    $request->user()->name.' curtiu sua postagem "'.Str::limit($post->content, 120).'".',
                    route($post->post_type === 'marketplace' ? 'dashboard' : 'posts.index'),
                    $post->post_type,
                    $request->user(),
                ));
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'curtido' => $curtido,
                'total' => $post->curtidas()->count(),
            ]);
        }

        return back()->with(
            'status',
            $curtido ? 'Postagem curtida.' : 'Curtida removida.'
        );
    }

    public function toggleSave(Request $request, Post $post): JsonResponse|RedirectResponse
    {
        $salvo = $post->salvos()
            ->where('user_id', $request->user()->id)
            ->first();

        if ($salvo) {
            $salvo->delete();
            $salvoAgora = false;
        } else {
            $post->salvos()->create([
                'user_id' => $request->user()->id,
            ]);
            $salvoAgora = true;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'salvo' => $salvoAgora,
            ]);
        }

        return back()->with(
            'status',
            $salvoAgora ? 'Publicação salva com sucesso.' : 'Publicação removida dos salvos.'
        );
    }

    public function saved(Request $request): View
    {
        $tab = $request->query('tab', 'feed');
        abort_unless(\in_array($tab, ['feed', 'marketplace'], true), 404);
        $userId = $request->user()->id;

        if ($tab === 'feed') {
            $posts = Post::query()
                ->where('post_type', 'feed')
                ->where(function ($query) use ($userId): void {
                    $query
                        ->whereHas('savedByUsers', fn ($saved) => $saved->whereKey($userId))
                        ->orWhereHas('curtidas', fn ($liked) => $liked->where('user_id', $userId));
                })
                ->with([
                    'user',
                    'categorias',
                    'attachments',
                    'savedByUsers' => fn ($query) => $query->whereKey($userId),
                    'curtidas' => fn ($query) => $query->where('user_id', $userId),
                ])
                ->latest()
                ->paginate(10)
                ->withQueryString();
        } else {
            $posts = $request->user()
                ->savedPosts()
                ->where('posts.post_type', $tab)
                ->with(['user', 'categorias', 'attachments'])
                ->orderByPivot('created_at', 'desc')
                ->paginate(10)
                ->withQueryString();
        }

        $weekStartsAt = now()->startOfWeek(WeekDay::Monday->value);
        $monthStartsAt = now()->startOfMonth();
        $postGroups = $posts->getCollection()->groupBy(
            static function (Post $post) use ($weekStartsAt, $monthStartsAt, $userId): string {
                $savedAt = null;

                if ($post->relationLoaded('pivot') && $post->getRelation('pivot') instanceof Pivot) {
                    $savedAt = $post->getRelation('pivot')->getAttribute('created_at');
                }

                if ($savedAt === null) {
                    $savedAt = PostSalvo::query()
                        ->where('post_id', $post->id)
                        ->where('user_id', $userId)
                        ->value('created_at');
                }

                if ($savedAt === null && $post->relationLoaded('curtidas')) {
                    $likedAt = $post->curtidas->first()?->created_at;
                    $savedAt = $likedAt?->toDateTimeString();
                }

                if ($savedAt === null) {
                    return 'older';
                }

                $savedAt = Carbon::parse($savedAt);

                if ($savedAt->greaterThanOrEqualTo($weekStartsAt)) {
                    return 'this_week';
                }

                if ($savedAt->greaterThanOrEqualTo($monthStartsAt)) {
                    return 'this_month';
                }

                return 'older';
            }
        );

        return view('pages.posts.saved', [
            'posts' => $posts,
            'postGroups' => $postGroups,
            'tab' => $tab,
        ]);
    }

    public function destroy(
        Request $request,
        Post $post
    ): RedirectResponse {
        $user = $request->user();

        if (! $user->isModerator() && $post->user_id !== $user->id) {
            abort(403);
        }

        $post->delete();

        return redirect()
            ->route($post->post_type === 'marketplace' ? 'dashboard' : 'posts.index')
            ->with('status', 'Publicação excluída com sucesso!');
    }
}

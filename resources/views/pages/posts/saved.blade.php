<x-layouts::app :title="__('Posts salvos')">
    @php
        $periodLabels = [
            'this_week' => __('Esta semana'),
            'this_month' => __('Este mês'),
            'older' => __('Anteriores'),
        ];
    @endphp

    <div class="mx-auto w-full max-w-2xl space-y-5 px-4 py-6 sm:px-6">
        <div>
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Salvos') }}</p>
            <flux:heading size="xl">{{ $tab === 'feed' ? __('Todos os posts') : __('Todos os itens') }}</flux:heading>
        </div>

        <nav class="flex gap-2 border-b border-zinc-200 dark:border-zinc-700" role="tablist" aria-label="{{ __('Categorias dos posts salvos') }}">
            @foreach (['feed' => __('Feed'), 'marketplace' => __('Marketplace')] as $tabKey => $tabLabel)
                <a
                    href="{{ route('posts.saved', ['tab' => $tabKey]) }}"
                    class="{{ $tab === $tabKey ? 'border-emerald-600 text-emerald-700 dark:border-emerald-400 dark:text-emerald-300' : 'border-transparent text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200' }} -mb-px border-b-2 px-4 py-3 text-sm font-medium"
                    role="tab"
                    aria-selected="{{ $tab === $tabKey ? 'true' : 'false' }}"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </nav>

        @if ($postGroups->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center dark:border-zinc-700">
                <flux:text>
                    {{ $tab === 'feed' ? __('Você ainda não salvou posts do Feed.') : __('Você ainda não salvou itens do Marketplace.') }}
                </flux:text>
            </div>
        @else
            <div class="space-y-6">
                @foreach ($postGroups as $period => $groupPosts)
                    <section class="space-y-3">
                        <flux:heading size="sm" class="text-zinc-600 dark:text-zinc-300">{{ $periodLabels[$period] }}</flux:heading>

                        <div class="grid grid-cols-3 gap-3">
                            @foreach ($groupPosts as $post)
                                @php
                                    $attachment = $post->attachments->first();
                                    $mediaUrl = $attachment
                                        ? asset('storage/'.$attachment->file_path)
                                        : $post->media_url;
                                    $mediaType = $attachment?->file_type ?? $post->media_type;
                                    $publicationUrl = $post->post_type === 'marketplace'
                                        ? route('dashboard').'#post-'.$post->id
                                        : route('posts.index').'#post-'.$post->id;
                                    $isSaved = $post->savedByUsers->isNotEmpty();
                                    $isLiked = $post->relationLoaded('curtidas')
                                        && $post->curtidas->contains('user_id', auth()->id());
                                    $removeUrl = $tab === 'feed' && $isLiked && ! $isSaved
                                        ? route('posts.curtir', $post)
                                        : route('posts.salvar', $post);
                                    $removeLabel = $tab === 'feed' && $isLiked && ! $isSaved
                                        ? __('Remover curtida')
                                        : __('Remover dos salvos');
                                @endphp

                                <article class="group relative aspect-square overflow-hidden rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                    <a
                                        href="{{ $publicationUrl }}"
                                        class="absolute inset-0 block"
                                        aria-label="{{ __('Abrir publicação') }}: {{ \Illuminate\Support\Str::limit($post->content, 100) }}"
                                    >
                                        @if ($mediaUrl && $mediaType === 'video')
                                            <video
                                                src="{{ $mediaUrl }}"
                                                muted
                                                playsinline
                                                preload="metadata"
                                                class="h-full w-full object-cover"
                                                aria-label="{{ __('Vídeo da publicação') }}"
                                            ></video>
                                            <span class="absolute right-2 top-2 grid h-7 w-7 place-items-center rounded-md bg-white text-zinc-900 shadow-sm" aria-hidden="true">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                                    <path d="M7 4.75a.75.75 0 0 1 1.14-.64l7.5 4.5a.75.75 0 0 1 0 1.28l-7.5 4.5A.75.75 0 0 1 7 13.75v-9Z"/>
                                                </svg>
                                            </span>
                                        @elseif ($mediaUrl)
                                            <img
                                                src="{{ $mediaUrl }}"
                                                alt="{{ \Illuminate\Support\Str::limit($post->content, 100) }}"
                                                loading="lazy"
                                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                            >
                                        @else
                                            <div class="flex h-full w-full items-center justify-center bg-emerald-50 p-4 text-center text-sm font-medium text-emerald-900 dark:bg-emerald-950 dark:text-emerald-100">
                                                {{ \Illuminate\Support\Str::limit($post->content, 90) }}
                                            </div>
                                        @endif

                                        <span class="pointer-events-none absolute inset-0 flex items-end bg-gradient-to-t from-black/70 via-transparent to-transparent p-3 text-left text-xs font-medium text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100">
                                            {{ \Illuminate\Support\Str::limit($post->content, 100) }}
                                        </span>
                                    </a>

                                    <form method="POST" action="{{ $removeUrl }}" class="absolute bottom-2 right-2 z-10">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-zinc-700 shadow transition hover:bg-white hover:text-red-600 dark:bg-zinc-900/95 dark:text-zinc-200 dark:hover:text-red-400"
                                            aria-label="{{ $removeLabel }}"
                                            title="{{ $removeLabel }}"
                                        >
                                            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M6 3.75h8A1.75 1.75 0 0 1 15.75 5.5V18L10 14.5 4.25 18V5.5A1.75 1.75 0 0 1 6 3.75Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                                <path d="m8 8.5 4 4m0-4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                            </svg>
                                        </button>
                                    </form>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif

        {{ $posts->links() }}
    </div>
</x-layouts::app>

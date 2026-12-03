<x-layouts::app :title="__('Notificações')">
    <div class="mx-auto w-full max-w-3xl space-y-6 p-6">
        @php
            $periodLabels = [
                'this_week' => __('Esta semana'),
                'this_month' => __('Este mês'),
                'older' => __('Anteriores'),
            ];
        @endphp

        <div class="flex items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Notificações') }}</flux:heading>
                <flux:text>{{ __('Acompanhe as novidades e interações da plataforma.') }}</flux:text>
            </div>

            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <flux:button type="submit" variant="subtle">{{ __('Marcar todas como lidas') }}</flux:button>
                </form>
            @endif
        </div>

        <nav class="flex rounded-xl bg-zinc-100 p-1" role="tablist" aria-label="{{ __('Categorias de notificações') }}">
            @foreach (['feed' => 'Feed', 'marketplace' => 'Marketplace'] as $tabKey => $tabLabel)
                <a
                    href="{{ route('notifications.index', ['tab' => $tabKey]) }}"
                    role="tab"
                    aria-selected="{{ $tab === $tabKey ? 'true' : 'false' }}"
                    class="flex-1 rounded-lg px-4 py-2 text-center text-sm font-medium transition {{ $tab === $tabKey ? 'bg-white text-zinc-900 shadow-sm' : 'text-zinc-500 hover:text-zinc-900' }}"
                >
                    {{ __($tabLabel) }}
                </a>
            @endforeach
        </nav>

        @if ($notificationGroups->isEmpty())
            <div class="rounded-xl border border-dashed p-8 text-center">
                <flux:heading>{{ __('Você ainda não tem notificações.') }}</flux:heading>
            </div>
        @else
            <div class="space-y-6">
                @foreach ($notificationGroups as $period => $periodNotifications)
                    <section class="border-b border-zinc-200 pb-4 last:border-0">
                        <h2 class="mb-3 text-base font-semibold text-zinc-900">
                            {{ $periodLabels[$period] }}
                        </h2>

                        <div class="flex flex-col">
                            @foreach ($periodNotifications as $notification)
                                @php($data = $notification->data)
                                @php($actor = $notificationActors[$notification->id])
                                @php($actorName = $actor['name'])
                                @php($message = $data['message'])
                                @php($hasActorPrefix = $actorName && str_starts_with($message, $actorName))
                                @php($messageRemainder = $hasActorPrefix ? \Illuminate\Support\Str::after($message, $actorName) : $message)
                                <div class="flex items-center gap-3 py-2">
                                    @if ($actorName)
                                        <img
                                            class="h-12 w-12 shrink-0 rounded-full object-cover"
                                            src="{{ $actor['avatar_url'] ?? 'https://ui-avatars.com/api/?name='.urlencode($actorName).'&background=A8E6A3&color=2b3d2f' }}"
                                            alt="{{ $actorName }}"
                                        >
                                    @endif

                                    <div class="min-w-0 flex-1 text-sm leading-5 text-zinc-900">
                                        @if (! empty($data['url']))
                                            <a href="{{ $data['url'] }}" class="hover:underline">
                                                @if ($hasActorPrefix)
                                                    <strong class="font-semibold">{{ $actorName }}</strong>{{ $messageRemainder }}
                                                @else
                                                    {{ $message }}
                                                @endif
                                            </a>
                                        @else
                                            <span>
                                                @if ($hasActorPrefix)
                                                    <strong class="font-semibold">{{ $actorName }}</strong>{{ $messageRemainder }}
                                                @else
                                                    {{ $message }}
                                                @endif
                                            </span>
                                        @endif

                                        <span class="ml-1 text-zinc-500">{{ $notification->created_at->diffForHumans() }}</span>
                                    </div>

                                    @if (! $notification->read_at)
                                        <form method="POST" action="{{ route('notifications.mark-read', $notification->id) }}" class="shrink-0">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="flex h-9 w-9 items-center justify-center rounded-full bg-zinc-100 text-zinc-600 transition hover:bg-zinc-200"
                                                aria-label="{{ __('Marcar como lida') }}"
                                                title="{{ __('Marcar como lida') }}"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 10 3 3 7-7" />
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif

        {{ $notifications->links() }}
    </div>
</x-layouts::app>

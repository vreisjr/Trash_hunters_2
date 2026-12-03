<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="true" class="trash-sidebar">
            <flux:sidebar.header class="trash-sidebar-header">
                <flux:sidebar.toggle class="trash-sidebar-menu-toggle hidden lg:flex" icon="bars-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Navegação')" class="trash-sidebar-group">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Início') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="globe-alt" :href="route('posts.index')" :current="request()->routeIs('posts.index')" wire:navigate>
                        {{ __('Explorar') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:separator variant="subtle" class="my-2" />

                <flux:sidebar.group :heading="__('Você')" class="trash-sidebar-group">
                    <flux:sidebar.item icon="bell" :href="route('notifications.index')" :current="request()->routeIs('notifications.*')" wire:navigate>
                        {{ __('Notificações') }}
                        @if (auth()->user()->unreadNotifications()->count() > 0)
                            <x-slot name="badge">{{ auth()->user()->unreadNotifications()->count() }}</x-slot>
                        @endif
                    </flux:sidebar.item>

                    {{-- "Feature Flag" for messages --}}
                    @if (Route::has('messages.index'))
                        <flux:sidebar.item icon="chat-bubble-left-right" :href="route('messages.index')" :current="request()->routeIs('messages.*')" wire:navigate>
                            {{ __('Mensagens') }}
                            <x-slot name="badge">1</x-slot>
                        </flux:sidebar.item>
                    @else
                        <flux:sidebar.item icon="chat-bubble-left-right" href="#" :enabled="false">
                            {{ __('Mensagens') }} (em breve)
                        </flux:sidebar.item>
                    @endif

                    <flux:sidebar.item icon="bookmark" :href="route('posts.saved')" :current="request()->routeIs('posts.saved')" wire:navigate>
                        {{ __('Salvos') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="clock" :href="route('historico.coletas')" :current="request()->routeIs('historico.*')" wire:navigate>
                        {{ __('Histórico') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:separator variant="subtle" class="my-2" />

                <flux:sidebar.group :heading="__('Descobrir')" class="trash-sidebar-group">
                    <flux:sidebar.item icon="light-bulb" href="#">
                        {{ __('Curiosidades') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="map-pin" :href="route('collection-points.index')" :current="request()->routeIs('collection-points.*')" wire:navigate>
                        {{ __('Pontos de coleta') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>

                <flux:separator variant="subtle" class="my-2" />

                <flux:sidebar.group :heading="__('Comunidade')" class="trash-sidebar-group">
                    <flux:sidebar.item icon="play" href="{{ route('jogo') }}">
                        {{ __('Jogos') }}
                    </flux:sidebar.item>

                    <flux:sidebar.item icon="check-badge" href="#">
                        {{ __('Desafios') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav class="trash-sidebar-footer-nav">
                <flux:sidebar.item icon="cog" :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>
                    {{ __('Configurações') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header class="trash-main-header">
            <flux:sidebar.toggle class="trash-main-menu-toggle lg:hidden" icon="bars-2" />

            <a href="{{ route('dashboard') }}" class="trash-main-brand" wire:navigate>
                <img src="{{ asset('images/trash-hunters-logo-alpha.png') }}" alt="" aria-hidden="true">
                <span>Trash<span>Hunters</span></span>
            </a>

            <flux:spacer />

            <div class="lg:hidden">
                <flux:dropdown position="top" align="end">
                    <flux:profile
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                        avatar:src="{{ auth()->user()->profilePhotoUrl() }}"
                        avatar:class="{{ auth()->user()->isModerator() ? 'profile-avatar-moderator' : 'profile-avatar-user' }}"
                    />

                    <flux:menu>
                        <flux:menu.radio.group>
                            <div class="p-0 text-sm font-normal">
                                <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                    <flux:avatar
                                        :name="auth()->user()->name"
                                        :initials="auth()->user()->initials()"
                                        :src="auth()->user()->profilePhotoUrl()"
                                        :class="auth()->user()->isModerator() ? 'profile-avatar-moderator' : 'profile-avatar-user'"
                                    />

                                    <div class="grid flex-1 text-start text-sm leading-tight">
                                        <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                        <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                    </div>
                                </div>
                            </div>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <flux:menu.radio.group>
                            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                                {{ __('Settings') }}
                            </flux:menu.item>
                        </flux:menu.radio.group>

                        <flux:menu.separator />

                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                            @csrf
                            <flux:menu.item
                                as="button"
                                type="submit"
                                icon="arrow-right-start-on-rectangle"
                                class="w-full cursor-pointer"
                                data-test="logout-button"
                            >
                                {{ __('Log out') }}
                            </flux:menu.item>
                        </form>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
        @stack('scripts')
    </body>
</html>

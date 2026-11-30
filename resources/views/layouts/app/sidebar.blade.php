<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                {{-- Le logo ramène à l'accueil (les offres), visible même par un invité --}}
                <x-app-logo :sidebar="true" href="{{ route('home') }}" />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                @auth
                    <flux:sidebar.group :heading="__('Platform')" class="grid">
                        <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                            {{ __('Dashboard') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="user-circle" :href="route('profil')" :current="request()->routeIs('profil')">
                            Mon profil
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endauth

                <flux:sidebar.group heading="JobPilot" class="grid">
                    <flux:sidebar.item icon="briefcase" :href="route('offres.index')" :current="request()->routeIs('offres.index')">
                        Offres
                    </flux:sidebar.item>

                    @can('create', App\Models\Offer::class)
                        <flux:sidebar.item icon="document-text" :href="route('offres.mine')" :current="request()->routeIs('offres.mine')">
                            Mes offres
                        </flux:sidebar.item>
                    @endcan

                    @can('gerer-donnees')
                        <flux:sidebar.item icon="building-office" :href="route('entreprises.index')" :current="request()->routeIs('entreprises.*')">
                            Entreprises
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="users" :href="route('candidats.index')" :current="request()->routeIs('candidats.*')">
                            Candidats
                        </flux:sidebar.item>
                    @endcan

                    @can('candidater')
                        <flux:sidebar.item icon="paper-airplane" :href="route('candidatures.index')" :current="request()->routeIs('candidatures.index')">
                            Mes candidatures
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>

                @can('gerer-utilisateurs')
                    <flux:sidebar.group heading="Administration" class="grid">
                        <flux:sidebar.item icon="shield-check" :href="route('admin.users.index')" :current="request()->routeIs('admin.*')">
                            Utilisateurs
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            @auth
                <div class="hidden items-center justify-between px-2 lg:flex">
                    <flux:text size="sm">Mon rôle</flux:text>
                    <flux:badge size="sm">{{ auth()->user()->role->label() }}</flux:badge>
                </div>
                <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
            @endauth

            @guest
                <div class="hidden flex-col gap-2 lg:flex">
                    <flux:button variant="primary" :href="route('login')">Se connecter</flux:button>
                    <flux:button :href="route('register')">Créer un compte</flux:button>
                </div>
            @endguest
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            @auth
                <flux:dropdown position="top" align="end">
                    <flux:profile
                        :initials="auth()->user()->initials()"
                        icon-trailing="chevron-down"
                    />

                    <x-user-menu-items />
                </flux:dropdown>
            @else
                <flux:button size="sm" variant="primary" :href="route('login')">Se connecter</flux:button>
            @endauth
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>

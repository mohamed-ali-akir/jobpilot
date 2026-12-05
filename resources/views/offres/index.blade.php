@extends('layouts.app')

@section('title', $titre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <flux:heading size="xl" level="1">{{ $titre }}</flux:heading>
            <flux:text>{{ $offers->total() }} offre(s) publiée(s)</flux:text>
        </div>
        @can('create', App\Models\Offer::class)
            <flux:button variant="primary" icon="plus" :href="route('offres.create')">Ajouter une offre</flux:button>
        @endcan
    </div>

    {{-- Recherche : formulaire GET, les critères restent dans l'URL (et dans la pagination) --}}
    <form method="GET" action="{{ route($routeListe) }}" class="mb-6 grid gap-3 md:grid-cols-4">
        <flux:input name="q" maxlength="100" :value="$filtres['q']" placeholder="Titre ou entreprise" aria-label="Titre ou entreprise" icon="magnifying-glass" />
        <flux:input name="ville" maxlength="100" :value="$filtres['ville']" placeholder="Ville" aria-label="Ville" icon="map-pin" />
        <flux:select name="contrat" aria-label="Type de contrat">
            <option value="">Tous les contrats</option>
            @foreach ($typesContrat as $type)
                <option value="{{ $type }}" @selected($filtres['contrat'] === $type)>{{ $type }}</option>
            @endforeach
        </flux:select>
        <div class="flex gap-2">
            <flux:button type="submit" variant="primary">Rechercher</flux:button>
            @if (array_filter($filtres))
                <flux:button :href="route($routeListe)">Réinitialiser</flux:button>
            @endif
        </div>
    </form>

    <div class="grid gap-4 md:grid-cols-2">
        @forelse ($offers as $offer)
            <x-offre-card :offer="$offer">
                <flux:text size="sm" class="me-auto">{{ $offer->candidats_count }} candidature(s)</flux:text>
                <flux:button size="sm" icon="eye" :href="route('offres.show', $offer)">Voir</flux:button>
                @can('update', $offer)
                    <flux:button size="sm" icon="pencil-square" :href="route('offres.edit', $offer)">Modifier</flux:button>
                @endcan
                @can('delete', $offer)
                    <form action="{{ route('offres.destroy', $offer) }}" method="POST" onsubmit="return confirm('Confirmer la suppression ?')">
                        @csrf
                        @method('DELETE')
                        <flux:button size="sm" variant="danger" icon="trash" type="submit">Supprimer</flux:button>
                    </form>
                @endcan
            </x-offre-card>
        @empty
            <flux:text>{{ array_filter($filtres) ? 'Aucune offre ne correspond à votre recherche.' : 'Aucune offre pour le moment.' }}</flux:text>
        @endforelse
    </div>

    {{-- Liens vers les autres pages (rien ne s'affiche s'il n'y a qu'une page) --}}
    <div class="mt-6">{{ $offers->links() }}</div>
@endsection

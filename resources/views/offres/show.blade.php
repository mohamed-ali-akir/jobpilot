@extends('layouts.app')

@section('title', $offer->name)

@section('content')
    <div class="max-w-3xl">
        <flux:button variant="ghost" icon="arrow-left" :href="route('offres.index')" class="mb-4">Retour à la liste</flux:button>

        <x-offre-card :offer="$offer">
            @can('update', $offer)
                <flux:button size="sm" icon="pencil-square" :href="route('offres.edit', $offer)">Modifier</flux:button>
            @endcan
            @can('gerer-donnees')
                <flux:button size="sm" icon="building-office" :href="route('entreprises.show', $offer->company)">Voir l'entreprise</flux:button>
            @endcan
        </x-offre-card>
        {{-- Candidat : postuler ou retirer sa candidature.
             $maCandidature est préparée par OfferController@show : la vue ne refait pas la recherche
             (mêmes règles que les Policies apply et withdraw, qui protègent les routes). --}}
        @can('candidater')
            @if ($maCandidature === null)
                <form action="{{ route('candidatures.store', $offer) }}" method="POST" class="mt-6">
                    @csrf
                    <flux:button variant="primary" icon="paper-airplane" type="submit">Postuler</flux:button>
                </form>
            @else
                <div class="mt-6 flex flex-wrap items-center gap-4">
                    <flux:text>Vous avez postulé le {{ $maCandidature->pivot->created_at->format('d/m/Y') }}.</flux:text>
                    <form action="{{ route('candidatures.destroy', $offer) }}" method="POST"
                          onsubmit="return confirm('Retirer cette candidature ?')">
                        @csrf
                        @method('DELETE')
                        <flux:button size="sm" variant="danger" icon="x-mark" type="submit">Retirer ma candidature</flux:button>
                    </form>
                </div>
            @endif
        @endcan

        @can('gerer-donnees')
            <flux:heading size="lg" class="mb-3 mt-8">Candidats ({{ $offer->candidats->count() }})</flux:heading>

            @forelse ($offer->candidats as $candidat)
                <div class="flex items-center justify-between border-b border-zinc-200 py-2 dark:border-zinc-700">
                    <a href="{{ route('candidats.show', $candidat) }}" class="hover:underline">{{ $candidat->full_name }}</a>
                    <flux:text size="sm">a postulé le {{ $candidat->pivot->created_at->format('d/m/Y') }}</flux:text>
                </div>
            @empty
                <flux:text>Aucun candidat n'a encore postulé.</flux:text>
            @endforelse
        @endcan
    </div>
@endsection
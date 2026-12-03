@extends('layouts.app')
@section('title', 'Gestion des utilisateurs')
@section('content')
    <flux:heading size="xl" level="1" class="mb-6">Gestion des utilisateurs</flux:heading>
    <flux:table>
        <flux:table.columns>
            <flux:table.column>Nom</flux:table.column>
            <flux:table.column>E-mail</flux:table.column>
            <flux:table.column>Rôle</flux:table.column>
        </flux:table.columns>
        <flux:table.rows>
            @foreach ($users as $user)
                <flux:table.row>
                    <flux:table.cell>{{ $user->name }}</flux:table.cell>
                    <flux:table.cell>{{ $user->email }}</flux:table.cell>
                    <flux:table.cell>
                        {{-- Un bouton valide le choix : envoyer dès le changement faisait partir
                             le formulaire à la première flèche du clavier. --}}
                        <form method="POST" action="{{ route('admin.users.role', $user) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <select name="role" aria-label="Rôle de {{ $user->name }}" class="rounded border px-2 py-1 dark:bg-zinc-800"
                                    @disabled($user->is(auth()->user()))>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                            @unless ($user->is(auth()->user()))
                                <flux:button type="submit" size="sm" aria-label="Enregistrer le rôle de {{ $user->name }}">Enregistrer</flux:button>
                            @endunless
                        </form>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    {{-- Liens vers les autres pages (rien ne s'affiche s'il n'y a qu'une page) --}}
    <div class="mt-6">{{ $users->links() }}</div>
@endsection

<?php

// Test unitaire : aucun accès à la base, on vérifie seulement l'enum des rôles.

use App\Enums\Role;

test('chaque rôle a un libellé lisible', function () {
    expect(Role::Visiteur->label())->toBe('Visiteur');
    expect(Role::Candidat->label())->toBe('Candidat');
    expect(Role::Editeur->label())->toBe('Éditeur');
    expect(Role::Admin->label())->toBe('Administrateur');
});

test('les valeurs enregistrées en base sont en minuscules et sans accent', function () {
    expect(array_column(Role::cases(), 'value'))
        ->toBe(['visiteur', 'candidat', 'editeur', 'admin']);
});

test('un rôle inconnu n\'existe pas', function () {
    expect(Role::tryFrom('superadmin'))->toBeNull();
});

<?php

namespace App\Policies;

use App\Models\Candidature;
use App\Models\User;

// API : droits sur une candidature (ligne de candidat_offer)
class CandidaturePolicy
{
    // Voir : la sienne, ou n'importe laquelle pour un admin
    public function view(User $user, Candidature $candidature): bool
    {
        return $user->isAdmin() || $this->estLaSienne($user, $candidature);
    }

    // Créer : seul le rôle candidat postule (admin, éditeur, visiteur : 403)
    public function create(User $user): bool
    {
        return $user->isCandidat();
    }

    // Supprimer : un admin, ou le candidat pour la sienne
    public function delete(User $user, Candidature $candidature): bool
    {
        return $user->isAdmin() || $this->estLaSienne($user, $candidature);
    }

    // La candidature appartient-elle à la fiche candidat de ce compte ?
    private function estLaSienne(User $user, Candidature $candidature): bool
    {
        return $user->candidat !== null && $candidature->candidat_id === $user->candidat->id;
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfilController extends Controller
{
    // Page « Mon profil » de l'utilisateur connecté, avec le nombre d'offres qu'il a publiées
    public function __invoke(Request $request): View
    {
        return view('profil', ['user' => $request->user()->loadCount('offers')]);
    }
}

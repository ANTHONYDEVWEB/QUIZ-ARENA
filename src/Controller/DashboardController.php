<?php

/**
 * =====================================================================
 *  App\Controller\DashboardController — tableau de bord (page privée)
 * ---------------------------------------------------------------------
 *  Démontre la protection par session : la première instruction est
 *  Auth::exigerConnexion(). Si le visiteur n'est pas connecté, il est
 *  redirigé avant même que la page ne soit construite.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Http;
use App\Core\View;
use App\Model\Utilisateur;

final class DashboardController
{
    public function index(): void
    {
        Auth::exigerConnexion();

        $id = Auth::utilisateurId();

        if ($id === null) {
            // Filet de sécurité : ne devrait jamais arriver après
            // exigerConnexion(), mais on ne suppose jamais rien.
            Http::redirect('/connexion');
        }

        $utilisateur = Utilisateur::parId($id);

        if ($utilisateur === null) {
            // Compte supprimé pendant la session : on nettoie.
            Auth::deconnecter();
            Http::redirect('/connexion');
        }

        View::render('dashboard', [
            'title'        => 'Tableau de bord',
            'utilisateur'  => $utilisateur,
            'statistiques' => Utilisateur::statistiques($id),
        ]);
    }
}

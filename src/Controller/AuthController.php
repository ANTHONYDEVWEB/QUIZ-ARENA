<?php

/**
 * =====================================================================
 *  App\Controller\AuthController — inscription, connexion, déconnexion
 * ---------------------------------------------------------------------
 *  Règles de sécurité appliquées ici :
 *    - jeton CSRF vérifié sur CHAQUE formulaire en écriture
 *    - validation serveur systématique (le HTML se contourne)
 *    - message d'erreur NEUTRE à la connexion (anti-énumération)
 *    - password_hash / password_verify (jamais de mot de passe en clair)
 *    - session_regenerate_id() après connexion
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Http;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Model\Utilisateur;

final class AuthController
{
    private const PSEUDO_MIN = 3;
    private const PSEUDO_MAX = 20;   // taille de la colonne VARCHAR(20)
    private const MDP_MIN    = 8;

    // -----------------------------------------------------------------
    //  CONNEXION
    // -----------------------------------------------------------------

    public function connexionForm(): void
    {
        View::render('auth/connexion', [
            'title'  => 'Connexion',
            'erreurs' => [],
            'ancien'  => [],
        ]);
    }

    public function connexion(): void
    {
        $this->verifierCsrf('/connexion');

        $pseudo = trim((string) ($_POST['pseudo'] ?? ''));
        $mdp    = (string) ($_POST['mot_de_passe'] ?? '');

        $validator = new Validator();
        $validator
            ->requis('pseudo', $pseudo, 'Indique ton pseudo.')
            ->requis('mot_de_passe', $mdp, 'Indique ton mot de passe.');

        if ($validator->valide()) {
            $utilisateur = Utilisateur::parPseudo($pseudo);

            // Message volontairement identique dans les deux cas d'échec :
            // dire « ce pseudo n'existe pas » permettrait de découvrir
            // quels comptes existent (énumération de comptes).
            $identifiantsValides = $utilisateur !== null
                && password_verify($mdp, (string) $utilisateur['mot_de_passe_hash']);

            if (!$identifiantsValides) {
                $validator->ajouter('general', 'Pseudo ou mot de passe incorrect.');
            } else {
                $id = (int) $utilisateur['id'];

                // Si l'algorithme par défaut de PHP a évolué depuis la
                // création du compte, on en profite pour le mettre à jour.
                if (password_needs_rehash((string) $utilisateur['mot_de_passe_hash'], PASSWORD_DEFAULT)) {
                    Utilisateur::majMotDePasse($id, $mdp);
                }

                Utilisateur::majDerniereConnexion($id);
                Auth::connecter($id, (string) $utilisateur['pseudo']);

                Session::flash('success', 'Content de te revoir, ' . $utilisateur['pseudo'] . ' !');
                Http::redirect('/tableau-de-bord');
            }
        }

        View::render('auth/connexion', [
            'title'   => 'Connexion',
            'erreurs' => $validator->erreurs(),
            'ancien'  => ['pseudo' => $pseudo],
        ]);
    }

    public function deconnexion(): void
    {
        // Déconnexion en POST et non en GET : un lien GET pourrait être
        // déclenché par une simple balise <img> depuis un autre site.
        $this->verifierCsrf('/');

        Auth::deconnecter();

        // La session vient d'être détruite : on en ouvre une neuve
        // uniquement pour porter le message flash.
        Session::start();
        Session::flash('info', 'Tu es déconnecté. À bientôt !');

        Http::redirect('/');
    }

    // -----------------------------------------------------------------
    //  INSCRIPTION
    // -----------------------------------------------------------------

    public function inscriptionForm(): void
    {
        View::render('auth/inscription', [
            'title'   => 'Créer un compte',
            'erreurs' => [],
            'ancien'  => [],
        ]);
    }

    public function inscription(): void
    {
        $this->verifierCsrf('/inscription');

        $pseudo       = trim((string) ($_POST['pseudo'] ?? ''));
        $mdp          = (string) ($_POST['mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['confirmation'] ?? '');

        $validator = new Validator();
        $validator
            ->requis('pseudo', $pseudo, 'Choisis un pseudo.')
            ->longueurEntre(
                'pseudo',
                $pseudo,
                self::PSEUDO_MIN,
                self::PSEUDO_MAX,
                'Le pseudo doit contenir entre ' . self::PSEUDO_MIN . ' et ' . self::PSEUDO_MAX . ' caractères.'
            )
            ->regex(
                'pseudo',
                $pseudo,
                '/^[A-Za-z0-9_-]+$/',
                'Lettres, chiffres, tirets et underscores uniquement.'
            )
            ->requis('mot_de_passe', $mdp, 'Choisis un mot de passe.')
            ->longueurMin(
                'mot_de_passe',
                $mdp,
                self::MDP_MIN,
                'Le mot de passe doit contenir au moins ' . self::MDP_MIN . ' caractères.'
            )
            ->identiques('confirmation', $mdp, $confirmation, 'Les deux mots de passe ne correspondent pas.');

        // On ne vérifie l'unicité que si les autres règles sont passées :
        // inutile d'interroger la base pour un pseudo déjà invalide.
        if ($validator->valide() && Utilisateur::pseudoExiste($pseudo)) {
            $validator->ajouter('pseudo', 'Ce pseudo est déjà pris.');
        }

        if (!$validator->valide()) {
            View::render('auth/inscription', [
                'title'   => 'Créer un compte',
                'erreurs' => $validator->erreurs(),
                'ancien'  => ['pseudo' => $pseudo],
            ]);

            return;
        }

        $id = Utilisateur::creer($pseudo, $mdp);

        Auth::connecter($id, $pseudo);
        Session::flash('success', 'Bienvenue ' . $pseudo . ' ! Ton compte est créé.');

        Http::redirect('/tableau-de-bord');
    }

    // -----------------------------------------------------------------
    //  OUTILS
    // -----------------------------------------------------------------

    /**
     * Bloque la requête si le jeton CSRF est absent ou invalide.
     */
    private function verifierCsrf(string $retour): void
    {
        if (!Csrf::verifier($_POST['_csrf'] ?? null)) {
            Session::flash('danger', 'Session expirée. Merci de réessayer.');
            Http::redirect($retour);
        }
    }
}

<?php

/**
 * =====================================================================
 *  App\Core\Auth — état de connexion
 * ---------------------------------------------------------------------
 *  Une seule source de vérité pour « suis-je connecté ? ».
 *  Les contrôleurs interrogent cette classe, jamais $_SESSION directement.
 *
 *  CE QUI EST STOCKÉ EN SESSION
 *    utilisateur_id  -> l'identifiant en base (jamais le mot de passe)
 *    pseudo          -> pour l'affichage dans l'en-tête
 *
 *  Tout le reste (droits, statistiques) est relu en base à chaque
 *  requête : une donnée de session peut mentir, la base non.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const CLE_ID     = 'utilisateur_id';
    private const CLE_PSEUDO = 'pseudo';

    /**
     * Ouvre la session authentifiée.
     * session_regenerate_id() est INDISPENSABLE ici : sans lui, un
     * identifiant de session volé avant la connexion devient valide
     * après (fixation de session).
     */
    public static function connecter(int $id, string $pseudo): void
    {
        Session::regenerate();
        Csrf::renouveler();

        Session::set(self::CLE_ID, $id);
        Session::set(self::CLE_PSEUDO, $pseudo);
    }

    public static function estConnecte(): bool
    {
        return is_int(Session::get(self::CLE_ID));
    }

    public static function utilisateurId(): ?int
    {
        $id = Session::get(self::CLE_ID);

        return is_int($id) ? $id : null;
    }

    public static function pseudo(): ?string
    {
        $pseudo = Session::get(self::CLE_PSEUDO);

        return is_string($pseudo) ? $pseudo : null;
    }

    /**
     * Barrière des pages privées : à appeler en première ligne du
     * contrôleur. Pas de session valide = redirection immédiate.
     */
    public static function exigerConnexion(): void
    {
        if (!self::estConnecte()) {
            Session::flash('info', 'Connecte-toi pour accéder à cette page.');

            Http::redirect('/connexion');
        }
    }

    public static function deconnecter(): void
    {
        Session::destroy();
    }
}

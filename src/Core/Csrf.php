<?php

/**
 * =====================================================================
 *  App\Core\Csrf — protection contre les requêtes forgées (CSRF)
 * ---------------------------------------------------------------------
 *  LE PROBLÈME
 *  Un site malveillant peut faire envoyer un formulaire à ton site
 *  depuis le navigateur de la victime (déjà connectée). Le navigateur
 *  ajoute automatiquement le cookie de session : le serveur croit que
 *  c'est un vrai clic.
 *
 *  LA PARADE
 *  Un jeton secret, propre à la session, glissé dans chaque formulaire.
 *  Le site tiers ne peut pas le connaître (il ne peut pas lire la page).
 *  À la réception, on compare. Pas de jeton = requête rejetée.
 *
 *  hash_equals() compare en temps constant : impossible de deviner le
 *  jeton en mesurant le temps de réponse (attaque temporelle).
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const CLE_SESSION = '_csrf_token';
    private const NOM_CHAMP   = '_csrf';

    /** Retourne le jeton de la session, en le créant au premier appel. */
    public static function jeton(): string
    {
        if (empty($_SESSION[self::CLE_SESSION])) {
            $_SESSION[self::CLE_SESSION] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION[self::CLE_SESSION];
    }

    /** Champ caché à insérer dans TOUT formulaire en écriture. */
    public static function champ(): string
    {
        return sprintf(
            '<input type="hidden" name="%s" value="%s">',
            self::NOM_CHAMP,
            htmlspecialchars(self::jeton(), ENT_QUOTES, 'UTF-8')
        );
    }

    /** Vrai si le jeton reçu correspond à celui de la session. */
    public static function verifier(mixed $jetonRecu): bool
    {
        if (!is_string($jetonRecu) || $jetonRecu === '') {
            return false;
        }

        $attendu = $_SESSION[self::CLE_SESSION] ?? '';

        if (!is_string($attendu) || $attendu === '') {
            return false;
        }

        return hash_equals($attendu, $jetonRecu);
    }

    /** Régénère le jeton (à faire après une connexion réussie). */
    public static function renouveler(): void
    {
        unset($_SESSION[self::CLE_SESSION]);
    }
}

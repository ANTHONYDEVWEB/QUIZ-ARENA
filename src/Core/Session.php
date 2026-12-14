<?php

/**
 * =====================================================================
 *  App\Core\Session — gestion de session sécurisée
 * ---------------------------------------------------------------------
 *  Une session, c'est le "bracelet d'entrée" du visiteur : un identifiant
 *  stocké dans un cookie, auquel le serveur associe des données
 *  (utilisateur connecté, jeton CSRF, messages flash).
 *
 *  Les options de cookie ci-dessous sont des protections réelles :
 *    httponly -> le cookie est invisible pour JavaScript (anti-XSS)
 *    samesite -> le cookie n'est pas envoyé depuis un autre site (anti-CSRF)
 *    secure   -> HTTPS uniquement (activé automatiquement en production)
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private const CLE_FLASH = '_flash';

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,                 // expire à la fermeture du navigateur
            'path'     => '/',
            'httponly' => true,              // inaccessible à document.cookie
            'samesite' => 'Lax',             // pas envoyé depuis un site tiers
            'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);

        session_start();
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Enregistre un message à afficher à la PROCHAINE page.
     * Type attendu : success | danger | info (classes CSS .alert-*).
     */
    public static function flash(string $type, string $message): void
    {
        $_SESSION[self::CLE_FLASH][] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    /**
     * Récupère les messages puis les supprime : ils ne s'affichent
     * qu'une seule fois, même si l'utilisateur recharge la page.
     *
     * @return array<int, array{type: string, message: string}>
     */
    public static function prendreFlashes(): array
    {
        $messages = $_SESSION[self::CLE_FLASH] ?? [];
        unset($_SESSION[self::CLE_FLASH]);

        return is_array($messages) ? $messages : [];
    }

    /**
     * À appeler à la connexion : un nouvel identifiant de session empêche
     * l'exploitation d'un identifiant volé avant l'authentification
     * (attaque par fixation de session).
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'],
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            );
        }

        session_destroy();
    }
}

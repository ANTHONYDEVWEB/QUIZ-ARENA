<?php

/**
 * =====================================================================
 *  App\Core\Database — connexion PDO unique
 * ---------------------------------------------------------------------
 *  POURQUOI UNE CLASSE ?
 *    - une seule connexion par requête HTTP (pas 12 ouvertures)
 *    - les réglages de sécurité sont écrits UNE fois, pas dans
 *      chaque contrôleur (c'est là qu'on oublie de les mettre)
 *    - on ne peut pas instancier la classe : on passe par Database::pdo()
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    /** La connexion est stockée ici après la première utilisation. */
    private static ?PDO $instance = null;

    /** Constructeur privé : interdit le "new Database()". */
    private function __construct()
    {
    }

    /**
     * Retourne la connexion PDO, en la créant au premier appel.
     */
    public static function pdo(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $config = require BASE_PATH . '/config/config.php';
        $db     = $config['db'];

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            $db['port'],
            $db['name'],
            $db['charset']
        );

        try {
            self::$instance = new PDO($dsn, $db['user'], $db['pass'], [
                // Une erreur SQL lève une exception au lieu d'échouer en silence.
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,

                // Les résultats arrivent en tableau associatif : $ligne['pseudo'].
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

                // false = vraies requêtes préparées côté serveur MySQL.
                // C'est la protection de fond contre l'injection SQL.
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // On ne transmet jamais le message brut à l'utilisateur :
            // il contient le nom d'utilisateur et la structure de la base.
            throw new RuntimeException(
                'La connexion à la base de données a échoué.',
                0,
                $e
            );
        }

        return self::$instance;
    }
}

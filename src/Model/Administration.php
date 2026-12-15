<?php

/**
 * =====================================================================
 *  App\Model\Administration — requêtes réservées aux administrateurs
 * ---------------------------------------------------------------------
 *  Regroupées ici pour une raison simple : ce sont les seules requêtes
 *  qui touchent aux comptes DES AUTRES. Les isoler rend le contrôle
 *  d'accès plus facile à vérifier.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

final class Administration
{
    /**
     * @return array<int, array{id: int, pseudo: string, role: string, date_creation: string, derniere_connexion: string|null, parties: int, meilleur: int}>
     */
    public static function tousLesUtilisateurs(): array
    {
        $sql = 'SELECT u.id, u.pseudo, u.role, u.date_creation, u.derniere_connexion,
                       COUNT(p.id)               AS parties,
                       COALESCE(MAX(p.score), 0) AS meilleur
                FROM utilisateur u
                LEFT JOIN partie p ON p.id_utilisateur = u.id
                GROUP BY u.id, u.pseudo, u.role, u.date_creation, u.derniere_connexion
                ORDER BY u.id';

        $utilisateurs = [];

        foreach (Database::pdo()->query($sql)->fetchAll() as $ligne) {
            $utilisateurs[] = [
                'id'                 => (int) $ligne['id'],
                'pseudo'             => (string) $ligne['pseudo'],
                'role'               => (string) $ligne['role'],
                'date_creation'      => (string) $ligne['date_creation'],
                'derniere_connexion' => $ligne['derniere_connexion'] !== null
                    ? (string) $ligne['derniere_connexion']
                    : null,
                'parties'            => (int) $ligne['parties'],
                'meilleur'           => (int) $ligne['meilleur'],
            ];
        }

        return $utilisateurs;
    }

    /** Vrai si l'utilisateur est administrateur (relu en base, pas en session). */
    public static function estAdmin(int $idUtilisateur): bool
    {
        $requete = Database::pdo()->prepare(
            'SELECT role FROM utilisateur WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $idUtilisateur]);

        return $requete->fetchColumn() === 'admin';
    }

    /** Supprime un compte. Les parties suivent (ON DELETE CASCADE). */
    public static function supprimer(int $idUtilisateur): void
    {
        $requete = Database::pdo()->prepare('DELETE FROM utilisateur WHERE id = :id');
        $requete->execute(['id' => $idUtilisateur]);
    }

    /** Réinitialise le mot de passe d'un compte (haché, jamais en clair). */
    public static function reinitialiserMotDePasse(int $idUtilisateur, string $nouveauMotDePasse): void
    {
        $requete = Database::pdo()->prepare(
            'UPDATE utilisateur SET mot_de_passe_hash = :hash WHERE id = :id'
        );

        $requete->execute([
            'hash' => password_hash($nouveauMotDePasse, PASSWORD_DEFAULT),
            'id'   => $idUtilisateur,
        ]);
    }

    /** Change le rôle d'un compte. */
    public static function changerRole(int $idUtilisateur, string $role): void
    {
        if (!in_array($role, ['joueur', 'admin'], true)) {
            return;
        }

        $requete = Database::pdo()->prepare('UPDATE utilisateur SET role = :role WHERE id = :id');
        $requete->execute(['role' => $role, 'id' => $idUtilisateur]);
    }

    /**
     * @return array{id: int, pseudo: string, role: string}|null
     */
    public static function parId(int $idUtilisateur): ?array
    {
        $requete = Database::pdo()->prepare(
            'SELECT id, pseudo, role FROM utilisateur WHERE id = :id LIMIT 1'
        );
        $requete->execute(['id' => $idUtilisateur]);

        $ligne = $requete->fetch();

        if ($ligne === false) {
            return null;
        }

        return [
            'id'     => (int) $ligne['id'],
            'pseudo' => (string) $ligne['pseudo'],
            'role'   => (string) $ligne['role'],
        ];
    }
}

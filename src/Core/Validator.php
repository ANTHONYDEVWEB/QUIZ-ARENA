<?php

/**
 * =====================================================================
 *  App\Core\Validator — validation centralisée des formulaires
 * ---------------------------------------------------------------------
 *  POURQUOI CENTRALISER ?
 *  Parce qu'on valide TOUJOURS côté serveur, même si le navigateur
 *  valide déjà (attribut required, type="email"…). Le HTML se
 *  contourne en 10 secondes avec les outils de développement.
 *
 *  Usage :
 *      $v = new Validator();
 *      $v->requis('pseudo', $pseudo, 'Le pseudo est obligatoire.')
 *        ->longueurEntre('pseudo', $pseudo, 3, 20, '3 à 20 caractères.');
 *
 *      if (!$v->valide()) { ... $v->erreurs() ... }
 *
 *  Les erreurs sont indexées par nom de champ : la vue peut les
 *  afficher au bon endroit, sous le bon input.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    /** @var array<string, string> */
    private array $erreurs = [];

    public function requis(string $champ, string $valeur, string $message): self
    {
        if (trim($valeur) === '') {
            $this->erreurs[$champ] ??= $message;
        }

        return $this;
    }

    public function longueurEntre(string $champ, string $valeur, int $min, int $max, string $message): self
    {
        // mb_strlen compte les caractères, strlen compterait les octets :
        // « é » vaut 1 caractère mais 2 octets en UTF-8.
        $longueur = function_exists('mb_strlen')
            ? mb_strlen($valeur, 'UTF-8')
            : strlen($valeur);

        if ($valeur !== '' && ($longueur < $min || $longueur > $max)) {
            $this->erreurs[$champ] ??= $message;
        }

        return $this;
    }

    public function longueurMin(string $champ, string $valeur, int $min, string $message): self
    {
        $longueur = function_exists('mb_strlen')
            ? mb_strlen($valeur, 'UTF-8')
            : strlen($valeur);

        if ($valeur !== '' && $longueur < $min) {
            $this->erreurs[$champ] ??= $message;
        }

        return $this;
    }

    public function regex(string $champ, string $valeur, string $motif, string $message): self
    {
        if ($valeur !== '' && preg_match($motif, $valeur) !== 1) {
            $this->erreurs[$champ] ??= $message;
        }

        return $this;
    }

    /** Vérifie que deux valeurs sont identiques (mot de passe + confirmation). */
    public function identiques(string $champ, string $valeur, string $confirmation, string $message): self
    {
        if ($valeur !== $confirmation) {
            $this->erreurs[$champ] ??= $message;
        }

        return $this;
    }

    /** Ajoute une erreur qui ne dépend pas d'un champ (erreur générale). */
    public function ajouter(string $champ, string $message): self
    {
        $this->erreurs[$champ] ??= $message;

        return $this;
    }

    public function valide(): bool
    {
        return $this->erreurs === [];
    }

    /** @return array<string, string> */
    public function erreurs(): array
    {
        return $this->erreurs;
    }
}

<?php

/**
 * =====================================================================
 *  App\Controller\QuizController — le moteur de jeu
 * ---------------------------------------------------------------------
 *  jouer()     GET  /quiz/{id}            affiche la question courante
 *  repondre()  POST /quiz/{id}/repondre   enregistre la réponse
 *  suivant()   POST /quiz/{id}/suivant    passe à la question suivante
 *  resultat()  GET  /resultat/{id}        écran de fin
 *
 *  PRINCIPE : la progression vit en SESSION (question courante, réponses
 *  déjà données). La base garde la trace définitive (partie + réponses).
 *
 *  Tout POST se termine par une REDIRECTION (patron POST-Redirect-GET) :
 *  rafraîchir la page ne rejoue donc jamais la réponse.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Http;
use App\Core\Session;
use App\Core\View;
use App\Model\Partie;
use App\Model\Question;
use App\Model\Quiz;
use Throwable;

final class QuizController
{
    /** Temps accordé par question, en secondes. */
    private const TEMPS_PAR_QUESTION = 45;

    private const NB_QUESTIONS = 10;

    private const CLE_SESSION = 'quiz_en_cours';

    // -----------------------------------------------------------------
    //  JOUER
    // -----------------------------------------------------------------

    public function jouer(string $id): void
    {
        Auth::exigerConnexion();

        $idQuiz = (int) $id;
        $quiz   = Quiz::parId($idQuiz);

        if ($quiz === null) {
            $this->introuvable();

            return;
        }

        $etat = Session::get(self::CLE_SESSION);

        // Aucune partie en cours pour CE quiz -> on en démarre une.
        if (!is_array($etat) || (int) ($etat['id_quiz'] ?? 0) !== $idQuiz) {
            $etat = $this->demarrer($idQuiz);
        }

        $total = count($etat['questions']);

        if ($total === 0) {
            Session::flash('danger', 'Ce quiz ne contient aucune question.');
            Http::redirect('/categories');
        }

        // Toutes les questions ont été traitées -> résultats
        if ((int) $etat['index'] >= $total) {
            Http::redirect('/resultat/' . (int) $etat['id_partie']);
        }

        $idQuestion = (int) $etat['questions'][(int) $etat['index']];
        $question   = Question::parId($idQuestion);

        if ($question === null) {
            $this->introuvable();

            return;
        }

        $reponse = $etat['reponses'][$idQuestion] ?? null;

        // Temps restant pour cette question
        $ecoule  = time() - (int) $etat['debut_question'];
        $restant = max(0, self::TEMPS_PAR_QUESTION - $ecoule);

        View::render('quiz/play', [
            'title'            => $quiz['titre'],
            'quiz'             => $quiz,
            'question'         => $question,
            'propositions'     => Question::propositions($idQuestion),
            'reponse'          => is_array($reponse) ? $reponse : null,
            'numero'           => (int) $etat['index'] + 1,
            'total'            => $total,
            'derniere'         => ((int) $etat['index'] + 1) >= $total,
            'tempsParQuestion' => self::TEMPS_PAR_QUESTION,
            'secondesRestantes' => $restant,
        ]);
    }

    // -----------------------------------------------------------------
    //  RÉPONDRE
    // -----------------------------------------------------------------

    public function repondre(string $id): void
    {
        Auth::exigerConnexion();

        $idQuiz = (int) $id;
        $etat   = $this->etatValide($idQuiz);

        if (!Csrf::verifier($_POST['_csrf'] ?? null)) {
            Session::flash('danger', 'Session expirée. Le quiz reprend où tu en étais.');
            Http::redirect('/quiz/' . $idQuiz);
        }

        $idQuestion    = (int) ($etat['questions'][(int) $etat['index']] ?? 0);
        $idProposition = isset($_POST['proposition_id']) ? (int) $_POST['proposition_id'] : 0;
        $idPartie      = (int) $etat['id_partie'];

        // Déjà répondu ? On ne réécrit rien : la réponse est verrouillée.
        if (isset($etat['reponses'][$idQuestion])) {
            Http::redirect('/quiz/' . $idQuiz);
        }

        $ecoule  = time() - (int) $etat['debut_question'];
        $tempsMs = max(0, $ecoule) * 1000;

        // ---- Temps dépassé : la réponse n'est pas comptée -------------
        if ($ecoule > self::TEMPS_PAR_QUESTION) {
            Partie::enregistrerReponse($idPartie, $idQuestion, null, false, self::TEMPS_PAR_QUESTION * 1000);

            $etat['reponses'][$idQuestion] = [
                'id_proposition' => null,
                'correcte'       => false,
                'id_bonne'       => 0,
                'libelle_bonne'  => '',
                'temps_ecoule'   => true,
            ];

            Session::set(self::CLE_SESSION, $etat);
            Http::redirect('/quiz/' . $idQuiz);
        }

        if ($idProposition <= 0) {
            Http::redirect('/quiz/' . $idQuiz);
        }

        // ---- Vérification CÔTÉ SERVEUR --------------------------------
        $verification = Question::verifier($idQuestion, $idProposition);

        // null = la proposition n'appartient pas à cette question
        if ($verification === null) {
            Session::flash('danger', 'Réponse invalide.');
            Http::redirect('/quiz/' . $idQuiz);
        }

        Partie::enregistrerReponse(
            $idPartie,
            $idQuestion,
            $idProposition,
            $verification['correcte'],
            $tempsMs
        );

        $etat['reponses'][$idQuestion] = [
            'id_proposition' => $idProposition,
            'correcte'       => $verification['correcte'],
            'id_bonne'       => $verification['id_bonne'],
            'libelle_bonne'  => $verification['libelle_bonne'],
            'temps_ecoule'   => false,
        ];

        Session::set(self::CLE_SESSION, $etat);

        Http::redirect('/quiz/' . $idQuiz);
    }

    // -----------------------------------------------------------------
    //  SUIVANT
    // -----------------------------------------------------------------

    public function suivant(string $id): void
    {
        Auth::exigerConnexion();

        $idQuiz = (int) $id;
        $etat   = $this->etatValide($idQuiz);

        if (!Csrf::verifier($_POST['_csrf'] ?? null)) {
            Http::redirect('/quiz/' . $idQuiz);
        }

        $idQuestion = (int) ($etat['questions'][(int) $etat['index']] ?? 0);

        // Pas de saut de question : il faut avoir répondu
        if (!isset($etat['reponses'][$idQuestion])) {
            Http::redirect('/quiz/' . $idQuiz);
        }

        $etat['index']          = (int) $etat['index'] + 1;
        $etat['debut_question'] = time();

        Session::set(self::CLE_SESSION, $etat);

        // Fin du quiz : on clôture la partie
        if ((int) $etat['index'] >= count($etat['questions'])) {
            $idPartie = (int) $etat['id_partie'];
            $duree    = time() - (int) $etat['debut'];

            Partie::terminer($idPartie, max(0, $duree));
            Session::forget(self::CLE_SESSION);

            Http::redirect('/resultat/' . $idPartie);
        }

        Http::redirect('/quiz/' . $idQuiz);
    }

    // -----------------------------------------------------------------
    //  RÉSULTAT
    // -----------------------------------------------------------------

    public function resultat(string $id): void
    {
        Auth::exigerConnexion();

        $partie = Partie::parId((int) $id);

        if ($partie === null) {
            $this->introuvable();

            return;
        }

        // On ne consulte que SES résultats
        if ($partie['id_utilisateur'] !== Auth::utilisateurId()) {
            Session::flash('danger', 'Ce résultat ne t\'appartient pas.');
            Http::redirect('/tableau-de-bord');
        }

        View::render('quiz/resultat', [
            'title'   => 'Résultat',
            'partie'  => $partie,
            'quiz'    => Quiz::parId($partie['id_quiz']),
            'details' => Partie::details($partie['id']),
        ]);
    }

    // -----------------------------------------------------------------
    //  OUTILS
    // -----------------------------------------------------------------

    /** Démarre une partie : tirage aléatoire + création en base. */
    private function demarrer(int $idQuiz): array
    {
        $questions = Question::tirerIds($idQuiz, self::NB_QUESTIONS);

        $idUtilisateur = Auth::utilisateurId();

        if ($idUtilisateur === null) {
            Http::redirect('/connexion');
        }

        $idPartie = Partie::creer($idUtilisateur, $idQuiz, count($questions));

        $etat = [
            'id_partie'      => $idPartie,
            'id_quiz'        => $idQuiz,
            'questions'      => $questions,
            'index'          => 0,
            'reponses'       => [],
            'debut'          => time(),
            'debut_question' => time(),
        ];

        Session::set(self::CLE_SESSION, $etat);

        return $etat;
    }

    /** Récupère l'état de session, ou renvoie vers le quiz. */
    private function etatValide(int $idQuiz): array
    {
        $etat = Session::get(self::CLE_SESSION);

        if (!is_array($etat) || (int) ($etat['id_quiz'] ?? 0) !== $idQuiz) {
            Http::redirect('/quiz/' . $idQuiz);
        }

        return $etat;
    }

    private function introuvable(): void
    {
        http_response_code(404);
        View::render('404', ['title' => 'Quiz introuvable']);
    }
}

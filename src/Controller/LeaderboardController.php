<?php

/**
 * =====================================================================
 *  App\Controller\LeaderboardController
 * ---------------------------------------------------------------------
 *  index()      GET /classement            classement général + podium
 *  parQuiz()    GET /classement/quiz/{id}  scores d'un quiz précis
 *
 *  Conformément au TP : « j'accède à la liste des scores de chaque quiz,
 *  ainsi qu'à la liste des utilisateurs y ayant participé, et de leur
 *  meilleur score respectif ».
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\View;
use App\Model\Classement;
use App\Model\Quiz;

final class LeaderboardController
{
    public function index(): void
    {
        $classement = Classement::general();

        // Le podium = les trois premiers. Les autres suivent dans le tableau.
        $podium = array_slice($classement, 0, 3);

        // On retire les 3 premiers de la liste pour ne pas les afficher deux fois
        $reste = array_slice($classement, 3);

        // Où suis-je classé ?
        $maPosition = null;
        $monId      = Auth::utilisateurId();

        foreach ($classement as $ligne) {
            if ($ligne['id'] === $monId) {
                $maPosition = $ligne;
                break;
            }
        }

        View::render('classement/index', [
            'title'      => 'Classement',
            'podium'     => $podium,
            'reste'      => $reste,
            'totalJoueurs' => count($classement),
            'maPosition' => $maPosition,
            'quizJoues'  => Classement::quizJoues(),
        ]);
    }

    public function parQuiz(string $id): void
    {
        $idQuiz = (int) $id;
        $quiz   = Quiz::parId($idQuiz);

        if ($quiz === null) {
            http_response_code(404);
            View::render('404', ['title' => 'Quiz introuvable']);

            return;
        }

        View::render('classement/quiz', [
            'title'      => 'Classement — ' . $quiz['titre'],
            'quiz'       => $quiz,
            'classement' => Classement::parQuiz($idQuiz),
        ]);
    }
}

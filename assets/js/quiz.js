/* =====================================================================
   QUIZ ARENA — quiz.js
   ---------------------------------------------------------------------
   Deux comportements seulement, et l'application reste utilisable
   sans JavaScript (le bouton « Valider » existe dans <noscript>) :
     1. compte à rebours par question
     2. envoi immédiat du formulaire dès qu'une réponse est choisie
        -> la page revient avec le vert / rouge, comme demandé
   ===================================================================== */

(function () {
    'use strict';

    const formulaire = document.getElementById('form-reponse');
    if (!formulaire) {
        return;
    }

    /* -----------------------------------------------------------------
       1. COMPTE À REBOURS
       Le vrai contrôle est côté serveur : le PHP recalcule le temps
       écoulé et refuse une réponse arrivée trop tard. Ce minuteur
       n'est là que pour l'affichage et l'envoi automatique.
       ----------------------------------------------------------------- */
    const chrono = document.querySelector('[data-chrono]');

    if (chrono) {
        const affichage = chrono.querySelector('.chrono-num');
        let restant = parseInt(chrono.dataset.chrono, 10);

        if (Number.isNaN(restant)) {
            restant = 0;
        }

        let minuteur = null;

        const tic = function () {
            restant -= 1;

            if (affichage) {
                affichage.textContent = String(Math.max(0, restant));
            }

            if (restant <= 10) {
                chrono.classList.add('is-alert');
            }

            if (restant <= 0) {
                if (minuteur !== null) {
                    window.clearInterval(minuteur);
                }
                // Temps écoulé : on envoie sans réponse.
                // Le serveur enregistrera « pas de réponse ».
                formulaire.submit();
            }
        };

        if (restant > 0) {
            minuteur = window.setInterval(tic, 1000);
        }
    }

    /* -----------------------------------------------------------------
       2. RÉPONSE IMMÉDIATE
       Un clic sur une option envoie le formulaire : la page se recharge
       avec la bonne réponse en vert et la mauvaise en rouge.
       ----------------------------------------------------------------- */
    const options = formulaire.querySelectorAll('input[name="proposition_id"]');

    options.forEach(function (option) {
        option.addEventListener('change', function () {
            formulaire.classList.add('is-envoi');
            formulaire.submit();
        });
    });
})();

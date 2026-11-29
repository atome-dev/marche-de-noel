<?php

/*
|--------------------------------------------------------------------------
| Tombola
|--------------------------------------------------------------------------
|
| Paramètres annuels de la tombola, à mettre à jour chaque année dans ce
| fichier (versionné). Ils figurent dans le courriel envoyé aux gagnants et
| dans la section « Vous avez gagné ! » de la page /tombola.
|
*/

return [

    // Retrait des lots : lieu, période et précisions éventuelles (texte libre).
    'collection' => [
        'place' => 'À l’école, au bureau de l’accueil',
        'when' => 'Du lundi au vendredi, de 8 h 30 à 16 h 30, jusqu’au vendredi 18 décembre',
        'details' => 'Présentez votre ticket gagnant pour retirer votre lot.',
    ],

];

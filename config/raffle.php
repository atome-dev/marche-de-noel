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
    // Laissés vides, la rubrique « Retrait des lots » n'apparaît ni sur la page
    // ni dans le courriel. Exemple : 'place' => 'À l’école, à l’accueil'.
    'collection' => [
        'place' => '',
        'when' => '',
        'details' => '',
    ],

];

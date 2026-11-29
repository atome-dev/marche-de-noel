<?php

return [
    'title' => 'Tombola',
    'description' => '',
    'empty' => 'Aucun lot pour le moment.',
    'number' => 'Lot n° :number',
    'winning_ticket' => 'Ticket gagnant',
    'ticket' => 'Ticket :ticket',
    'ticket_placeholder' => 'N° du ticket',
    'not_drawn' => 'Pas encore tiré',
    'prizes_title' => 'Les lots',

    'winners' => [
        'title' => 'Tickets gagnants',
        'search' => 'Rechercher un ticket',
        'not_found' => 'Le ticket :ticket n’est pas gagnant.',
        'pdf' => 'Télécharger la liste en PDF',
    ],

    'tickets' => [
        'title' => 'Mes tickets',
        'help' => 'Enregistrez vos numéros de tickets : vous recevrez le résultat du tirage par courriel.',
        'label' => 'Numéro ou plage de tickets',
        'placeholder' => '42 ou 101-110',
        'add' => 'Enregistrer',
        'range' => ':first → :last',
        'count' => '{1} :count ticket|[2,*] :count tickets',
        'remove' => 'Retirer',
        'empty' => 'Aucun ticket enregistré pour le moment.',
        'help_after_draw' => 'Le tirage a eu lieu : enregistrez vos numéros pour savoir aussitôt si vous avez gagné.',
        'no_win' => 'Aucun de vos tickets n’a gagné cette fois-ci. Merci pour votre participation !',
        'errors' => [
            'invalid' => 'Saisissez un numéro (42) ou une plage (101-110).',
            'order' => 'Le premier numéro de la plage doit être le plus petit.',
            'too_many' => 'Une plage compte au plus :max tickets.',
            'already' => 'Ces tickets sont déjà dans votre liste.',
        ],
    ],

    'won' => [
        'title' => 'Vous avez gagné !',
        'line' => 'Ticket :ticket : :label (lot n° :number)',
    ],

    'mail' => [
        'subject_winner' => ':name : vous avez gagné à la tombola !',
        'subject_thanks' => ':name : résultat de la tombola',
        'greeting' => 'Bonjour :first_name,',
        'winner_intro' => 'Le tirage de la tombola a eu lieu et vous avez gagné :',
        'collection_title' => 'Retrait des lots',
        'thanks_intro' => 'Le tirage de la tombola a eu lieu. Aucun de vos tickets n’a gagné cette fois-ci, mais un grand merci pour votre participation : elle soutient les projets de l’école.',
        'action' => 'Voir les résultats',
    ],

    'draw' => [
        'finish' => 'Tirage terminé, prévenir les participants',
        'confirm' => '{1} Déclarer le tirage terminé ? :count participant recevra le résultat par courriel. Les corrections faites ensuite ne seront pas renvoyées.|[2,*] Déclarer le tirage terminé ? :count participants recevront le résultat par courriel. Les corrections faites ensuite ne seront pas renvoyées.',
        'progress' => ':notified / :total participants prévenus',
        'waiting' => 'Le bouton « Tirage terminé » apparaîtra dès qu’un participant aura enregistré ses tickets.',
        'invalid_tickets' => 'Corrigez ces tickets gagnants, qui ne sont pas de simples numéros, avant de déclarer le tirage terminé : :tickets',
        'toasts' => [
            'finished' => 'Tirage terminé : les participants vont recevoir le résultat par courriel.',
        ],
    ],

    'collected' => [
        'badge' => 'Récupéré',
        'mark' => 'Marquer récupéré',
        'undo' => 'Annuler la récupération',
        'undo_confirm' => 'Le lot du ticket :ticket n’a pas été récupéré ?',
    ],

    'pdf' => [
        'number' => 'lot :number',
        'collected' => 'récupéré',
    ],

    'draft' => [
        'badge' => 'Liste en préparation',
        'help' => 'Le numéro d’un lot est sa position dans la liste : classez les lots du plus important (n° 1) au moins important. Une fois la liste validée, les numéros sont figés.',
        'validate' => 'Valider la liste',
        'confirm' => 'Valider la liste ? Les numéros des lots seront figés et ne pourront plus être modifiés. Les lots ajoutés ensuite prendront les numéros suivants.',
    ],

    'validated' => [
        'badge' => 'Liste validée',
        'help' => 'Les numéros sont figés. Tout nouveau lot prend le numéro suivant. Le jour du tirage, saisissez le numéro du ticket gagnant de chaque lot.',
    ],

    'form' => [
        'new' => 'Nouveau lot',
        'placeholder' => 'Description du lot',
        'add' => 'Ajouter',
        'label' => 'Description du lot',
        'move_up' => 'Monter',
        'move_down' => 'Descendre',
        'drag' => 'Déplacer',
        'delete_confirm' => 'Supprimer le lot « :label » ?',
    ],

    'toasts' => [
        'saved' => 'Enregistré.',
        'validated' => 'La liste est validée : les numéros sont figés.',
    ],
];

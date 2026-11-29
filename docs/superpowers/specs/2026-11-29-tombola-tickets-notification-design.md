# Tombola : déclaration des tickets et notification après le tirage (édition 2027)

## Intention

Les personnes qui ont acheté des tickets de tombola les déclarent sur `/tombola`. Après le tirage, le site les prévient automatiquement par courriel, gagnantes ou non. But : qu'aucun lot ne reste sans propriétaire faute d'avoir consulté la liste, et remercier tous les participants.

## Objectifs

- Une personne **connectée** déclare ses tickets : numéros isolés et plages (carnets).
- Quand un responsable déclare le tirage terminé, **chaque déclarant** reçoit un courriel :
  - gagnant : les lots gagnés, leurs tickets, et où et quand les retirer ;
  - non gagnant : un message de remerciement.
- L'envoi est fiable : ni doublon, ni oubli, reprise après coupure.

## Hors périmètre

- Visiteurs sans compte : ils consultent les résultats publics mais ne déclarent rien.
- Vente ou contrôle des tickets : le site ne vérifie pas qu'un ticket déclaré a été acheté.
- Notification au fil de l'eau pendant le tirage.
- Relance pour les lots non récupérés.

## À éviter absolument

- Prévenir à tort un gagnant : l'envoi ne part qu'au clic « Tirage terminé », une fois la liste vérifiée.
- Envoyer deux fois le même courriel à une personne.
- Montrer les tickets d'une personne à d'autres.

## Contraintes

- Laravel 13, Livewire 4 classique, Flux, Pest, textes dans `lang/fr/raffle.php`.
- Courriels via Mailjet (déjà configuré). Aucun envoi n'utilise de file d'attente aujourd'hui, et aucun worker ne tourne sur Forge.
- RGPD : données effacées par la purge, ajoutées aux instantanés (`SnapshotStore::TABLES`), décrites sur `/donnees-personnelles`.
- Mobile d'abord.

## Approches envisagées pour l'envoi

| Approche | Avantages | Inconvénients |
|---|---|---|
| A. Envoi synchrone au clic | Simple, comme les relances des responsables | 100 à 250 courriels, soit 1 à 2 min : risque d'expiration de la page et d'envoi partiel sans suivi |
| **B. Planificateur, par lots (retenue)** | Fiable, reprenable, avancement visible, rien à installer sur Forge | Délai d'une minute au plus |
| C. File d'attente Laravel + worker | Outil standard | Processus à lancer et surveiller sur Forge pour un envoi par an |

**Choix de l'utilisateur : B.**

## Décisions de l'utilisateur

- Moment de l'envoi : au clic d'un responsable sur « Tirage terminé, prévenir les participants », jamais au fil de la saisie.
- Destinataires : tous les déclarants, gagnants (lots) et non gagnants (remerciement).
- Saisie : numéros isolés **et** plages.
- Doublons : un même ticket peut être déclaré par plusieurs personnes ; toutes sont prévenues.
- Réservé aux personnes connectées.
- Déclaration possible à tout moment, avant ou après le tirage.

## Conception

### Données

- **`raffle_tickets`** : `id`, `user_id` (clé étrangère, suppression en cascade avec le compte), `first` et `last` (entiers non signés, `first <= last` ; un ticket isolé a `first = last`), `notified_at` (nullable), horodatages.
- **`raffle_draws`** : une seule ligne, `finished_at`, `finished_by` (utilisateur, nullable, `nullOnDelete`). L'absence de ligne signifie « tirage non terminé ». *(Choix du constructeur : il n'existe pas de table de réglages, et l'état « liste validée » est déduit des lots.)*
- Les deux tables sont ajoutées à `SnapshotStore::TABLES` et à la purge.

### Rapprochement

- Les tickets déclarés et `raffle_prizes.winning_ticket` sont comparés comme des entiers : seuls les chiffres comptent et les zéros en tête sont ignorés (« 0042 » = 42).
- Un ticket gagnant non numérique ne correspond à aucune déclaration.
- Le rapprochement d'un ticket gagnant `n` avec une déclaration : `first <= n <= last`.
- Logique dans une classe `App\Raffle\TicketMatcher` (testée unitairement) : pour un utilisateur, la liste des lots gagnés avec le ticket concerné.

### Saisie (bloc « Mes tickets » sur `/tombola`)

- Visible seulement pour les personnes connectées, au-dessus des résultats.
- Un champ unique accepte `42` ou une plage `101-110` (tolère les espaces, `–` et `à`). Validation : nombres entiers positifs, `first <= last`, **plage de 500 tickets au plus** *(proposition)*.
- Liste des déclarations de la personne, triée par `first`, chacune supprimable. Une plage affiche son nombre de tickets.
- Une déclaration déjà couverte entièrement par une autre de la même personne est refusée (« déjà déclaré ») ; les chevauchements partiels sont acceptés tels quels. *(Choix du constructeur.)*
- **La saisie reste ouverte à tout moment, avant comme après le tirage** (décision de l'utilisateur). Une fois le tirage terminé, le bloc affiche en plus le résultat de la personne : lots gagnés, ou « Aucun de vos tickets n'a gagné ».
- Une déclaration faite **après** la fin du tirage n'envoie pas de courriel : la personne voit son résultat aussitôt à l'écran (et un message si elle gagne), et la déclaration est marquée « prévenue » dès sa création. *(Choix du constructeur : la personne est déjà sur la page, et l'on évite un courriel par ticket ajouté.)*
- Personne d'autre ne voit les tickets déclarés, pas même les responsables. *(Proposition, non contredite.)*

### Fin du tirage et envoi

- Bouton « Tirage terminé, prévenir les participants » pour `manage-raffle`. Il n'apparaît que si la liste est validée et qu'au moins un ticket gagnant est saisi. Une confirmation indique le nombre de participants à prévenir.
- Le clic crée la ligne `raffle_draws`. L'action n'est possible qu'une fois.
- Commande `php artisan marche:raffle-notify`, planifiée chaque minute (`withoutOverlapping`) : si le tirage est terminé, elle prend au plus `RAFFLE_NOTIFY_BATCH` utilisateurs (50 par défaut, dans `config/marche.php`) ayant des déclarations avec `notified_at` nul. Pour chacun, elle envoie le courriel, puis marque toutes ses déclarations `notified_at = now()`. Un échec d'envoi pour une personne est consigné et n'arrête pas les autres ; la personne reste « à prévenir » et sera retentée à la minute suivante.
- Après le clic, la page affiche aux responsables l'avancement : « 120 / 210 participants prévenus ».
- Les tickets gagnants restent modifiables après le clic, mais aucun nouvel envoi n'a lieu. *(Choix du constructeur ; à signaler dans l'aide du bouton.)*

### Courriels

- Un seul Mailable `RaffleResult` à deux variantes : gagnant (lots, tickets, informations de retrait) ou remerciement. *(Choix du constructeur : un seul gabarit.)*
- Informations de retrait (lieu, dates, texte) dans **`config/raffle.php`**, versionné, à mettre à jour chaque année comme `config/trees.php`.
- Le courriel contient un lien vers `/tombola`.
- Les lots déjà récupérés (`collected_at`) ne figurent pas dans le courriel (décision de l'utilisateur). Une personne dont tous les lots gagnés sont déjà récupérés ne reçoit aucun courriel et est marquée « prévenue ». *(Choix du constructeur : le message de remerciement « aucun ticket gagnant » serait faux.)*

### Page « Données personnelles »

- Ajouter : tickets de tombola déclarés (numéros), visibles par la personne seule, utilisés pour le courriel de résultat, effacés avec le compte et à la purge.

## Tests attendus

- Unitaires : analyse de la saisie (numéro, plage, formats tolérés, refus) ; `TicketMatcher` (zéros en tête, plages, ticket non numérique, doublon entre deux personnes).
- Fonctionnels : saisie réservée aux connectés ; isolement entre personnes ; saisie toujours ouverte après le tirage, sans courriel pour une déclaration tardive ; bouton réservé à `manage-raffle` et unique ; la commande envoie gagnant et remerciement (`Mail::fake`), respecte la taille du lot, ne renvoie jamais à une personne déjà prévenue, reprend après un échec ; purge et instantanés.

## Laissé au constructeur

- Disposition exacte du bloc et des messages, libellés dans `lang/fr/raffle.php`.
- Mise à jour de `CLAUDE.md` (section Tombola) et de `.env.example` (`RAFFLE_NOTIFY_BATCH`).

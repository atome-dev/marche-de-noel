# Tombola : déclaration des tickets et notification — plan de développement

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal :** les personnes connectées déclarent leurs tickets de tombola sur `/tombola`, et un courriel de résultat (lots gagnés ou remerciement) leur est envoyé par le planificateur après le clic « Tirage terminé ».

**Architecture :** deux tables (`raffle_tickets`, `raffle_draws`). Des classes de domaine dans `app/Raffle` : analyse de la saisie, rapprochement, déclarations, tirage. Le composant Livewire existant `App\Livewire\Raffle\Index` reçoit le bloc « Mes tickets » et le bouton de fin. La commande `marche:raffle-notify` est planifiée chaque minute et envoie des paquets de `marche.raffle.notify_batch` courriels.

**Tech Stack :** Laravel 13, Livewire 4 (classique), Flux UI Pro, Pest, Mailjet (SMTP).

**Spec :** `docs/superpowers/specs/2026-11-29-tombola-tickets-notification-design.md`

## Global Constraints

- Livewire 4 classique : classe + vue Blade séparées ; aucun SFC.
- Tous les textes dans `lang/fr/raffle.php` (courriels compris) ; aucune chaîne en dur.
- `env()` uniquement dans `config/*.php` ; nouveau paramètre `RAFFLE_NOTIFY_BATCH` (défaut 50) dans `config/marche.php` et `.env.example`.
- Informations de retrait dans `config/raffle.php` (versionné, à mettre à jour chaque année).
- Plage déclarée : 500 tickets au plus ; zéros en tête ignorés ; numéros uniquement.
- Toute nouvelle table est ajoutée à `SnapshotStore::TABLES` (parents d'abord) et à `Purge::TABLES` (enfants d'abord).
- Tests Pest unitaires et fonctionnels pour chaque tâche ; `vendor/bin/pint --dirty --format agent` avant chaque commit.
- Interface mobile d'abord, police Raleway (déjà en place).

## Review Focus

1. Ticket gagnant saisi avec zéros ou espaces (« 0042 ») et déclaration « 42 » : la personne doit être prévenue comme gagnante. Test dans la tâche 2.
2. Une personne déclare des tickets puis supprime son compte avant l'envoi : aucun courriel, aucune erreur dans la commande (la cascade supprime ses tickets). Test dans la tâche 5.
3. Le responsable clique deux fois (double clic, deux onglets) : une seule ligne `raffle_draws`, un seul envoi. Test dans la tâche 4.
4. Mailjet échoue pour une adresse : les autres personnes du paquet sont prévenues, la personne en échec est retentée au passage suivant. Test dans la tâche 5.
5. Saisie à la française (« 101 à 110 », « 101 – 110 », espaces) : elle est acceptée comme une plage. Test dans la tâche 1.

---

### Task 1 : modèle des tickets et analyse de la saisie

**Files :**
- Create : migration `create_raffle_tickets_table` ; `app/Models/RaffleTicket.php` ; `database/factories/RaffleTicketFactory.php` ; `app/Raffle/TicketInput.php`
- Modify : `app/Models/User.php` (relation `raffleTickets(): HasMany`)
- Test : `tests/Unit/Raffle/TicketInputTest.php`

**Interfaces :**
- Produces :
  - table `raffle_tickets` : `id`, `user_id` (FK `users`, `cascadeOnDelete`), `first` et `last` (`unsignedInteger`), `notified_at` (timestamp nullable), timestamps ; index (`first`, `last`).
  - `RaffleTicket` : fillable `user_id, first, last, notified_at` ; cast `notified_at` en datetime ; `user(): BelongsTo` ; `count(): int` (`last - first + 1`) ; `covers(int $ticket): bool`.
  - `TicketInput::parse(string $input): array{0: int, 1: int}`, qui lève `Illuminate\Validation\ValidationException` (clé `ticket`) si la saisie est invalide.
  - `TicketInput::MAX_RANGE = 500`.
  - `TicketInput::normalize(string $ticket): ?int` : chiffres uniquement après `trim`, sinon `null` ; zéros en tête ignorés.

- [ ] **Step 1 : tests unitaires de `TicketInput`**

```php
test('a single number', fn () => expect(TicketInput::parse(' 0042 '))->toBe([42, 42]));
test('ranges in several spellings', function (string $input) {
    expect(TicketInput::parse($input))->toBe([101, 110]);
})->with(['101-110', '101 - 110', '101–110', '101 à 110', '101 a 110']);
test('invalid input is refused', function (string $input) {
    expect(fn () => TicketInput::parse($input))->toThrow(ValidationException::class);
})->with(['', 'abc', '110-101', '1-501', '-5', '12-', 'A-042']);
test('a range of 500 tickets is accepted', fn () => expect(TicketInput::parse('1-500'))->toBe([1, 500]));
test('normalize', function () {
    expect(TicketInput::normalize('0042'))->toBe(42)
        ->and(TicketInput::normalize(' 7 '))->toBe(7)
        ->and(TicketInput::normalize('000'))->toBe(0)
        ->and(TicketInput::normalize('A12'))->toBeNull();
});
```

- [ ] **Step 2 : lancer les tests** : `php artisan test --compact tests/Unit/Raffle/TicketInputTest.php`. Résultat attendu : FAIL (classe absente).
- [ ] **Step 3 : écrire la migration, le modèle, la factory et `TicketInput`.** Expression régulière : `^(\d+)\s*(?:[-–—]|à|a)\s*(\d+)$` ou `^(\d+)$`, insensible à la casse. Messages : `raffle.tickets.errors.invalid`, `raffle.tickets.errors.order`, `raffle.tickets.errors.too_many` (avec `:max`).
- [ ] **Step 4 : relancer les tests** et la migration (`php artisan migrate`). Résultat attendu : PASS.
- [ ] **Step 5 : commit** « Tombola : modèle des tickets déclarés et analyse de la saisie ».

### Task 2 : rapprochement des tickets et des lots

**Files :**
- Create : `app/Raffle/TicketMatcher.php`
- Test : `tests/Unit/Raffle/TicketMatcherTest.php` (utilise `RefreshDatabase`, comme les autres tests unitaires qui touchent la base ; à défaut, le placer dans `tests/Feature/Raffle/`)

**Interfaces :**
- Consumes : `RaffleTicket`, `TicketInput::normalize`, `RafflePrize`.
- Produces : `TicketMatcher::winsFor(User $user): Collection<int, array{prize: RafflePrize, ticket: int}>`, triée par ticket. Elle charge les lots une seule fois par instance, pour qu'un passage de la commande n'interroge les lots qu'une fois (instance réutilisée).

- [ ] **Step 1 : tests**
  - `a declared single ticket matches a winning ticket with leading zeros` : déclaration 42, lot gagnant `'0042'` ; une victoire, ticket 42.
  - `a range matches every winning ticket inside it` : plage 101–110, gagnants `'101'`, `'110'`, `'111'` ; deux victoires.
  - `a non numeric winning ticket never matches` : gagnant `'A-42'`, déclaration 42 ; aucune victoire.
  - `two people declaring the same ticket both win` : les deux utilisateurs obtiennent le même lot.
  - `prizes without winning ticket are ignored`.
- [ ] **Step 2 : lancer les tests.** Résultat attendu : FAIL.
- [ ] **Step 3 : implémenter `TicketMatcher`.** Gagnants normalisés : `[int ticket => RafflePrize]`, en ignorant les `null`. Pour chaque déclaration de l'utilisateur, garder les gagnants compris dans `first..last`, puis dédoublonner par lot.
- [ ] **Step 4 : relancer les tests.** Résultat attendu : PASS.
- [ ] **Step 5 : commit** « Tombola : rapprochement des tickets déclarés et des lots ».

### Task 3 : bloc « Mes tickets » sur `/tombola`

**Files :**
- Create : `app/Raffle/TicketDeclarations.php`
- Modify : `app/Livewire/Raffle/Index.php` ; `resources/views/livewire/raffle/index.blade.php` ; nouveau partiel `resources/views/livewire/raffle/partials/my-tickets.blade.php` ; `lang/fr/raffle.php`
- Test : `tests/Feature/Raffle/RaffleTicketsTest.php`

**Interfaces :**
- Consumes : `TicketInput::parse`, `TicketMatcher::winsFor`, `RaffleTicket`.
- Produces :
  - `TicketDeclarations::add(User $user, string $input): RaffleTicket` : lève une `ValidationException` (clé `ticket`) si la saisie est invalide ou déjà couverte entièrement par une déclaration de la même personne (`raffle.tickets.errors.already`).
  - Composant : propriété `public string $ticketInput = ''` ; actions `addTicket(TicketDeclarations $declarations): void` et `removeTicket(int $ticketId): void` ; computed `myTickets` (déclarations de l'utilisateur, triées par `first`) et `myWins`.
- Toutes les actions exigent `auth()->check()` (sinon 403). La saisie reste ouverte à tout moment (décision de l'utilisateur, 2026-11-29). `removeTicket` ne vise que les tickets de l'utilisateur (`auth()->user()->raffleTickets()->findOrFail()`).

- [ ] **Step 1 : tests fonctionnels**
  - `guests do not see the my tickets block and cannot add tickets` : `get(route('raffle.index'))->assertDontSee(__('raffle.tickets.title'))` ; `Livewire::test(Index::class)->set('ticketInput', '42')->call('addTicket')->assertForbidden()`.
  - `a volunteer declares a number and a range` : après `42` puis `101-110`, deux lignes ; la vue affiche `101 → 110` et `10 tickets` (via `trans_choice`).
  - `an invalid entry shows an error` : `abc`, puis `assertHasErrors('ticketInput')`.
  - `a range already covered by the same person is refused, another person may declare it` : `101-110` puis `105`, refusé ; un second utilisateur déclare `105`, accepté.
  - `a volunteer only sees and removes their own tickets` : `removeTicket` sur le ticket d'un autre, 404 ; `assertDontSee` du numéro d'autrui.
- [ ] **Step 2 : lancer les tests.** Résultat attendu : FAIL.
- [ ] **Step 3 : implémenter `TicketDeclarations`, puis les actions et le partiel.** Dans `addTicket`, transformer la `ValidationException` de clé `ticket` en erreur sur `ticketInput`. Le partiel n'est inclus que pour `@auth`, au-dessus du bloc « Tickets gagnants ». Il contient un formulaire `wire:submit="addTicket"` (champ `inputmode="numeric"`, aide « Un numéro ou une plage, par exemple 101-110 »), puis la liste des déclarations avec un bouton de suppression.
- [ ] **Step 4 : relancer les tests de la tombola** : `php artisan test --compact tests/Feature/Raffle`. Résultat attendu : PASS.
- [ ] **Step 5 : commit** « Tombola : déclaration des tickets par les personnes connectées ».

### Task 4 : fin du tirage

**Files :**
- Create : migration `create_raffle_draws_table` ; `app/Models/RaffleDraw.php` ; `app/Raffle/Draw.php`
- Modify : `app/Raffle/TicketDeclarations.php` (`isOpen`) ; `app/Livewire/Raffle/Index.php` ; vues de la tombola ; `lang/fr/raffle.php`
- Test : `tests/Feature/Raffle/RaffleDrawTest.php`

**Interfaces :**
- Produces :
  - table `raffle_draws` : `id`, `finished_at` (timestamp), `finished_by` (FK `users`, nullable, `nullOnDelete`), timestamps.
  - `Draw::isFinished(): bool`.
  - `Draw::finish(User $by): bool` : crée la ligne dans une transaction avec `lockForUpdate`. Renvoie `false` si le tirage est déjà terminé ou si aucun lot n'a de ticket gagnant.
  - `Draw::progress(): array{notified: int, total: int}` : nombre d'utilisateurs distincts ayant des déclarations ; parmi eux, ceux dont toutes les déclarations ont `notified_at`.
  - Composant : action `finishDraw(Draw $draw): void` (`manage-raffle`, toast `raffle.draw.toasts.finished`) ; computed `drawProgress` (null si le tirage n'est pas terminé).
- `TicketDeclarations::add()` : si le tirage est terminé, la déclaration est créée avec `notified_at = now()` (aucun courriel ; résultat affiché aussitôt, toast `raffle.tickets.toasts.won` si elle gagne).

- [ ] **Step 1 : tests**
  - `only raffle managers and admins can finish the draw` : un bénévole et un visiteur reçoivent 403 ; un responsable réussit.
  - `the draw cannot be finished without any winning ticket`.
  - `finishing twice creates a single draw` : appeler `finishDraw` deux fois ; `RaffleDraw::count()` vaut 1.
  - `declarations stay open after the draw and show the result at once` : après la fin, `addTicket('105')` réussit, la déclaration a `notified_at` renseigné, et le bloc affiche « Le ticket 105 gagne : Vélo (lot n° 3) » ; une personne sans gain voit `raffle.tickets.no_win` ; `removeTicket` fonctionne.
  - `managers see the notification progress` : après le clic, la page affiche « 0 / 2 participants prévenus ».
- [ ] **Step 2 : lancer les tests.** Résultat attendu : FAIL.
- [ ] **Step 3 : implémenter.** Le bouton « Tirage terminé, prévenir les participants » se place dans l'encadré des responsables. Il n'apparaît que si la liste est validée, qu'un ticket gagnant est saisi et que le tirage n'est pas terminé. Son `wire:confirm` annonce le nombre de participants (`raffle.draw.confirm`, `:count`) et rappelle qu'une correction ultérieure ne sera pas renvoyée.
- [ ] **Step 4 : relancer les tests.** Résultat attendu : PASS.
- [ ] **Step 5 : commit** « Tombola : fin du tirage par les responsables ».

### Task 5 : courriels et envoi par le planificateur

**Files :**
- Create : `config/raffle.php` ; `app/Mail/RaffleResult.php` ; `resources/views/mail/raffle-result.blade.php` ; `app/Raffle/ResultNotifier.php` ; `app/Console/Commands/NotifyRaffleResults.php`
- Modify : `config/marche.php` (`'raffle' => ['notify_batch' => max(1, (int) env('RAFFLE_NOTIFY_BATCH', 50))]`) ; `.env.example` ; `routes/console.php` ; `lang/fr/raffle.php`
- Test : `tests/Feature/Raffle/RaffleNotifyTest.php`

**Interfaces :**
- Consumes : `Draw::isFinished`, `TicketMatcher::winsFor`.
- Produces :
  - `config/raffle.php` : `collection` (lieu, dates et texte libre du retrait, en français).
  - `RaffleResult(User $user, Collection $wins)` : un seul Mailable avec deux sujets, `raffle.mail.subject_winner` si `$wins` n'est pas vide, sinon `raffle.mail.subject_thanks`. Il reprend la mise en forme des courriels existants (`resources/views/mail/partials`) et contient un lien vers `route('raffle.index')`.
  - `ResultNotifier::run(int $limit): int` : nombre de personnes prévenues. Ne fait rien si le tirage n'est pas terminé. Sélectionne au plus `$limit` utilisateurs ayant une déclaration avec `notified_at` nul. Pour chacun, dans un `try` : `Mail::to($user)->send(...)`, puis met `notified_at` sur toutes ses déclarations. En cas d'exception : `report($e)`, puis personne suivante.
  - Commande `marche:raffle-notify` (`--limit`, défaut `config('marche.raffle.notify_batch')`). Elle affiche le nombre de personnes prévenues et le nombre restant.
  - `routes/console.php` : `Schedule::command('marche:raffle-notify')->everyMinute()->withoutOverlapping();`
- Un seul Mailable à deux sujets, comme le prévoit la spec.

- [ ] **Step 1 : tests** (avec `Mail::fake()`)
  - `nothing is sent before the draw is finished`.
  - `winners and other participants each receive one result mail` : un gagnant (sujet « gagnant », le libellé du lot et `config('raffle.collection.place')` dans le rendu) et un non gagnant (sujet « remerciement ») ; `Mail::assertSentCount(2)`.
  - `a person is never notified twice` : lancer la commande deux fois ; deux envois au total.
  - `the batch limit is respected` : trois participants, `--limit=2` ; deux envois, puis un au passage suivant.
  - `a failing address is retried later without blocking the others` : faire échouer l'envoi pour une adresse (transport ou Mailable simulé qui lève une exception) ; les autres sont marqués, l'adresse en échec garde `notified_at` nul.
  - `a deleted account is not notified` : supprimer l'utilisateur après la fin du tirage ; aucun envoi, aucune erreur.
  - `the command is scheduled every minute` : `Schedule::events()` contient `marche:raffle-notify`.
- [ ] **Step 2 : lancer les tests.** Résultat attendu : FAIL.
- [ ] **Step 3 : implémenter la config, le Mailable, `ResultNotifier`, la commande et la planification.** Ajouter `RAFFLE_NOTIFY_BATCH=50`, avec son commentaire, dans `.env.example`.
- [ ] **Step 4 : relancer les tests.** Résultat attendu : PASS.
- [ ] **Step 5 : commit** « Tombola : courriel de résultat envoyé par lots après le tirage ».

### Task 6 : RGPD, purge, instantanés et documentation

**Files :**
- Modify : `app/Console/Commands/Purge.php` (`raffle_tickets` et `raffle_draws` avant `users`) ; `app/Snapshots/SnapshotStore.php` (après `raffle_prizes`, `users` étant déjà avant) ; `lang/fr/privacy.php` (sections `data`, `access` et `retention`) ; `CLAUDE.md` (section Tombola et instantanés) ; `resources/views/livewire/raffle/index.blade.php`, si nécessaire, pour un lien vers la page des données personnelles
- Test : `tests/Feature/Raffle/RaffleTest.php` (purge) ; tests des instantanés existants

- [ ] **Step 1 : tests**
  - Compléter `the purge deletes the prizes` : il couvre aussi `RaffleTicket` et `RaffleDraw`.
  - `snapshots include the raffle tickets and the draw` : suivre le modèle des tests existants de `SnapshotStore`.
  - `the privacy page mentions the raffle tickets` : `get(route('privacy'))->assertSee(...)`, avec le texte ajouté.
- [ ] **Step 2 : lancer les tests.** Résultat attendu : FAIL.
- [ ] **Step 3 : implémenter.** Texte de la page « Données personnelles » : « Tickets de tombola déclarés (numéros) : visibles par vous uniquement, utilisés uniquement pour vous envoyer le résultat du tirage, effacés avec votre compte et lors de la purge annuelle. »
- [ ] **Step 4 : lancer les tests de la tombola, de la purge et des instantanés** : `php artisan test --compact tests/Feature/Raffle`, puis `php artisan test --compact --filter='Snapshot|Purge|Privacy'`. Résultat attendu : PASS. Demander ensuite à l'utilisateur de lancer toute la suite.
- [ ] **Step 5 : vérifier l'affichage sur mobile** du bloc « Mes tickets » et du bouton de fin (capture en 390 px, données de démonstration).
- [ ] **Step 6 : commit** « Tombola : tickets déclarés dans la purge, les instantanés et la page données personnelles ».

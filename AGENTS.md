# Repository instructions

## Podejście do zadań i weryfikacja jakości

Przy każdym prompcie zadaniowym, zwłaszcza pierwszym, rozpoczynającym konwersację, agent zawsze przed podjęciem pracy zadaje sobie cztery pytania:

- Co zrobiłby najlepszy fachowiec?
- Od jakiego sensownego materiału by zaczął?
- Jakich narzędzi i metod by użył?
- Co poza tobą i mną pokaże, że wynik jest dobry?

Odpowiedzi wykorzystuj do wyboru podejścia, źródeł, narzędzi i metod oraz ustalenia obiektywnych kryteriów odbioru (np. testów, pomiarów, porównania ze źródłem lub niezależnej weryfikacji). Dobieraj zakres działań i weryfikacji proporcjonalnie do zadania; nie poprzestawaj na własnej ocenie ani akceptacji użytkownika, gdy dostępne są wiarygodne dowody jakości.

## Wersjonowanie i changelog

- Przed zmianą kodu lub przygotowaniem wydania przeczytaj `docs/agent/versioning.md`.
- Agent klasyfikuje całe wydanie według SemVer, aktualizuje `CHANGELOG.md` w tej samej zmianie i uzasadnia numer; nie podbija wersji na każdy commit ani etap wdrożenia. Tagi są niezmienne, a zasady wersjonowania nie zastępują zgody na publikację.

## Routed agent documentation

- When a task requires investigating a coherent application area that is not covered by an existing routed agent document, create a focused `docs/agent/<area>.md` after understanding that area and add a concise routing entry to the main `AGENTS.md` under a relevant “Read only when relevant” section. Record durable architecture, contracts, workflows, constraints, validation, and recurring pitfalls; omit transient incident details and facts already obvious from the code.
- Before modifying an area covered by a routed agent document, read that document. When the change alters the area's behavior, contracts, structure, workflow, constraints, validation, or durable operating knowledge, update the routed document in the same change and keep its link in `AGENTS.md` accurate.

## MCP and model efficiency

- At the start of a task, check whether an available MCP server can perform the requested external operation directly. Prefer that MCP server when it can perform the exact operation safely; otherwise use the appropriate local or supported method.
- For local repository Git operations, use the Local Workspace MCP: use `get_branch_state` for compact branch/worktree state and `publish_commit` for publishing an exact approved HEAD to `origin`. GitHub MCP must not receive or access local filesystem paths; use it only for GitHub API operations such as issues, pull requests, branch/commit verification, and Actions.
- Prefer purpose-built MCP methods that return compact structured results. Request only fields needed for the next decision, and do not repeat the same state check through both MCP and shell unless independent verification is materially required.
- For an approved commit-and-publish flow, call `get_branch_state` once before committing, create the commit locally, then call `publish_commit` with the exact full HEAD SHA. A successful `publish_commit` result with matching local/remote SHA and divergence `0/0` is the final publication verification; do not follow it with another fetch, GitHub commit lookup, or branch check unless the result is inconsistent or the user explicitly requests independent verification.
- For an explicitly approved multi-branch publication, call `publish_release_flow` once with the exact source branch, exact source HEAD SHA, and ordered target branches. Treat its per-stage verified SHA results as final. Do not repeat PR, branch, commit, or merge verification with other GitHub tools unless the result is inconsistent or the user explicitly requests independent verification.
- For direct database operations, use the applicable available database MCP server first. Use another supported method only when MCP is unavailable or cannot perform the exact operation.
- For long-running database copy, dump, restore, or comparison operations, start the job and wait for its completion without continuous status polling. Do not make the first status check before about ten minutes unless an error, timeout, cancellation, or a user request requires it.
- Before executing a simple, mostly mechanical MCP task (for example a Git push, GitHub deployment, database backup, restore, or comparison) on a high-cost model, suggest `gpt-5.6-luna` with low reasoning effort, if available, and wait for the user's explicit decision to switch or continue on the current model.
- Before beginning a complex task on a low-cost model, suggest `gpt-5.6-sol` with at least medium reasoning effort, if available, and wait for the user's explicit decision to switch or continue on the current model.

## Source of truth

- Git remote `origin` is the sole source of truth for code and branches. Publish code changes only to `origin` by default, using the applicable available MCP server first; use another supported method only when MCP is unavailable or cannot perform the exact operation.
- The `gitea` remote is a backup code repository. Do not fetch, compare, push, synchronize code, or create/update issues there unless the user explicitly requests that exact Gitea action. Use Gitea only for its wiki when relevant.
- When issue work is needed, use GitHub as the issue tracker and the available GitHub MCP server to read, create, update, and verify issues. Creating or updating an issue still requires the user's explicit approval.
- Before editing, inspect the current branch, worktree, relevant implementation, and focused tests. Preserve unrelated changes.
- Do not commit, push, merge, deploy, create/update issues, or modify issue state without explicit approval for the exact repository, remote, branch, commit, and external action.
- Run focused validation and `git diff --check` after changes.

## Usunięte rekordy (`ghost`)

- `ghost = true` oznacza usunięcie logiczne. Takie rekordy nie należą do zwykłych wyników, list, treści, słowników, opcji formularzy/filtrów, wyszukiwania ani liczników. Warunki stosuj w zapytaniach przed paginacją, także dla relacji. Model i `Base\Dictionary` nie filtrują ich automatycznie; klient musi przekazać warunek. Zachowuj osobny kontrakt niezmiennej historii i jawnie uprawnionego audytu. Szczegóły: `docs/agent/dictionaries.md`.

## Read only when relevant

- Test kandydata i weryfikacja rzeczywistego lockfile: `docs/agent/consumer-contracts.md`.

- Cache modeli, słowników i tras oraz zgodność adapterów konsumenta: `docs/agent/model-cache.md`.

- Przy aktualizacji PHP fabryki zachowują sygnaturę Laminas z opcjonalnym
  `?array $options = null`. CI sprawdza składnię źródeł i widoków na obu
  wersjach interpretera. Zachowanie biblioteki sprawdzaj w środowisku MVC.

- Przelewy24, transport, podpisane powiadomienia oraz weryfikacja kolejnych sesji: `docs/agent/payment-provider.md`.
- Magazyn tożsamości MVC/API, logowanie hasłem/Google, konta techniczne, wildcard uprawnień i eksport CSV: `docs/agent/auth-rbac-exports.md`.

- Akcje wierszy, domyślny dropdown admina, odczytowe „Pokaż”, kliknięcie/Enter, RBAC, własne partiale i menu bez obcinania: `docs/agent/table-row-actions.md`. Admin domyślnie używa jednego menu; nowa lista wymaga rzeczywistej akcji podglądu w kontrolerze modułu, jego trasy, uprawnień i breadcrumbs. Wspólny renderer Base nie zastępuje tych elementów.

- Akcje masowe tabel, `allowMassActions`/`massActions`, pola formularza i atomowy zapis grupy: `docs/agent/mass-actions.md`. W updateMass zgłaszaj zmianę generacji na PDO gatewaya przed commit, klasyczny cache czyść po commit. Sprawdzaj całą zablokowaną selekcję przed pierwszym zapisem; pusta wartość nie oznacza automatycznie wyczyszczenia.

- Wybór kolumn paginatorów, `headersMapping.defaultVisible/selectable`, sesyjne preferencje i kontrakt AJAX/CSRF: `docs/agent/paginator-columns.md`.

- Aktualizacja Bootstrap/jQuery admina, współdzielone partiale `base/*`, sortowanie AJAX i zależności JS: `docs/agent/admin-view-dependencies.md`. Base nie dostarcza bibliotek przeglądarkowych; sortowanie używa natywnego JSON.parse i bezpiecznych literałów JS, z izolacją wielu tabel. Zachowaj odbiorców spoza admina.

- Listy PDO, prototyp wiersza, nawigacja paginatora, górny/dolny pasek, mobilny wybór strony i rozmiaru, autoryzacja zapisu preferencji oraz limity odczytu starych sesji, pojedynczy rząd czterech skrótów: `docs/agent/paginator-navigation.md`.

- Podgląd `base/show`, mobilne etykiety/wartości i rozdzielenie podglądów od tabel wyników: `docs/agent/record-details.md`.

- Model dictionaries, filtered labels, dictionary cache keys or SQL92 quoting warnings: `docs/agent/dictionaries.md`.
  Klucz cache musi uwzględniać model, pole wartości, pola etykiety, separator, język i warunki; nie przywracaj klucza opartego wyłącznie o SELECT/nazwę.

- Typ oferty Usługa/Produkt, wybór przed dodawaniem, dozwolone subkategorie, lokalizacja i cennik zależny od typu: `docs/agent/offer-types.md`.

- Archiwum wysyłek i wynik transportu poczty: `docs/agent/mail.md`.
- Symfony Console signatures, consumer overrides or scheduled command compatibility: `docs/agent/commands.md`.
- Image body parsing, extensionless upload files, EXIF metadata, GD resizing, or WebP support: `docs/agent/images.md`.

## Task branch workflow

- A read-only audit does not require changing branches or synchronizing the checkout. Record the inspected revision; apply the branch workflow below before implementation. Report documentation drift without automatic edits when the user requested read-only work.

- Never run `git clone` or `git worktree add` merely to start, continue, or isolate a task. Work in the user-selected existing repository; creating another checkout or worktree requires explicit user approval.
- This repository uses only `master` as its base and integration branch; do not create or expect `develop` or `release/*` branches. Unless the user explicitly names a different base, start every new task by switching the current existing checkout to local `master` and aligning it with `origin/master`.
- Before switching branches, inspect the current branch and worktree. If there are staged, unstaged, or untracked changes, do not commit, push, stash, discard, or carry them onto another branch automatically. Summarize their purpose and scope from `git status`, a diff summary, and only the focused diff needed to explain them. Then present a numbered prompt: (1) finish them on the current branch, with separate commit/push approval; (2) stash them, including untracked files, under a descriptive label; (3) continue the new task on the current branch as an explicit exception; or (4) provide another instruction as free text. Wait for the user's choice.
- After the worktree is resolved, run `git fetch origin`, verify that `origin/master` exists, switch to local `master`, and update it only by fast-forward (`git pull --ff-only origin master`). If `master` is ahead or divergent, stop and ask the user how to establish the base; never merge, rebase, reset, or force-update it by assumption. Confirm local `master` and `origin/master` have the same SHA before branching.
- Use the repository's issue-branch convention for issue work. Without an issue, create `task/<short-kebab-case-description>` from `master`; if that name exists, append the lowest available numeric suffix. Never use `master/...`, because it conflicts with the existing `master` ref.
- After the user accepts the implementation, the work must be integrated into `master` through the GitHub workflow. If the acceptance does not explicitly authorize the exact push, pull request, and merge, request that approval first. Never commit directly to `master`, and do not deploy automatically.

- Opcjonalny powrót do rodzica w `base/navigation`, resolver aplikacji i deduplikacja linków: `docs/agent/admin-view-dependencies.md`.

- Początkowy stan accordionu filtra oraz dolne paski nawigacji/formularza: `docs/agent/admin-view-dependencies.md`. Renderer nie waliduje świeżego GET; błędny POST musi pozostać rozwinięty.

## Formularze i walidacja

- W pustym selekcie pokazuj `-- Wybierz --`, gdy użytkownik wskazuje wartość, albo `-- Wszystkie --`, gdy pusty filtr obejmuje wszystkie dostępne wartości. Ta sama zasada dotyczy multiselectów. Nazwa pola pozostaje w etykiecie.

- Przed zmianą dowolnego formularza, jego walidacji, kontraktu błędów API lub komunikatów przeczytaj `docs/agent/form-validation.md`. Zachowaj zgodność reguł Angular/API oraz wszystkie błędy przy polach bez dublowania nad formularzem oraz pojedyncze komunikaty ogólne; sam toast nie wystarcza.

## Bezpieczeństwo tekstu użytkownika

- XSS, kodowanie tekstu, URL-e użytkownika i reprezentacja opisu oferty: `docs/agent/text-security.md`.

- Każde widoczne kryterium filtra paginatora jest opcjonalne. Zachowaj walidację podanych wartości oraz CSRF/pól technicznych. Regresje muszą obejmować jawne puste wartości z POST, nie tylko pominięte pola; kontrakt: `docs/agent/form-validation.md`.


- W pierwszej kolejności używaj wspólnych widoków, klas i metod Base. Brakującą funkcję dodawaj jako reużywalne rozszerzenie/opcję Base zamiast kopiować implementację w module. Wszystkie tabelaryczne wyniki paginatorów admina muszą korzystać z `base/table`; różnice domenowe konfiguruj przez `ViewConfig::setTableOptions()` i `setTableActionsPartial()`. Partiale komórek/akcji nie mogą powielać struktury tabeli ani nawigacji.

## Zapis tekstów

- Używaj zwykłego `-` (U+002D), nie długiej pauzy U+2014, także w pustych opcjach VAT. Zasady kodu, dokumentacji i danych: `docs/agent/text-conventions.md`.

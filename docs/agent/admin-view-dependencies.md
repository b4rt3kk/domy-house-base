# Kontrakty widoków Base a aktualizacja bibliotek admina

Stan implementacji 2026-10-18. Base jest biblioteką
PHP i partiali, nie osobnym panelem ani właścicielem dystrybucji Bootstrap/jQuery.
Layout i biblioteki przeglądarkowe należą do aplikacji MVC. W MVC mapa
`view_manager.template_map` wskazuje pliki z zainstalowanego pakietu Composer,
nie lokalnego checkoutu Base. Nie naprawiać tego przez edycję vendor.

## Struktura i kontrakty

- `src/view/partials/paginator.phtml` składa filtr, górną/dolną nawigację
  i listę zgodnie z `Base\Config\Paginator\ViewConfig`.
  Domyślna lista to `base/table`; własne moduły mogą ustawić `setListPartial`.
- `paginator_filter.phtml` używa accordionu BS5 z `data-bs-toggle/target`.
  Zachować inicjalizację danych/filtra przez kontroler i obsługę błędów.
- `paginator_navigation.phtml` oraz delegujący do niego wariant bottom mają
  kontrakt opisany w [paginator-navigation.md](paginator-navigation.md).
  Skrypt inline w `paginator.phtml` używa jQuery AJAX POST do zapisu
  `items_per_page` z `paginatorId`, następnie przeładowuje stronę.
- `table.phtml` renderuje nagłówki, wartości i akcje; inline JS obsługuje
  sortowanie AJAX. Inicjalizuje `ajaxParams` przez natywne `JSON.parse`.
  PHP koduje literały URL/JSON przez `json_encode` z flagami JSON_HEX_*;
  cudzysłowy i zamknięcie script nie mogą przerwać kodu. Zmienne są izolowane
  w funkcji, aby wiele tabel nie powodowało kolizji globalnych let/const.
  Nie przywracać `$.parseJSON` (usunięte w jQuery 4). Zachować payload endpointu.
- `table_actions.phtml`, `table_actions_dropdown.phtml`, `navbar.phtml`
  i `modals/confirm.phtml` używają `data-bs-*`. MVC mapuje modal jako
  `base/modal/confirm`. Nie zastępować ich globalnie atrybutami BS4 tylko
  na potrzeby historycznego motywu. Aktualny admin MVC używa jednego Bootstrap 5.
- Historyczny modal potwierdzenia ma link GET; nie zmieniać przy migracji
  potwierdzanej nawigacji w mutację. Usuwanie wymaga osobnego POST/CSRF,
  zgodnie z kontraktem kontrolera i uprawnień aplikacji.
- `form.phtml`, `form/fieldset.phtml`, `form/element.phtml` odpowiadają za
  renderowanie formularza, etykiet, błędów, kontenerów i przycisków.
  `.form-element-container` jest selektorem logiki pól w MVC; zachować go.
  W katalogu jest też `form_responsive.phtml`; jego istnienie nie oznacza,
  że zastępuje mapowanie `base/form` w aplikacji.
- `show.phtml` renderuje szczegóły, nie tabelę wyników. Klasy
  `record-details*` i kontrakt HTML: [record-details.md](record-details.md).

Akcje wierszy, menu i opcjonalny domyślny podgląd: [table-row-actions.md](table-row-actions.md).

## Granice zmian

Partiale Base mogą mieć odbiorców poza adminem. Aktualizacja panelu nie
upoważnia do globalnej zmiany frontu. Naprawy API JS powinny zachowywać
kompatybilność z obecnymi konsumentami; zmiany wyłącznie wizualne preferują
adminowy CSS/renderer w aplikacji. Nie dodawać do Base globalnego ładowania
Bootstrap/jQuery, drugiej instancji jQuery ani obejścia `$.parseJSON` na stałe.

Samo przejście na Bootstrap 5 nie pozwala usunąć jQuery: tabela i paginator
nadal go wymagają. Wydanie slim bez AJAX jest niezgodne z tym kontraktem.
Zmiana parsera powinna uwzględniać osadzenie JSON w HTML/JS; nie wykonywać
mechanicznej podmiany z pogorszeniem escapowania lub walidacji.

Plan migracji samego motywu, selectpickera, CKEditora i wykresów znajduje się
w dokumentacji właściciela MVC: `docs/agent/admin-library-upgrade.md`.
Po zaakceptowanej zmianie Base należy opublikować jego zatwierdzoną rewizję,
a następnie odświeżyć zależność i `composer.lock` MVC. Lokalna zmiana źródła
Base nie zmienia automatycznie pakietu używanego przez aplikację/obraz.

## Walidacja

Z katalogu MVC można testować bieżący checkout Base bez edycji vendor:

```sh
python3 tools/check-admin-mobile-navigation.py --base-view-root ../domy-house-base/src/view
python3 tools/check-message-center.py --base-view-root ../domy-house-base/src/view
python3 tools/check-admin-libraries.py --base-view-root ../domy-house-base/src/view
```

Testy czytają aktualny manifest bibliotek admina MVC. Test integracyjny
sprawdza realne partiale Base: sortowanie, payload/jeden POST, dwa paski
wielkości strony i wiele tabel na stronie. Obejmuje JSON z cudzysłowami,
backslashem, ampersandem i zamknięciem script, bez modyfikowania vendor.
Mockuje AJAX, więc nie dowodzi działania sesji/endpointów z rzeczywistą bazą.
Nie stanowi także gwarancji zgodności wszystkich pluginów z jQuery 4.
Zmienione PHP sprawdzać składniowo, uruchamiać odpowiednie testy aplikacji
i `git diff --check`.

Źródło usunięcia API: [jQuery 4 upgrade guide](https://jquery.com/upgrade-guide/4.0/).

## Dolne akcje i początkowy stan filtra

`base/navigation` renderuje same linki, bez tła. Widok strony umieszcza je
po całej treści i paginatorze w `bg-body-tertiary p-3`. `base/form` zapewnia
taki dolny box i przyjmuje opcjonalne `navigation` dla powrotów obok submitów;
nie dokładaj drugiego paska nad formularzem.

`base/paginator_filter` nie wywołuje `isValid()` podczas renderowania. Świeży
GET i poprawny zapisany filtr są zwinięte; wyłącznie istniejące komunikaty
walidacji rozwijają accordion. Kontroler waliduje POST przed renderowaniem.
`aria-expanded`, `collapsed` i `show` opisują ten sam stan. Wskaźnik aktywnego
filtra pomija puste kryteria i pola techniczne, lecz zachowuje wartość zero.
Test: `tests/PaginatorFilterViewTest.php` (rzeczywisty partial, GET/POST/CSRF).

## Powrót w partialu navigation

Aplikacja może ustawić na głównym ViewModel `navigation_parent_resolver` jako
callable tablicowy `[obiekt, 'metoda']`. Nie przekazuj Closure ani invokable:
Laminas Variables automatycznie wywołuje obiekty callable bez argumentów.
Partial przekazuje resolverowi tylko dozwolone i widoczne `Page\Mvc[]`;
resolver zwraca stronę rodzica lub null. Base ponownie sprawdza dostęp i warunki,
renderuje „Powrót” jako pierwszy `btn-outline-secondary`, a przed etykietą
`fas fa-angle-double-left me-2` z `aria-hidden=true`. Link o identycznym URL
jest zastępowany, nie dublowany. Kontrakt nie używa referera ani history.back.

Resolver jest opcjonalny; brak konfiguracji zachowuje istniejący renderer.
Aplikacja ustala hierarchię i bezpieczne parametry rodzica oraz ogranicza
konfigurację do admina. Nie rozszerzaj automatycznie paginatora, dropdownów
wierszy, submitów formularzy ani publicznego menu. MVC sprawdza ten kontrakt
rzeczywistym partialem w `AdminParentNavigationTest` (także pusty pasek,
RBAC, deduplikacja, ID rodzica, brak opt-in oraz pozycja ikony).

Budowa drzewa nawigacji, RBAC i breadcrumbs może działać bez bootstrapa MVC. `Base\Navigation\Page\Mvc` pobiera router przy pierwszym `getHref()` lub `getRouter()`. Jawnie przekazany router zachowuje pierwszeństwo. Weryfikuj osobno złożenie URL i operacje na drzewie.

Konsument PSR może zarejestrować `Base\Navigation\PathGenerator`.
`Page\Mvc::getHref()` używa go bez instancji Application i bez
natywnego routera; przekazuje jawne parametry, query i fragment.
Jawnie obliczony resolvedHref oraz jawnie przekazany router zachowują
pierwszeństwo. Generator nie przejmuje ID z bieżącego żądania.


## Profile testów przy migracji platformy

Konsument PHP 8.6 instaluje graf bez Laminas MVC/DB/Form. W tym grafie uruchamiaj `vendor/bin/phpunit --bootstrap vendor/autoload.php -c vendor/bwiechnik/domy-house-base/phpunit-native.xml.dist`. Testuje on natywne kontrakty Base, w tym renderowanie tabeli przez aktualny laminas-view. Zestaw `phpunit-legacy.xml.dist` obejmuje zachowane testy wyłącznie adapterów rollbacku 8.4. Uruchamiaj oba profile jawnie i nie interpretuj braku klasy adaptera jako zaliczonego testu. Odpowiedniki formularzy, filtrów i masowych zapisów PDO sprawdza aplikacja MVC/API w próbach HTTP i PostgreSQL.

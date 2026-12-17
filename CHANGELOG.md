# Changelog

Opis zmian tego repozytorium. 2.0.0 jest uzgodnionym punktem startowym obecnego
stanu, nie rekonstrukcją historii 1.x ani deklaracją napraw otwartych issue audytu.

## [Unreleased]

- #69. Edycja masowa zatwierdza dane i zmianę generacji cache w jednej transakcji. Błąd unieważnienia wycofuje całą edycję.

- Test adaptera P24 sprawdza odczyt i podpisaną weryfikację kolejnych sesji na tej samej instancji bez zmiany publicznego API (#70).

- Duże eksporty PostgreSQL używają kursora i strumienia pliku, z zachowaniem filtrów, kolejności wybranych kolumn i ochrony komórek CSV (#50).
- Konsument może powiązać wersję kluczy współdzielonego cache z zatwierdzonym zapisem i wyłączyć publikację danych transakcji (#60).
- Opisano testowanie dokładnej rewizji Base z autoloaderem i zależnościami konsumenta przed przypięciem jej w lockfile (#62).

- Pusta opcja formularza i pusty selektor kolumn wyświetlają `-- Wybierz --`.

- Rozdzielono natywne testy kontraktów Base od testów klasycznych adapterów Laminas MVC, DB i Form. Native suite obejmuje czytnik słownika, kontekst tras, generator adresów, wybór kolumn, renderer oraz archiwum dostarczane przez konsumenta. Legacy suite zachowuje testy poprzedniego profilu PHP, w tym transakcje mass edit i formularze; nie uruchamia się bez wymaganych bibliotek.

- Opcjonalny generator nazwanych tras konsumenta pozwala wspólnej nawigacji działać bez runtime Laminas MVC, z zachowaniem explicit resolvedHref i routera.

- Nawigacja tabeli może otrzymać jawnie rozwiązany href od konsumenta PSR-7, zachowując wspólny pasek akcji i kontrolę dostępu (#1186 w MVC).

- Sprawdzanie uprawnienia rekordowego bez trybu lub właściciela działa bez ostrzeżeń na PHP 8.6 i zachowuje odmowę dostępu (#1186 w MVC).

- Walidatory identyfikatorów, URL, atrybutu i proporcji obrazu działają z Laminas Validator 2 i 3. NRB oraz AccountNumber sprawdzają tę samą sumę kontrolną rachunku i odrzucają niepoprawne typy bez błędu PHP (#1186 w MVC).

- Generator CSV udostępnia strumień dla raportów PDO/PSR z dotychczasową kolejnością kolumn i ochroną komórek (#1186 w MVC). Bazowe dopasowanie uprawnień wildcard obsługuje też iterator encji PDO.

- Tabela i podgląd rozpoznają pustą referencję słownikową bez ostrzeżenia PHP 8.6. Zachowują historyczne odwzorowanie pustego klucza (#1186 w MVC).

- Słownik modelu może korzystać z odczytu konsumenta bez TableGateway. Klucze cache rozróżniają projekcję i warunki odczytu (#1186 w MVC).

- Akcje i potwierdzenia wspólnej tabeli mogą korzystać z generatora adresów i kolekcji modali bieżącej strony poza MVC (#1186 w MVC).

- Formatter adresu IP koduje historyczny tekst i generuje odnośnik do geolokalizacji wyłącznie dla IPv4 i IPv6 (#1227 w MVC).

- Wspólny paginator obsługuje iterowalne encje z PDO, formularz filtra konsumenta i generowanie adresów akcji rekordu poza MVC (#1186 w MVC).

- Paginator respektuje skonfigurowane rozmiary stron i sortowalne kolumny także przy odczycie starych sesji. Zapis preferencji może zweryfikować token wyrenderowanej listy (#1221 w MVC).

- Błędy komend zachowują status błędu i czas zakończenia. Harmonogram otrzymuje niezerowy kod wyjścia również po błędzie PHP (#1218 w MVC).

- Formularz z opcją Google może zbudować adres autoryzacji bez odczytu konta i ładowania starego adaptera bazy (#1186 w MVC).

- Komendy korzystają z sygnatury `configure(): void` wymaganej przez Symfony Console 8. Tę samą deklarację muszą mieć nadpisujące ją klasy aplikacji (#1186 w MVC).

- Transport poczty może zapisywać archiwum przez interfejs MailArchive konsumenta (#1186 w MVC).

- Adaptery hasła i Google mogą delegować rejestrację wraz z callbackiem do transakcyjnego repozytorium kont konsumenta.

- Strony nawigacji pobierają router przy składaniu adresu. Odczyt drzewa, stanu aktywnego i uprawnień jest dostępny bez uruchamiania MVC (#1186 w MVC).

### Bezpieczeństwo

- Adapter Google deleguje przypisanie identyfikatora do repozytorium GoogleAccounts. Weryfikuje roszczenia dostawcy i zachowuje token dopiero po uwierzytelnieniu (#1203 w MVC).

- Dopasowanie publicznej trasy zachowuje konfigurację wyświetlania błędów PHP (#1199 w MVC).

- Wspólne szablony menu kodują dane linków i oddzielają atrybuty prezentacyjne od obsługi akcji. Pomocniki formatu, słowników i uprawnień działają jako obiekty wywoływalne podczas migracji renderera MVC (#1186, #1194 w MVC).

- Przelewy24 weryfikuje powiadomienie osobno od konfiguracji transportu i sprawdza jego zgodność z zamówieniem. Operacje używają PSR-18 z weryfikacją TLS, ograniczeniem czasu i bez przekierowań. Diagnostyka pomija treści i nagłówki płatności (#1192, #1193 w MVC).

- Zapis tożsamości po udanym logowaniu przeglądarkowym wymaga nowego identyfikatora sesji. Zachowane zostają dane formularza i adres powrotu. API nadal nie zakłada sesji.

### Zmieniono

- Formularze mogą współdzielić sprawdzenie NIP, PESEL i adresu WWW bez zależności od konkretnego frameworka. Dotychczasowe walidatory zachowują kody błędów (#1186 w MVC).

- Odczyt i skalowanie JPEG, PNG i WebP korzystają z PHP i fileinfo. Konsument może usunąć Mimey. Wygenerowane obrazy i pliki bez rozszerzenia podlegają temu samemu sprawdzeniu (#1186 w MVC).

- Rejestr tras dynamicznych udostępnia parametry dopasowania i składanie ścieżek dla API oraz MVC. Adapter MVC korzysta z tego samego rejestru (#1186 w MVC).

- Adaptery hasła i Google mogą odczytywać konto przez wspólny interfejs `AccountReader`, z zachowaniem filtrów dostępu i dotychczasowego modelu dla obecnych konsumentów (#1186 w MVC).

- Fabryki przyjmują kontener PSR-11 i deklarują typ tworzonego obiektu. Przy aktualizacji konsumenta dostosuj również fabryki potomne do sygnatur ServiceManager 3 i 4 (#1186, MAJOR).

- Sesje przeglądarkowe, preferencje panelu, komunikaty i formularze CSRF korzystają z natywnej sesji PHP z zachowaniem formatu poprzedniego obrazu (#1186).

- Skalowanie GD zachowuje wymiary i format obrazu bez wywoływania przestarzałej funkcji imagedestroy na PHP 8.5 i 8.6 (#1186).

- Zmiana niezgodna dla konsumentów Base (#1186, MAJOR przy wydaniu). Logowanie i odczyt tożsamości używają klas Base zamiast laminas-authentication. Konsument aktualizuje klucze usług, typy i pomocnik widoku, a podczas rollbacku przywraca poprzedni lockfile i obraz. Format sesji `Laminas_Auth.session` zostaje zachowany.

- Wysyłka przez Symfony Mailer korzysta z istniejącego zapisu pisma i oznacza wysyłkę dopiero po przyjęciu przez transport. Dotychczasowy interfejs wysyłki Laminas pozostaje dostępny dla starszych konsumentów.

- Pierwszy zapis do nowego pliku logu z włączoną rotacją działa bez ostrzeżenia PHP. Adres połączenia HTTP pochodzi nadal z REMOTE_ADDR.

- Modele, słowniki i trasy mogą używać wspólnej usługi cache dostarczanej przez konsumenta. Starsze aplikacje zachowują obsługę skonfigurowanej fabryki Laminas.

- Fabryki jawnie przyjmują opcjonalną tablicę opcji także na PHP 8.6.
  CI sprawdza składnię źródeł i widoków na PHP 8.2 i 8.6 (MVC #1186).

- Adapter logowania obsługuje natywne bcrypt także po usunięciu pośredniej zależności laminas-crypt. Zachowano koszt, format i weryfikację istniejących haseł.

## [2.3.11] - 2026-11-30

### Bezpieczeństwo

- Google OAuth wymaga jednorazowego stanu sesji przed wymianą kodu; korzysta z Composer-managed league/oauth2-google, bez drugiego SDK (#59).
- Eksport CSV neutralizuje formuły w tekstach i nagłówkach, zachowując kwoty i strukturę pliku (#49).

## [2.3.10] - 2026-11-29

### Naprawiono

- Ikona przycisku Powrót znajduje się po lewej stronie etykiety we wspólnym navigation (#55).

## [2.3.9] - 2026-11-29

### Naprawiono

- Opcjonalny powrót do rodzica we wspólnym `base/navigation`: pierwszy przycisk outline-secondary z ikoną po prawej, bez duplikowania istniejącego linku. Aktywacja przez aplikację; pozostałe layouty zachowują dotychczasową nawigację.

## [2.3.8] - 2026-11-29

### Naprawiono

- Filtr paginatora startuje zwinięty bez walidowania GET i brakującego CSRF; błędy POST rozwijają accordion ze zgodnym ARIA. Opcjonalna nawigacja formularza korzysta ze wspólnego dolnego paska.

## [2.1.0] - 2026-11-27

### Bezpieczeństwo

- Odrzucono logowanie kont technicznych hasłem i Google; OAuth respektuje blokadę i aktywność konta ([#46](https://github.com/b4rt3kk/domy-house-base/issues/46)).
- Naprawiono dopasowanie pełnej nazwy uprawnienia i cytowanie wildcard RBAC ([#47](https://github.com/b4rt3kk/domy-house-base/issues/47)).

### Naprawiono

- Przywrócono eksport CSV bez konfliktu widoczności metody z rodzicem ([#48](https://github.com/b4rt3kk/domy-house-base/issues/48)).
- Zapewniono poprawną hydratację uprawnień wildcard dla encji aplikacji bez interfejsu Countable.
- Dodano regresje hasła, OAuth, zakresów wildcard i eksportu danych/modelu.

Część wspólnego wydania aplikacji 2.1.0. Konsumenci muszą zaktualizować lockfile.

## [2.0.0] - 2026-11-26

### Zmieniono

- Ustanowiono punkt odniesienia 2.0.0 bieżącej biblioteki, bez zmian jej logiki.
- Dodano zasady SemVer i utrzymywania changelogu.
- Usunięto historyczne statyczne pole version z composer.json; wersję określa tag VCS.

Zadanie: #51.


# Uwierzytelnianie, wildcard RBAC i eksport CSV

- `AuthAdapter` odrzuca `is_virtual` przed weryfikacją hasła. Konto techniczne nie
  może mieć sesji użytkownika, także przy poprawnym haśle. Wynik błędu nie zawiera
  tożsamości i wywołuje tylko zdarzenie nieudanego logowania.
- Google OAuth sprawdza konto istniejące i wszystkie `rowPostConditions` przed
  przypisaniem UID/dostawcy lub wywołaniem sukcesu. OAuth nie jest wyjątkiem od
  blokady, aktywności ani technicznego charakteru konta.
- Aplikacja konfiguruje postconditions i usuwa dawne techniczne sesje. Biblioteka
  nie zastępuje kontroli tożsamości przy odczycie JWT przez konsumenta.
- `RbacRolesManager` dopasowuje wildcard do całej nazwy uprawnienia. Cytuje znaki
  regex, a tylko `*` staje się wieloznacznikiem. Nie używaj klucza/indeksu tablicy
  jako nazwy uprawnienia. Do `ResultSet::initialize` przekazuj tablicę tablic danych, zachowując prototyp
  encji. Encja Base nie jest Countable, a Laminas liczy pola pierwszego wiersza.
  Testuj zarówno ArrayObject, jak i rzeczywisty kontrakt AbstractEntity.
- Uprawnienie bazowe bez trybu rekordowego nie nadaje dostępu do rekordu. Tryb `.own` wymaga danych właściciela i zalogowanego użytkownika. Identyfikator właściciela z bazy może być ciągiem cyfr.
- CSV korzysta z `getConfiguredModel`; nie przesłaniaj publicznego `getModel`
  rodzica metodą chronioną o niezgodnej sygnaturze. Eksport zachowuje separator,
  cytowanie i możliwość podania danych lub modelu.
- Regresje: `tests/P1SecurityTest.php`, uruchamiane PHPUnit z autoloaderem
  konsumenta MVC. Testy korzystają z rzeczywistych klas Base, atrap OAuth/modeli
  oraz syntetycznych haseł; nie kontaktują się z zewnętrznym dostawcą.

- Google OAuth korzysta z `league/oauth2-google` z głównego Composera konsumenta. Nie dołączaj drugiego vendora Google SDK. Dane klienta/callback pozostają ustawieniami aplikacji; poprawka nie rotuje sekretów.
- Authorization URL ma losowy 256-bitowy state. W sesji przechowujemy jego skrót, kontekst client ID/callback i ważność 10 minut, maksymalnie pięć prób równoległych. Callback zużywa stan przed wymianą kodu; stan pusty/obcy/wygasły/powtórzony albo brak kodu kończy logowanie bez użycia zapisanego tokena.
- Gdy adapter uprawnień zwraca iterator encji, bazowy odczyt wildcard obsługuje go bez TableGateway. Adapter z wcześniejszym ResultSet zachowuje prototyp wiersza.
- Przy eksporcie przez PSR przekazuj mapę kolumn i iterowalne wiersze do `Generator::openStream`. Zwrócony strumień jest ustawiony na początek, a odpowiedzialność za zamknięcie przejmuje konsument. Pusty raport zawiera wiersz nagłówków.
- CSV chroni także nagłówki. Tekst z prefiksem =,+,-,@ (również po białych znakach) lub początkowym tab/CR/LF otrzymuje apostrof. Liczby PHP i całe dziesiętne zapisy liczb ze znakiem minus pozostają liczbami; wyrażenie -1+2 jest tekstem. Separator, cytowanie i zapisane dane nie zmieniają się. Ochrona dotyczy wygenerowanego pliku; ponowny zapis w arkuszu wymaga zachowania typu tekstowego.
- Regresje: `OAuthStateTest`, `CsvSafetyTest` oraz `P1SecurityTest`. Testy bez sieci i prawdziwych tokenów, uruchamiane autoloaderem MVC. Test kandydata z zależnościami konsumenta opisuje [procedura kontraktów](consumer-contracts.md).

Domyślny adapter hasła działa także bez pakietu `laminas/laminas-crypt`. W tym wariancie Base używa natywnego bcrypt z kosztem 10 i weryfikuje zapisane hasze przez `password_verify`. Dla konsumentów ze starszym pakietem pozostają dostępne poprzednia klasa i adaptery przekazane przez `setCryptClass`. Przy wymianie zależności sprawdź logowanie starym hashem i odczyt nowego przez poprzedni obraz.

Serwis tożsamości ma klucz `Base\Services\Auth\AuthenticationService::class`.
Adapter hasła i Google zwracają `Base\Services\Auth\Result`. Przy aktualizacji
konsumenta zmień rejestrację, jawne typy i fabrykę pomocnika widoku `identity`.
MVC przekazuje do `IdentityStorage` istniejący kontener sesji `Laminas_Auth`.
Pole `session` zawiera ten sam obiekt użytkownika co w poprzednim obrazie.
API i niezależne procesy używają magazynu w pamięci. Przy zmianie biblioteki
testuj odczyt sesji w obie strony i odrzucenie JWT po wylogowaniu.

Magazyn przeglądarkowy rotuje natywny identyfikator sesji bezpośrednio przed
zapisem zalogowanej tożsamości. Błąd rotacji przerywa zapis. To samo dotyczy
hasła i Google. Magazyn JWT w pamięci nie rozpoczyna sesji PHP.

Konsument MVC rejestruje `Base\Session\BrowserSession` raz na żądanie z ustawieniami `session_config`. Nazwane obiekty `Laminas\Stdlib\ArrayObject` oraz metadane `_VALID`, `EXPIRE` i `EXPIRE_HOPS` zachowują format wcześniejszych obrazów. Formularze stosują `Base\Form\Element\Csrf`. Widoki rozpoznają ukryte pola przez `instanceof`, również dla klas potomnych. Test `BrowserSessionTest` używa tymczasowych natywnych sesji.

Konsument może ustawić `AccountReader` po skonfigurowaniu modelu. Odczyt po loginie musi stosować wskazaną kolumnę i wszystkie przekazane warunki lub odmówić. Odczyt po ID zwraca dotychczasową klasę encji konta, również po rejestracji. Hasło i Google współdzielą czytnik przez kopiowanie właściwości adaptera. Sprawdzaj oddzielnie warunki po odczycie (konto techniczne, aktywność, blokada), rejestrację i format tożsamości w sesji.

Jeżeli konsument dostarcza AccountWriter, adapter hasła i Google zapisują konto przez tę samą metodę register(). Wywołaj EVENT_REGISTER_SUCCESS wewnątrz transakcji razem z domyślną rolą. EVENT_LOGIN_SUCCESS Google następuje dopiero po zatwierdzeniu rejestracji. Konsumenci z samym AccountReader nadal używają swojego modelu do zapisu.

Aplikacja przekazuje adapterowi repozytorium GoogleAccounts. Odpowiedź UserInfo jest jedynym źródłem subject, e-maila, flagi email_verified i domeny hd. Repozytorium rozpoznaje istniejący subject przed adresem e-mail i chroni przypisanie w bazie. Konsument bez GoogleAccounts może zalogować konto o zgodnym istniejącym powiązaniu i adresie. Pierwsze powiązanie i rejestracja przez Google wymagają implementacji GoogleAccounts.

Adapter dostawcy dziedziczy konfigurację adaptera hasła, repozytorium kont, callbacki i nazwę magazynu sesji. Tworzenie adresu autoryzacji musi działać przed wyborem konta. Nie przekazuj bieżącego wiersza użytkownika ani danych logowania do nowej próby Google.

## Eksport dużych raportów

Dla PostgreSQL użyj `PostgresRows::read($pdo, $sql, $parameters)` jako źródła
dla `openStream`. Kursor obejmuje jeden wynik i pobiera po 512 wierszy. Funkcja
zamyka własną transakcję lub sam kursor, jeśli transakcję otworzył konsument.
Nazwy kolumn i SQL pochodzą z definicji raportu, filtry przekazuj jako parametry.
`outputFile()` wysyła strumień tymczasowy ze znaną długością. `getBody()` zgodnie
z publicznym kontraktem zwraca cały tekst, więc wymaga pamięci na wynik.

Bazowy eksport modelu stosuje SELECT i kolejność kolumn wskazanych w `setColumns`.
Podklasa z własnym `fetchAll` zachowuje jego reguły widoczności. Dla dużego raportu
z takim modelem zaimplementuj `exportRows` z tymi samymi regułami w zapytaniu
kursora. Zachowuj nagłówki, kodowanie komórek i kolejność wyniku.

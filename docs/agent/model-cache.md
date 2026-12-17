# Cache modeli, słowników i tras

Aplikacja może zarejestrować w kontenerze usługę `Base\Cache\StorageInterface`.
Model, słownik i routing pobierają ją przez `StorageProvider`. Odczyt braku
zwraca null. `hasItem` odróżnia brak od zapisanej wartości pustej lub false.
`addItem` zachowuje wartość obecną pod kluczem, a `setItem` ją zastępuje.
Generowanie kluczy słowników opisuje [kontrakt słowników](dictionaries.md).

Starszy konsument z fabryką adapterów Laminas dalej przekazuje jej swoją
konfigurację `cache`. Po zapisach podlegających unieważnianiu Base czyści
wspólny magazyn. Nowy sterownik dobiera konsument. Odbiór obejmuje odczyt
między MVC i API, zapis przez oba procesy, wygaśnięcie wpisu, działanie po
czyszczeniu oraz zachowanie wyłączonego odczytu i zapisu w środowisku dev.

Elementy trasy pobierają magazyn z kontenera rejestru Routes. Dopasowanie i składanie ścieżki z walidacją przez assembleMatchedPath są dostępne bez tworzenia adaptera HTTP MVC. Singleton adaptera używa parametrów bieżącego dopasowania z rejestru. Odrębne instancje adaptera zachowują własne parametry.

## Granica transakcji

Konsument może zarejestrować `StorageScopeFactory`. Provider otwiera osobny
`VersionedStorage` dla każdego obliczenia. Zachowaj ten sam obiekt od pierwszego
odczytu do zapisania wyniku. Klucz zawiera generację widoczną przy odczycie.
Spóźniony zapis czytelnika pozostaje w starej generacji. W aktywnej transakcji
zakres omija odczyt i publikację do wspólnego cache. Model przekazuje PDO
TableGateway, a ręczny SQL używa połączenia wykonującego zapis.

Funkcja zmieniająca generację musi użyć tej samej transakcji co zapis danych.
Jej błąd przerywa operację. Sprzątanie plików pozostaje niezależną optymalizacją.
W updateMass wyłączenie cache dotyczy wewnętrznego update.
Dla pierwotnie włączonego cache zgłoś zmianę wersji raz przed commit na PDO gatewaya.
Rollback i powrót do savepointu podlegają semantyce bazy. Po zakończeniu operacji
otwórz nowy zakres, także w długotrwałym CLI. TTL i wyłączenie cache zapytań
czasowych należą do konsumenta. Klasyczne instalacje bez fabryki zakresów
korzystają z dotychczasowego adaptera i wymagają unieważnienia po commit.

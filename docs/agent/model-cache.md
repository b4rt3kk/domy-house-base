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

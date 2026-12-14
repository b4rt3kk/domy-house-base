# Testowanie kandydata biblioteki

Biblioteka deklaruje własne zależności w composer.json. Konsument dobiera wersje
PHPUnit, ServiceManagera, adaptera bazy, formularzy i widoków do swojego runtime.
Natywny zestaw phpunit-native.xml.dist korzysta z rzeczywistego autoloadera
konsumenta. phpunit-legacy.xml.dist wymaga klasycznych adapterów Laminas.

Przed przypięciem biblioteki uruchom test kandydata w CI konsumenta. Zapisz SHA
jego checkoutu i pełne SHA sprawdzanej biblioteki. Zainstaluj istniejący lockfile
i uruchom natywne kontrakty. Następnie w jednorazowej kopii CI rozwiąż wyłącznie
pakiet Base z dokładnej rewizji, sprawdź jego referencję oraz wymagania platformy
i uruchom te same kontrakty z autoloaderem zainstalowanego pakietu. Raporty
integracyjne obejmują rzeczywisty PostgreSQL. Po przypięciu opublikowanej
rewizji uruchom walidację lockfile w zwykłym CI konsumenta.

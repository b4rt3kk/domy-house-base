# Transport i archiwum poczty

`Base\Services\Transport\Mail` otrzymuje transport, mapowanie kolumn i domyślnego nadawcę od aplikacji. Klient Symfony konfiguruje `setMailerTransport()` i przekazuje obiekt `Email` do `sendEmail()`. Starszy klient Laminas używa `setTransport()` i `send()`.

Obie metody używają tego samego zapisu archiwalnego. Przekazane ID wskazuje istniejący wiersz. Przy nowym wierszu pola biznesowe przekazane przez aplikację mają pierwszeństwo przed danymi odczytanymi z MIME. Dopiero przyjęcie przez transport ustawia wynik wysyłki i datę według zegara bazy. Błąd propaguje się do wywołującego, który zna zasady ponawiania konkretnej operacji.

Test `MailArchiveTest` używa transportu testowego i sprawdza istniejący wiersz, nową wiadomość oraz błąd transmisji. Uruchom go w grafie zależności konsumenta z Symfony Mailer. Aplikacja odpowiada za konfigurację TLS, treść MIME, kontaktowe wątki oraz połączenie z rzeczywistym transportem.

Aplikacja może przekazać własny magazyn przez `setArchive(MailArchive)`. Wtedy obie metody wysyłki delegują rezerwację wiersza i zapis sukcesu do tego magazynu. Parametry szablonu filtruje konsument przed zapisem. Starsza konfiguracja oparta na modelu nadal obsługuje dotychczasowe aplikacje.

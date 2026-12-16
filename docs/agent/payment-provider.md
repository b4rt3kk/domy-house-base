# Przelewy24

Base podpisuje rejestrację i weryfikację oraz wysyła żądania przez PSR-18 do skonfigurowanego adresu HTTPS operatora. Logi i wyjątki transportowe mogą zawierać wyłącznie rodzaj operacji i status HTTP. Klient nie podąża za przekierowaniami.

`verifyNotification` przyjmuje pola komunikatu operatora do osobnego obiektu, sprawdza podpis oraz zgodność z identyfikatorem sklepu i POS, kluczem zamówienia, kwotą w groszach i walutą. Dopiero wtedy przygotowuje żądanie zdalnej weryfikacji. Właścicielem decyzji o rozliczeniu i ochrony przed ponownym zaksięgowaniem jest MVC. W teście użyj fikcyjnych danych i transportu w pamięci, jak w `PaymentProviderTest`.

## Kolejne próby

MVC i API rozdzielają zamówienie, klucz sesji i orderId operatora. Ten sam obiekt adaptera może obsłużyć kilka prób. Przed każdym PUT ustaw na nim właściwe sessionId, orderId i kwotę w groszach. GET transactionStatus nie przestawia tych pól. Odpowiedź GET nie potwierdza sama wykonania usługi. Test PaymentProviderTest używa atrap PSR-18 bez sieci. Politykę ponowień, zgodę i księgowanie utrzymuje MVC w docs/agent/payment-retries.md.

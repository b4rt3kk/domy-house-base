# Przelewy24

Base podpisuje rejestrację i weryfikację oraz wysyła żądania przez PSR-18 do skonfigurowanego adresu HTTPS operatora. Logi i wyjątki transportowe mogą zawierać wyłącznie rodzaj operacji i status HTTP. Klient nie podąża za przekierowaniami.

`verifyNotification` przyjmuje pola komunikatu operatora do osobnego obiektu, sprawdza podpis oraz zgodność z identyfikatorem sklepu i POS, kluczem zamówienia, kwotą w groszach i walutą. Dopiero wtedy przygotowuje żądanie zdalnej weryfikacji. Właścicielem decyzji o rozliczeniu i ochrony przed ponownym zaksięgowaniem jest MVC. W teście użyj fikcyjnych danych i transportu w pamięci, jak w `PaymentProviderTest`.

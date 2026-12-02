# Kkkonrad_PickupPoint

Metody dostawy **do punktu odbioru** dla Magento 2 z darmową mapą
[furgonetka.pl](https://furgonetka.pl/api/mapa).

Moduł jest niezależny – nie modyfikuje plików `Kkkonrad_Gus` ani `Kkkonrad_Fastcheckout`.
Obsługuje **standardowy checkout Magento** (Luma/knockout) oraz **checkout Kkkonrad_Fastcheckout**
(Hyvä). Integracja z Fastcheckout jest w pełni nieinwazyjna – dokłada się przez własny
handle layoutu `fastcheckout_index_index` i samodzielny skrypt, bez edycji tamtego modułu.

> **Bez integracji z kurierem.** Nazwa, typ i kod punktu zapisują się na zamówieniu wyłącznie
> informacyjnie. Nie są tworzone żadne przesyłki ani etykiety.

| Metoda z wyborem punktu w checkoutcie | Mapa furgonetka.pl |
|---|---|
| ![Metoda dostawy z przyciskiem wyboru punktu](docs/images/checkout-method.png) | ![Mapa punktów](docs/images/map.png) |

## Co daje moduł

- Przewoźnik **„Odbiór w punkcie"** (`kkkonrad_pickup`) z **trzema niezależnie
  konfigurowalnymi metodami** (`slot_1`, `slot_2`, `slot_3`). Można np. zrobić osobną metodę
  z mapą tylko dla Paczkomatów InPost, osobną tylko dla ORLEN Paczki i trzecią dowolną.
- Mapa furgonetka.pl otwierana w checkoutcie; administrator wkleja klucz API mapy (globalny,
  z możliwością nadpisania per metoda) i wybiera, jacy przewoźnicy oraz jakie typy punktów
  mają być widoczne.
- Wybór punktu **wymagany** – bez wskazania punktu klient nie złoży zamówienia. Blokuje to
  checkout w przeglądarce, a niezależnie od niego serwer (zamówienie z metodą punktową bez
  kodu punktu jest odrzucane przy składaniu; panel admina pominięty).
- Wybrany punkt zapisywany na koszyku i przenoszony na zamówienie; widoczny w panelu admina
  w widoku zamówienia.

## Jak używać

1. Zarejestruj klienta mapy na https://furgonetka.pl/api/mapa i podaj domenę sklepu —
   dostaniesz klucz API mapy (darmowy).
2. **Stores → Configuration → Kkkonrad → Pickup Point:** włącz moduł, wklej klucz w
   *Map API Key (global)*.
3. Skonfiguruj metody, np. *Delivery Method 1* = „Paczkomat InPost”, cena 15, przewoźnik
   `inpost`; *Delivery Method 2* = „ORLEN Paczka”, cena 16, przewoźnik `orlen`.
4. Wyczyść cache. W checkoutcie klient wybiera metodę, klika **Wybierz punkt odbioru**,
   wskazuje punkt na mapie — nazwa punktu pojawia się pod metodą. Bez punktu zamówienia
   nie da się złożyć.
5. Wybrany punkt widać w panelu w widoku zamówienia (**Sales → Orders → zamówienie**).

## Konfiguracja

**Stores → Configuration → Kkkonrad → Pickup Point (Punkt odbioru)**

1. **General**
   - `Enable Pickup Point Delivery?` – główny włącznik (mapuje na `carriers/kkkonrad_pickup/active`).
   - `Carrier Title` – nazwa grupy metod w checkoutcie.
   - `Map API Key (global)` – klucz API mapy furgonetka.pl (zaszyfrowany). Klucz uzyskasz
     rejestrując klienta mapy i podając dozwolone domeny – patrz https://furgonetka.pl/api/mapa.
2. **Delivery Method 1 / 2 / 3** – dla każdej metody:
   - `Enable Method?`, `Method Title`, `Price`, `Sort Order`.
   - `Carriers on Map (courierServices)` – którzy przewoźnicy pojawią się na mapie (np. tylko
     `inpost`, albo tylko `orlen`). Puste = domyślny zestaw furgonetki.
   - `Point Types (availableServiceTypes)` – paczkomaty i/lub punkty obsługi.
   - `Extra Point Filter (pointTypesFilter)` – np. tylko punkty z pobraniem, bez ORLEN.
   - `Map API Key (override)` – opcjonalne nadpisanie klucza globalnego dla tej metody.
   - Ograniczenie krajów (`Ship to Applicable/Specific Countries`).

Przykład: Metoda 1 → `inpost` + paczkomat; Metoda 2 → `orlen` + punkt obsługi.

## Model danych

Cztery kolumny dodawane na `quote_address` i `sales_order`:

| Kolumna | Opis |
| --- | --- |
| `kk_pickup_point_code` | Kod punktu (np. InPost `ADA01N`, ORLEN `106088`) |
| `kk_pickup_point_type` | Identyfikator przewoźnika/typu (np. `inpost`, `orlen`) |
| `kk_pickup_point_name` | Nazwa/adres punktu (informacyjnie) |
| `kk_pickup_point_data` | Surowy obiekt punktu z mapy (JSON) na potrzeby przyszłych integracji |

Kod i typ świadomie w osobnych polach, aby w przyszłości łatwo integrować się z różnymi API
kurierów. Kolumny są automatycznie ładowane do modeli, więc przyszła integracja czyta je wprost:
`$order->getData('kk_pickup_point_code')`.

## API (REST)

Zapis punktu współdzielony przez oba checkouty:

- `PUT /V1/kkkonrad-pickup/mine/point` – zalogowany klient (koszyk z sesji).
- `PUT /V1/kkkonrad-pickup/guest-carts/:cartId/point` – gość.

Body: `{ "code": "...", "type": "...", "name": "...", "data": "<json>" }`.

## Instalacja

```bash
git clone https://github.com/kkkonrad/pickup-point.git app/code/Kkkonrad/PickupPoint
bin/magento module:enable Kkkonrad_PickupPoint
bin/magento setup:upgrade
bin/magento setup:di:compile          # dla trybu produkcyjnego
bin/magento setup:static-content:deploy pl_PL en_US -f
bin/magento cache:flush
```

## Front – wspólne, przenośne podejście (oba checkouty)

Zamiast osobnych integracji moduł używa **jednego, samodzielnego skryptu** wstrzykującego panel
przez DOM (wzorzec sprawdzony w `Kkkonrad_Gus`), z automatycznym wykrywaniem checkoutu:

- Layouty `checkout_index_index.xml` (standardowy KO) i `fastcheckout_index_index.xml`
  (Fastcheckout) dokładają blok `Block/PickupConfig.php` do kontenera `content`.
- `view/frontend/templates/pickup-config.phtml` wypisuje konfigurację mapy w atrybucie `data-`
  (bez inline-JS – zgodne z CSP), panel jako `<template>` i ładuje
  `view/frontend/web/js/pickup-point.js`.
- Skrypt ma dwa adaptery:
  - **standardowy checkout** – radio w `#checkout-shipping-method-load`, przycisk „Następne"
    (`[data-role="opc-continue"]`), pola adresu z `#co-shipping-form`;
  - **Fastcheckout** – radio `name="shipping_method"` w kartach metod, pola adresu z natywnego
    `#co-shipping-form` (dla starszych wersji na Magewire: `data-wire-field`), blokada na
    przyciskach `[data-fastcheckout-place-order*]`.
- Wybór metody punktowej → wstawienie panelu bezpośrednio przy zaznaczonej metodzie dostawy
  (standardowy checkout: dodatkowy wiersz `tr.kkkonrad-pickup-point-row` z `colspan` tuż pod
  wierszem metody; Fastcheckout: wewnątrz karty metody), otwarcie mapy (wycentrowanej na adresie),
  zapis przez REST. Panel przenosi się wraz ze zmianą zaznaczonej metody. Złożenie zamówienia jest blokowane, dopóki punkt nie zostanie wybrany.
- Odświeżanie panelu jest odporne na re-render DOM (MutationObserver rozłączany na czas własnych
  zapisów + idempotentne zapisy; dodatkowo hak Magewire/Livewire).

Na standardowym checkoutcie `Plugin/Checkout/PreservePickupPoint.php` chroni zapisany punkt przed
skasowaniem, gdy `setShippingInformation` podmienia adres dostawy.

## Ważne pliki

- `Model/Carrier/PickupPoint.php` – przewoźnik i 3 metody.
- `Model/Config.php` – odczyt konfiguracji per slot; `Model/Ui/ConfigProvider.php` – config mapy.
- `Model/PickupPointManagement.php` + `etc/webapi.xml` – zapis punktu na koszyku (REST).
- `Observer/CopyPickupToOrder.php` – przeniesienie punktu na zamówienie i serwerowa blokada
  zamówienia bez punktu.
- `Plugin/Checkout/PreservePickupPoint.php` – ochrona punktu na standardowym checkoucie.
- `Block/PickupConfig.php` + `view/frontend/templates/pickup-config.phtml`
  + `view/frontend/web/js/pickup-point.js` – wspólny front dla obu checkoutów.

> **CSP:** skrypt mapy jest whitelistowany w `etc/csp_whitelist.xml`. Jeśli motyw Hyvä działa we
> własnym trybie CSP „strict", dodaj `furgonetka.pl` również do konfiguracji CSP motywu.

> **Uwaga (Hyvä):** sam motyw Hyvä nie renderuje standardowego checkoutu Magento. Potrzebny jest
> Kkkonrad_Fastcheckout (który renderuje natywny checkout w Hyvä) albo Luma Fallback Checkout.

## Poza zakresem

- Integracja z API kuriera (nadania, etykiety) – świadomie pominięta.
- Kolumna punktu w siatce zamówień (`sales_order_grid`).

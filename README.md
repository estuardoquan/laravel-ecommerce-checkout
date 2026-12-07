# laravel-ecommerce-checkout

Laravel package `EQ\Laravel\Ecommerce\Checkout` (Composer `estuardoquan/laravel-ecommerce-checkout`): checkout for the orders of [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce): address, card, payment gateways, 3-D Secure, Inertia page stubs; command `ecommerce:checkout-init`.

## Context

- Checkout for orders created through the shop JSON:API server of [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce).
- Source: V1 `ecomm/api.bak/app/Http/Controllers/Orders/CheckoutController.php` and `ecomm/api.bak/resources/ts/views/checkout/` in [`estuardoquan/projects`](https://github.com/estuardoquan/projects) `11dc34d`.
- Front end: Inertia, Vue, TypeScript and shadcn-vue as installed by [`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth) `laravel-auth:install vue --typescript`.
- Payment gateways: `fake` (default) and `n1co`. The n1co credentials used by V1 are not valid as of 2026-12-01.

## Dependencies

`require`:

| Package | Constraint |
|---|---|
| `php` | `^8.3` |
| [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) | `dev-main` (`repositories`: `vcs`) |
| [`inertiajs/inertia-laravel`](https://github.com/inertiajs/inertia-laravel) | `^3.1` |

`require-dev`: [`laravel/framework`](https://github.com/laravel/framework) `^13.0`, [`orchestra/testbench`](https://github.com/orchestral/testbench) `^11.1`. No `composer.lock` (Known issues 5).

From [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce): models resolved through `config('ecommerce.models.*')` (`order`, `address`), `Order` (`HasAddreses`, `status`, `isPaid()`, `totalInCents()`, `total()`), `OrderDetail` (`units()`, `unitPriceInCents()`, `totalInCents()`), `Enums\OrderStatus`, `Support\Money`, `Traits\MorphAddresses` (test fixture).

Provider `EQ\Laravel\Ecommerce\Checkout\CheckoutServiceProvider` declared in `extra.laravel.providers`.

## Installation

Runs after `laravel-auth:install vue --typescript` ([`estuardoquan/laravel-auth`](https://github.com/estuardoquan/laravel-auth)) and `ecommerce:init` ([`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce)).

```bash
php artisan ecommerce:checkout-init
```

Steps (`src/Commands/InitCommand.php`):

1. `vendor:publish --tag=ecommerce-checkout-config`.
2. Copy of `stubs/checkout/` to the application (existing files skipped).
3. `require __DIR__.'/checkout.php';` appended once to the end of `routes/web.php`; warning when `routes/web.php` is absent.
4. `@googlemaps/js-api-loader` `^2.1.3`, `@types/google.maps` `^3.67.0`, `vue3-google-map` `^0.27.2` added to `package.json` `devDependencies` (versions already present are kept); warning when `package.json` is absent.
5. Warning when `components.json` is absent.

```bash
npm install
```

```bash
npm run build
```

## Configuration

`config/ecommerce-checkout.php`, key `ecommerce-checkout`, publish tag `ecommerce-checkout-config`:

| Key | Environment variable | Default |
|---|---|---|
| `gateway` | `ECOMMERCE_PAYMENT_GATEWAY` | `fake` |
| `currency` | `ECOMMERCE_CURRENCY` | `GTQ` |
| `return_url` | `ECOMMERCE_CHECKOUT_RETURN_URL` | `null`; `{order}` is replaced with the order key |
| `gateways.fake.class` | — | `EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\FakeGateway` |
| `gateways.fake.country_code` | — | `null` |
| `gateways.n1co.class` | — | `EQ\Laravel\Ecommerce\Checkout\Payments\Gateways\N1coGateway` |
| `gateways.n1co.url` | `N1CO_API_URL` | — |
| `gateways.n1co.client_id` | `N1CO_CLIENT_ID` | — |
| `gateways.n1co.client_secret` | `N1CO_CLIENT_SECRET` | — |
| `gateways.n1co.timeout` | — | `30` |

Front end (`.env`, read by Vite):

| Variable | Use |
|---|---|
| `VITE_GOOGLE_API_KEY` | Map search on the address step; without it the address step shows the form only |
| `VITE_GOOGLE_MAP_ID` | Map ID for advanced markers; default `DEMO_MAP_ID` |

## Routes

`stubs/checkout/routes/checkout.php`, middleware `web` (from `routes/web.php`) and `auth`:

| Method | URI | Name | Action | Throttle |
|---|---|---|---|---|
| GET | `checkout/{order}` | `checkout.show` | `CheckoutController@show` | — |
| POST | `checkout/{order}/address` | `checkout.address.store` | `AddressController@store` | — |
| PATCH | `checkout/{order}/address` | `checkout.address.update` | `AddressController@update` | — |
| PATCH | `checkout/{order}/payment` | `checkout.payment.update` | `PaymentMethodController@update` | `10,1` |
| PATCH | `checkout/{order}/approve` | `checkout.approve` | `CheckoutController@approve` | `10,1` |
| GET | `checkout/{order}/authentication` | `checkout.fake-authentication` | `FakeAuthenticationController` | — (registered only when `ecommerce-checkout.gateway` is `fake`) |

V1 route names: `checkout.render` → `checkout.show`; the other names and URIs are unchanged.

## Fake gateway cards

Numbers must pass the Luhn check.

| Card number | Result |
|---|---|
| ending in `0002`, e.g. `4000 0000 0000 0002` | charge declined |
| ending in `3220`, e.g. `4000 0000 0000 3220` | 3-D Secure challenge at `checkout.fake-authentication`; succeeds with the `fake_auth_…` id it posts |
| any other, e.g. `4242 4242 4242 4242` | charge succeeds |

`FakeGateway` throws when `APP_ENV` is `production`.

## Contents

### Service provider and command

- `src/CheckoutServiceProvider.php`: merges `config/ecommerce-checkout.php`; binds `Contracts\PaymentGateway` to `ecommerce-checkout.gateways.{gateway}.class`, constructed with that gateway's config (`InvalidArgumentException` when not configured); publish tag `ecommerce-checkout-config`; command `ecommerce:checkout-init`; views from `resources/views` under the namespace `ecommerce-checkout`; `card_number` and `cvv` added to the exception handler's `dontFlash` (a failed validation otherwise flashes them to the session as old input).
- `src/Commands/InitCommand.php`: `ecommerce:checkout-init` (Installation).

### Payments

- `src/Contracts/PaymentGateway.php`: `createPaymentMethod(Card, array $customer): PaymentMethod`, `charge(Charge): ChargeResult`.
- `src/Payments/Card.php`: card entered by the customer. `number` and `cvv` are `#[\SensitiveParameter]`; `__debugInfo()` shows the masked number only; `masked()` keeps the last four digits.
- `src/Payments/PaymentMethod.php`: gateway reference plus the details shown to the customer. `details()` excludes the gateway reference; it is the array stored on `orders.payment_method` and sent to the page.
- `src/Payments/Charge.php`, `ChargeResult.php`, `ChargeStatus.php`: charge request (order key, amount as a decimal string, currency, description, payment method, billing state and ZIP code, 3-D Secure id) and result (`succeeded` with reference, `authentication_required` with URL, `failed` with message).
- `src/Payments/PaymentException.php`: gateway error with a message for the customer and an optional form field.
- `src/Payments/Gateways/FakeGateway.php`: gateway without a payment service; behaviour by card number (Fake gateway cards).
- `src/Payments/Gateways/N1coGateway.php`: V1 n1co calls `POST /token`, `POST /paymentmethods` (`singleUse: true`), `POST /charges`; `zipCode` defaults to `00000` and `phoneNumber` is `000`, as in V1; errors become `PaymentException`. Tested with `Http::fake()` only; not run against the n1co API.

### Checkout state

- `src/CheckoutSession.php`: session keys per order under `ecommerce.checkout.{order}`: `payment_method` (gateway reference and masked details) and `authentication` (3-D Secure URL, flashed for the next request).
- `src/CheckoutPresenter.php`: props for `Checkout/Show`: order with line `units`, `unit_price`, `total` and order `total` computed on the server, ISO 8601 dates; address fields.

### HTTP

- `src/Http/Requests/CheckoutRequest.php`: resolves `{order}` with `config('ecommerce.models.order')` and authorizes the order's owner. Base of every checkout request.
- `src/Http/Requests/StoreAddressRequest.php`: `line_1`, `city`, `state`, `country` required; `line_2` nullable; `zip_code` nullable, max 20.
- `src/Http/Requests/SelectAddressRequest.php`: `address_id` must belong to the current user (`model_type`, `model_id`).
- `src/Http/Requests/UpdatePaymentMethodRequest.php`: `card_holder`; `card_number` 12–19 digits (spaces and dashes removed first); `expiration_month` 1–12; `expiration_year` current year to +20; `cvv` 3–4 digits; card not expired (end of the expiration month). `card()` builds the `Card` from validated fields only.
- `src/Http/Requests/ApproveRequest.php`: `authentication_id` nullable string, max 255.
- `src/Http/Controllers/Controller.php`: base controller.
- `src/Http/Controllers/Concerns/ValidatesOrderState.php`: `ensurePending()` (order not paid), `ensurePayable()` (not paid, total above zero), `PaymentException` → validation error on its field or `payment`.
- `src/Http/Controllers/CheckoutController.php`:
  - `show()`: renders `Checkout/Show`; addresses queried by owner (`whereMorphedTo('addressable', $user)`); no gateway token in the props.
  - `approve()`: checks payable state, payment method and address; one charge per order at a time (`Cache::lock`, status checked again inside the lock); on success sets `status`, `paid_at`, `payment_method` (details only), `payment_reference` and clears the order's session; on `authentication_required` flashes the URL; on failure removes the single-use payment method and returns the message. Redirects to `return_url` or `checkout.show`.
- `src/Http/Controllers/AddressController.php`: `store()` saves the address to the user's address book (`addressable` = user) and attaches it to the order (`sync`); `update()` attaches one of the user's saved addresses to the order.
- `src/Http/Controllers/PaymentMethodController.php`: registers the card with the gateway and keeps the returned `PaymentMethod` in the session for the order. Card number and CVV are not stored.
- `src/Http/Controllers/FakeAuthenticationController.php`, `resources/views/fake-authentication.blade.php` (view `ecommerce-checkout::fake-authentication`): 3-D Secure page of the fake gateway, shown in the checkout iframe. Posts `{"Status": "SUCCESS" | "FAILED", "AuthenticationId": "fake_auth_…"}` to the parent window with the application origin, the message format V1 read from the n1co page.

### Front-end stubs

`stubs/checkout/`, copied by `ecommerce:checkout-init`; `resources/js/` paths:

| Stub | Use |
|---|---|
| `Pages/Checkout/Show.vue` | Page `Checkout/Show` (V1 `checkout/CheckoutView`); stepper, paid state; URLs from Ziggy `route()` |
| `Components/Checkout/CheckoutStepper.vue` | Steps address → payment → checkout; a step opens once the previous data exists |
| `Components/Checkout/CheckoutPayment.vue` | Card form; 1-based months; 12–19 digits; CVV as password input |
| `Components/Checkout/PaymentPreview.vue` | Card preview; CVV not shown |
| `Components/Checkout/CheckoutSummary.vue` | Address, card, server-computed lines and total, pay button, errors `order`, `address`, `payment` |
| `Components/Checkout/AuthenticationFrame.vue` | 3-D Secure iframe; listener kept until a message from the challenge page origin arrives, JSON parsed with error handling, removed on unmount |
| `Components/Checkout/CheckoutComplete.vue` | Paid order view; link to `return_url` or `dashboard` |
| `Components/Addresses/AddressContainer.vue`, `AddressList.vue`, `AddressForm.vue`, `AddressTabs.vue` | Saved addresses, new address form (`zip_code`) |
| `Components/Addresses/AddressMap.vue`, `AddressSearch.vue`, `AddressSearchList.vue` | Google Maps search; Places API (New) address components mapped by type |
| `composables/useGoogleMaps.ts` | `@googlemaps/js-api-loader` 2.x `setOptions()` and `importLibrary()` |
| `lib/checkout.ts` | Currency, date and card number formatting |
| `types/checkout.ts` | Page prop and component types |
| `Components/ui/select/*`, `Components/ui/stepper/*`, `Components/ui/spinner/*` | shadcn-vue `new-york-v4` components from [`unovue/shadcn-vue`](https://github.com/unovue/shadcn-vue) `v2.9.0` not shipped by laravel-auth (laravel-auth ships `button`, `card`, `field`, `input`, `label`, `separator`); imports `cn` from `cn` and icons from `@lucide/vue`, as the laravel-auth components |

`stubs/checkout/routes/checkout.php`: Routes.

Build check 2026-12-01: `vue-tsc --noEmit` and `vite build` with the stubs on a copy of the laravel-auth `stubs/inertia-vue-ts` tree, `typescript` `^5.6.3`, `@inertiajs/vue3` `3.11.0`, `reka-ui` `2.12.0`: passed. No JavaScript test runner.

## Decisions

- Checkout is a package of its own, split from [`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce): namespace `EQ\Laravel\Ecommerce\Checkout`, command `ecommerce:checkout-init`, config key `ecommerce-checkout`, view namespace `ecommerce-checkout`. Set aside: namespaces `EQ\Laravel\EcommerceCheckout`, `EQ\Laravel\Checkout`.
- Order payment state (`orders.status`, `payment_reference`, `paid_at`, `OrderStatus`, `Order::isPaid()`) and order totals (`Support\Money`, `Order::totalInCents()`, `Order::total()`, `OrderDetail::unitPriceInCents()`, `OrderDetail::totalInCents()`) stay in laravel-ecommerce. Set aside: moving them to this package.
- Controllers are package classes; pages, components and routes ship as stubs in `stubs/checkout/` copied by `ecommerce:checkout-init`; `routes/checkout.php` is required at the end of `routes/web.php`.
- Install order: `laravel-auth:install vue --typescript`, `ecommerce:init`, then `ecommerce:checkout-init`. Set aside: install in either order.
- Payment gateway: `fake` by default (`ECOMMERCE_PAYMENT_GATEWAY`); `n1co` kept (V1 credentials not valid as of 2026-12-01).
- Session keys stay under `ecommerce.checkout.{order}`.

## Tests

- `tests/TestCase.php`: [`orchestra/testbench`](https://github.com/orchestral/testbench), `RefreshDatabase`; providers `EcommerceServiceProvider`, `CheckoutServiceProvider`; `auth.providers.users.model` = fixture `User`; migrations: Testbench `default_migration_path()` and `tests/database/migrations/` (wrappers requiring the laravel-ecommerce migrations from `vendor/estuardoquan/laravel-ecommerce/database/migrations/` in their publish order).
- `tests/CheckoutTestCase.php`: `TestCase` plus the Inertia service provider, root view `tests/Fixtures/resources/views/app.blade.php`, `inertia.pages.paths` = `stubs/checkout/resources/js/Pages`, checkout routes under `web`, a `login` route stand-in; helpers `orderFor()`, `addressFor()`, `paymentMethodSession()`, `readyToPay()`.
- Fixtures `tests/Fixtures/`: `App/Models/User.php` (`HasFactory`, `MorphAddresses`, `Notifiable`; `orders()`), `Factories/UserFactory.php`, `Payments/RecordingGateway.php` (`PaymentGateway` double: records card and charge calls, returns a preset result or throws), `Commands/InstallCheckoutCommand.php` (runs `InitCommand::installCheckout()` only, without `vendor:publish`), `resources/views/app.blade.php` (`@inertia`).
- `composer.json` `autoload-dev`: `EQ\Laravel\Ecommerce\Checkout\Tests\` → `tests/`, `App\Models\` → `tests/Fixtures/App/Models/`.
- `phpunit.xml`: suites `Unit`, `Feature`; `DB_CONNECTION=testing` (SQLite in memory); `DB_FOREIGN_KEYS=true`.
- Files: `tests/Unit/Payments/` (`CardTest`, `ChargeResultTest`, `PaymentExceptionTest`, `PaymentGatewayBindingTest`, `PaymentMethodTest`, `Gateways/FakeGatewayTest`, `Gateways/N1coGatewayTest`), `tests/Unit/Checkout/` (`CheckoutPresenterTest`, `CheckoutSessionTest`), `tests/Feature/Checkout/` (`ApproveCheckoutTest`, `CheckoutRoutesTest`, `FakeAuthenticationTest`, `SelectCheckoutAddressTest`, `ShowCheckoutTest`, `StoreCheckoutAddressTest`, `UpdateCheckoutPaymentMethodTest`), `tests/Feature/Commands/InitCommandInstallCheckoutTest.php`.

Run, from the package checkout:

```bash
docker run --rm -it -v ./:/var/www/html estuardoquan/phpfpm:alpine sh
```

```bash
composer install
```

```bash
vendor/bin/phpunit
```

*The second and third commands run inside the container.*

Status: not run in this package (Known issues 6).

## Pending

### a. Addresses

[`estuardoquan/laravel-ecommerce`](https://github.com/estuardoquan/laravel-ecommerce) Pending b replaces its `Address` model with [`estuardoquan/laravel-geolocation`](https://github.com/estuardoquan/laravel-geolocation) (`zipcode`, `map_id`, `model_has_addresses` through `HasAddresses`, no owner relation). Parts of this package written against the laravel-ecommerce `Address`. Status: pending.

- `StoreAddressRequest`: `zip_code`; no `place_id`.
- `AddressController::store()`: `addressable()->associate($request->user())`.
- `CheckoutController::show()`: `whereMorphedTo('addressable', $user)`.
- `SelectAddressRequest`: ownership through `model_type`, `model_id` of `addresses`.
- `CheckoutPresenter`: address fields.
- `stubs/checkout/resources/js/Components/Addresses/`, `Components/ui/spinner/`, `composables/useGoogleMaps.ts`, `types/checkout.ts` (`zip_code`). laravel-geolocation `stubs/addresses/resources/js/` (at `58c5b9b`) is a copy of these with `zip_code` → `zipcode`, `@/types/checkout` (`CheckoutAddress`) → `@/types/address` (`Address`), and addresses created from a Google Maps place only (`place_id`).
- `tests/CheckoutTestCase.php` `addressFor()` and `readyToPay()` (`zip_code`).

## Known issues

1. **PLU prices are read at payment time;** `order_details` stores no price.
2. **Card number and CVV pass through the application** (`checkout.payment.update` → gateway `paymentmethods`), as in V1.
3. **Web session.** `checkout/{order}` uses the web session (`auth`). Orders are created by the PWA client with an OAuth token (`auth:api`); a request without a web session is unauthenticated, and a web session of another user gets 403.
4. **Dependency resolution.** `estuardoquan/laravel-ecommerce` is not on Packagist; the `repositories` entry of this package is read only when this package is the root. An application requiring this package needs its own repository entry for `estuardoquan/laravel-ecommerce`. laravel-ecommerce has no `require` section; [`spatie/laravel-permission`](https://github.com/spatie/laravel-permission) and [`laravel-json-api/laravel`](https://github.com/laravel-json-api/laravel) are installed by its `ecommerce:init`.
5. **No `composer.lock`.**
6. **Tests not run.** The tests were moved from laravel-ecommerce (run there at `e85f1ba`: all checkout tests passing) with new namespaces, config key, view name and a new `TestCase`; not run in this package.

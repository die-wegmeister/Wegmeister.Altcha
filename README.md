# Wegmeister.Altcha

> [!WARNING]
> This package is in public beta. Some of the options will likely be removed in v1.

Captcha for Neos forms based on [ALTCHA](https://altcha.org). The browser solves a computational task in the background
(proof of work), and the server verifies the result with
[altcha-lib-php](https://github.com/altcha-org/altcha-lib-php). No external services are called, no cookies are set, and
no account or API key is needed.

Supported form packages:

- [Neos.Form.Builder](#neosformbuilder): forms maintained in the Neos backend
- [Neos.Form](#neosform): forms defined in YAML or PHP
- [Neos.Fusion.Form](#neosfusionform): forms written in Fusion

## Setup

1. Add the package to the `composer.json` of your project. If the package is located in `DistributionPackages/`:

   ```json
   "wegmeister/altcha": "@dev"
   ```

   The PHP library `altcha-org/altcha` is installed as a dependency.

2. Install it, flush the caches and publish the JavaScript files:

   ```sh
   composer update wegmeister/altcha altcha-org/altcha
   ./flow flow:cache:flush
   ./flow resource:publish --collection static
   ```

3. Check that `https://<domain>/altcha/challenge` returns JSON containing `parameters` and `signature`.

4. Add the captcha to your form, see below.

The package registers its routes, access rights (`Policy.yaml`), Fusion and NodeTypes itself.

### Requirements

- **HTTPS:** The widget only works over HTTPS or on `localhost`.
- **JavaScript:** The form cannot be submitted without JavaScript. Visitors see a notice in that case.
- **Content Security Policy:** `'self'` is sufficient for `script-src`, `style-src`, `connect-src` and `worker-src`.
  `unsafe-inline` and `blob:` are not needed.

## Usage

### Neos.Form.Builder

In the backend, add the element **Captcha (ALTCHA)** from the group "Custom Form Elements" to the form. The start of the
verification, the display and the type of the input can be set in the inspector.

The captcha is always required, so no additional validator is needed.

### Neos.Form

```yaml
type: 'Neos.Form:Form'
identifier: contact
renderables:
  - type: 'Neos.Form:Page'
    identifier: page-one
    renderables:
      - type: 'Wegmeister.Altcha:Captcha'
        identifier: captcha
        label: Captcha
        # Optional, see "Widget options"
        properties:
          auto: onfocus
          display: standard
          type: checkbox
```

To change the defaults for all forms:

```yaml
Neos:
  Form:
    presets:
      default:
        formElementTypes:
          'Wegmeister.Altcha:Captcha':
            properties:
              auto: onsubmit
```

With the Form Builder, the values from the inspector take precedence.

### Neos.Fusion.Form

The field needs two parts: the output in the form **and** the validator in the schema. Without the validator, the captcha
is displayed but not checked. The field name (`captcha` in this example) must be the same in both places.

```
prototype(Vendor.Site:ContactForm) < prototype(Neos.Fusion.Form:Runtime.RuntimeForm) {
    namespace = 'contact'

    process {
        content = afx`
            <Neos.Fusion.Form:FieldContainer field.name="captcha">
                <Wegmeister.Altcha:FusionForm.Captcha />
            </Neos.Fusion.Form:FieldContainer>
        `
        schema {
            captcha = ${Form.Schema.string().validator('Wegmeister.Altcha:IsValid')}
        }
    }
}
```

The validator accepts a custom error message as an option:
`.validator('Wegmeister.Altcha:IsValid', {errorMessage: 'Please try again.'})`

### Multi-page forms

The captcha belongs on the **last page with input fields**. It is only checked on the page it is placed on: if it were on
an earlier page, a bot could solve it once and then submit the last page as often as it likes.

### Widget options

| Option     | Values                                                  | Default              |
| ---------- | ------------------------------------------------------- | -------------------- |
| `auto`     | `off`, `onfocus`, `onload`, `onsubmit`                  | `onfocus`            |
| `display`  | `standard`, `floating`, `bar`, `overlay`, `invisible`   | `standard`           |
| `type`     | `checkbox`, `switch`                                    | `checkbox`           |
| `language` | Language code, for example `de`                         | `lang` of `<html>`   |

- `auto` defines when the verification starts: when the visitor ticks the box (`off`), as soon as a form field is focused
  (`onfocus`), when the page is loaded (`onload`) or when the form is submitted (`onsubmit`).
- Only use `invisible` together with `onfocus`, `onload` or `onsubmit`. With `off`, the captcha cannot be solved. This is
  why `invisible` is not available in the inspector.

## Configuration

```yaml
Wegmeister:
  Altcha:
    hmacSecret: ''
    challenge:
      expiresAfterSeconds: 1800
      cost: 5000
      minCounter: 2000
      maxCounter: 5000
```

| Setting                      | Meaning                                                                                |
| ---------------------------- | -------------------------------------------------------------------------------------- |
| `hmacSecret`                 | Secret used to sign the challenges                                                     |
| `expiresAfterSeconds`        | How long a challenge is valid, including the time needed to fill in the form           |
| `cost`                       | Computational effort per attempt (PBKDF2 iterations)                                   |
| `minCounter`, `maxCounter`   | The browser needs a random number of attempts between these values                     |

**Secret:** If `hmacSecret` is empty, the secret is derived from the encryption key of Flow
(`Data/Persistent/EncryptionKey`). This is usually sufficient. If you use your own secret, keep it out of Git and put it in
an environment variable:

```yaml
Wegmeister:
  Altcha:
    hmacSecret: '%env:ALTCHA_HMAC_SECRET%'
```

You can generate a suitable value with `openssl rand -hex 32`.

**Difficulty:** Higher values for `minCounter` and `maxCounter` make spam more expensive, but also increase the waiting
time, especially on older smartphones. A higher `cost` also puts more load on the server, because it computes one attempt
itself for every new challenge.

## Customization

### Appearance

Colors and spacing can be changed with CSS variables:

```css
:root {
  --altcha-color-primary: #ec0016;
  --altcha-border-radius: 4px;
  --altcha-max-width: 100%;
}
```

All variables are listed at the top of `Resources/Public/JavaScript/Vendor/altcha/altcha.css`.

### Texts and languages

Error messages are available in German, English and Czech (`cs` and `cz`) in `Resources/Private/Translations`. The texts
inside the widget are provided by ALTCHA. To add another language:

1. Copy the file `dist/i18n/<language>.js` from the npm package `altcha` to
   `Resources/Public/JavaScript/Vendor/altcha/i18n/` and import it in `Resources/Public/JavaScript/Altcha.js`.
2. Translate the files `Form.xlf` and `ValidationErrors.xlf`.

### Custom JavaScript bundle

If you include the widget yourself, disable the script of this package: with `renderingOptions.includeScript: false` in
the preset for Neos.Form and Neos.Form.Builder, or with `includeScript={false}` for Neos.Fusion.Form. Your own bundle then
also has to register the worker for `PBKDF2/SHA-256`.

## How it works

1. The widget fetches a signed challenge from `/altcha/challenge`. As this only happens in the browser, the page
   containing the form can be cached.
2. The browser solves the challenge and writes the result to a hidden field.
3. When the form is submitted, `Service/AltchaService.php` checks the signature, the expiry time and the solution.
4. Each challenge can only be used once. Used signatures are kept in the cache `Wegmeister_Altcha_UsedChallenges` until
   they expire. This means that the captcha has to be solved again if another field contains an error.

With Neos.Form and Neos.Form.Builder, the result is not stored in the form state, so the field is empty in finishers.
`Wegmeister.DatabaseStorage` ignores captcha fields from the Form Builder completely.

If the website runs on multiple servers, they all need the same secret and a shared cache backend, for example Redis.

## Troubleshooting

| Problem                                    | Cause                                                                                 |
| ------------------------------------------ | ------------------------------------------------------------------------------------- |
| The widget does not appear                 | `Altcha.js` is missing: run `./flow resource:publish --collection static`             |
| "Secure context (HTTPS) required"          | The page is accessed without HTTPS                                                    |
| `/altcha/challenge` returns 401 or 404     | Flush the caches. For a 404, check whether another route or the web server intercepts the URL |
| The verification always fails              | The servers use different secrets, or the challenge has expired                       |

## Development

Unit tests:

```sh
bin/phpunit -c Build/BuildEssentials/PhpUnit/UnitTests.xml DistributionPackages/Wegmeister.Altcha/Tests/Unit
```

### Updating the widget

The package contains version **3.9.0** of the widget. `altcha-org/altcha` version 2 and later requires version 3 or later
of the widget.

```sh
npm pack altcha@3.9.0 && tar -xzf altcha-3.9.0.tgz
TARGET=DistributionPackages/Wegmeister.Altcha/Resources/Public/JavaScript/Vendor/altcha
cp package/dist/external/altcha.min.js package/dist/external/altcha.css package/dist/workers/pbkdf2.js package/LICENSE.txt $TARGET/
cp package/dist/i18n/{cs,de}.js $TARGET/i18n/
```

Adjust the version number when updating, including in this README. The `external` variant is used because it works without
inline styles and `blob:` workers.

The widget is licensed under the MIT License, see `Resources/Public/JavaScript/Vendor/altcha/LICENSE.txt`.

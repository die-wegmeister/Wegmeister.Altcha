# Wegmeister.Altcha

Captcha für Neos-Formulare auf Basis von [ALTCHA](https://altcha.org). Der Browser löst im Hintergrund eine
Rechenaufgabe (Proof of Work), der Server prüft das Ergebnis mit
[altcha-lib-php](https://github.com/altcha-org/altcha-lib-php). Es werden keine externen Dienste aufgerufen und keine
Cookies gesetzt, ein Account oder API-Key ist nicht nötig.

Unterstützt werden:

- [Neos.Form.Builder](#neosformbuilder): Formulare, die im Neos-Backend gepflegt werden
- [Neos.Form](#neosform): Formulare aus YAML oder PHP
- [Neos.Fusion.Form](#neosfusionform): Formulare in Fusion

## Einrichtung

1. Das Package und die PHP-Bibliothek in der `composer.json` des Projekts eintragen. Liegt das Package unter
   `DistributionPackages/`:

   ```json
   "wegmeister/altcha": "@dev"
   ```

2. Installieren, Caches leeren und die JavaScript-Dateien veröffentlichen:

   ```sh
   composer update wegmeister/altcha altcha-org/altcha
   ./flow flow:cache:flush
   ./flow resource:publish --collection static
   ```

   In diesem Projekt steht beides schon in der `composer.lock`, hier reicht `ddev composer install` statt
   `composer update`. Die `flow`-Befehle mit `ddev exec` davor ausführen.

3. Prüfen, ob `https://<domain>/altcha/challenge` ein JSON mit `parameters` und `signature` ausgibt.

4. Das Captcha in das Formular einbauen, siehe unten.

Routen, Zugriffsrechte (`Policy.yaml`), Fusion und NodeTypes bindet das Package selbst ein.

### Voraussetzungen

- **HTTPS:** Das Widget funktioniert nur über HTTPS oder auf `localhost`.
- **JavaScript:** Ohne JavaScript lässt sich das Formular nicht absenden. Besucher sehen dann einen Hinweis.
- **Content Security Policy:** `'self'` genügt für `script-src`, `style-src`, `connect-src` und `worker-src`.
  `unsafe-inline` und `blob:` sind nicht nötig.

## Verwendung

### Neos.Form.Builder

Im Backend das Element **Captcha (ALTCHA)** aus der Gruppe „Custom Form Elements“ in das Formular einfügen. Im Inspector
lassen sich Start der Prüfung, Darstellung und Art des Eingabefelds einstellen.

Das Captcha ist immer ein Pflichtfeld, ein zusätzlicher Validator ist nicht nötig.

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
        # Optional, siehe "Optionen des Widgets"
        properties:
          auto: onfocus
          display: standard
          type: checkbox
```

Andere Standardwerte für alle Formulare:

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

Beim Form Builder haben die Werte aus dem Inspector Vorrang.

### Neos.Fusion.Form

Das Feld braucht zwei Teile: die Ausgabe im Formular **und** den Validator im Schema. Ohne den Validator wird das Captcha
angezeigt, aber nicht geprüft. Der Feldname (hier `captcha`) muss an beiden Stellen gleich sein.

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

Eine eigene Fehlermeldung nimmt der Validator als Option entgegen:
`.validator('Wegmeister.Altcha:IsValid', {errorMessage: 'Bitte versuchen Sie es erneut.'})`

### Mehrseitige Formulare

Das Captcha gehört auf die **letzte Seite mit Eingabefeldern**. Geprüft wird nur die Seite, auf der es steht: Auf einer
früheren Seite könnte ein Bot es einmal lösen und danach die letzte Seite beliebig oft absenden.

### Optionen des Widgets

| Option     | Werte                                                   | Standard             |
| ---------- | ------------------------------------------------------- | -------------------- |
| `auto`     | `off`, `onfocus`, `onload`, `onsubmit`                  | `onfocus`            |
| `display`  | `standard`, `floating`, `bar`, `overlay`, `invisible`   | `standard`           |
| `type`     | `checkbox`, `switch`                                    | `checkbox`           |
| `language` | Sprachkürzel, zum Beispiel `de`                         | `lang` des `<html>`  |

- `auto` legt fest, wann die Prüfung startet: beim Anhaken (`off`), sobald ein Feld des Formulars ausgewählt wird
  (`onfocus`), beim Laden der Seite (`onload`) oder beim Absenden (`onsubmit`).
- `invisible` nur zusammen mit `onfocus`, `onload` oder `onsubmit` verwenden. Mit `off` kann das Captcha nicht gelöst
  werden. Im Inspector wird `invisible` deshalb nicht angeboten.

## Konfiguration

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

| Einstellung                  | Bedeutung                                                                              |
| ---------------------------- | -------------------------------------------------------------------------------------- |
| `hmacSecret`                 | Schlüssel, mit dem die Aufgaben signiert werden                                        |
| `expiresAfterSeconds`        | So lange ist eine Aufgabe gültig, einschließlich der Zeit zum Ausfüllen des Formulars  |
| `cost`                       | Rechenaufwand pro Versuch (PBKDF2-Iterationen)                                         |
| `minCounter`, `maxCounter`   | Der Browser braucht eine zufällige Anzahl Versuche zwischen diesen Werten              |

**Schlüssel:** Ohne `hmacSecret` wird er aus dem Encryption Key von Flow (`Data/Persistent/EncryptionKey`) abgeleitet. Das
reicht in der Regel aus. Ein eigener Schlüssel gehört nicht ins Git, sondern in eine Umgebungsvariable:

```yaml
Wegmeister:
  Altcha:
    hmacSecret: '%env:ALTCHA_HMAC_SECRET%'
```

Ein passender Wert lässt sich mit `openssl rand -hex 32` erzeugen.

**Schwierigkeit:** Höhere Werte bei `minCounter` und `maxCounter` machen Spam teurer, verlängern aber auch die Wartezeit,
vor allem auf älteren Smartphones. Ein höherer Wert bei `cost` belastet zusätzlich den Server, weil er für jede neue
Aufgabe einen Versuch selbst berechnet.

## Anpassung

### Aussehen

Farben und Abstände lassen sich über CSS-Variablen ändern:

```css
:root {
  --altcha-color-primary: #ec0016;
  --altcha-border-radius: 4px;
  --altcha-max-width: 100%;
}
```

Alle Variablen stehen am Anfang von `Resources/Public/JavaScript/Vendor/altcha/altcha.css`.

### Texte und Sprachen

Fehlermeldungen gibt es auf Deutsch, Englisch und Tschechisch (`cs` und `cz`) unter `Resources/Private/Translations`. Die
Texte im Widget kommen von ALTCHA. Für eine weitere Sprache:

1. Die Datei `dist/i18n/<sprache>.js` aus dem npm-Paket `altcha` nach `Resources/Public/JavaScript/Vendor/altcha/i18n/`
   kopieren und in `Resources/Public/JavaScript/Altcha.js` importieren.
2. Die Dateien `Form.xlf` und `ValidationErrors.xlf` übersetzen.

### Eigenes JavaScript-Bundle

Wer das Widget selbst einbindet, schaltet das Script des Packages ab: bei Neos.Form und Neos.Form.Builder mit
`renderingOptions.includeScript: false` im Preset, bei Neos.Fusion.Form mit `includeScript={false}`. Das eigene Bundle muss
dann auch den Worker für `PBKDF2/SHA-256` registrieren.

## Funktionsweise

1. Das Widget holt unter `/altcha/challenge` eine signierte Aufgabe. Weil das erst im Browser passiert, darf die Seite mit
   dem Formular gecacht werden.
2. Der Browser löst die Aufgabe und schreibt das Ergebnis in ein verstecktes Feld.
3. Beim Absenden prüft `Service/AltchaService.php` Signatur, Ablaufzeit und Lösung.
4. Jede Aufgabe gilt nur einmal. Benutzte Signaturen liegen bis zum Ablauf im Cache `Wegmeister_Altcha_UsedChallenges`.
   Enthält ein anderes Feld einen Fehler, muss das Captcha deshalb neu gelöst werden.

Bei Neos.Form und Neos.Form.Builder wird das Ergebnis nicht im Formularstatus gespeichert, das Feld ist in Finishern also
leer. `Wegmeister.DatabaseStorage` ignoriert Captcha-Felder aus dem Form Builder vollständig.

Läuft die Website auf mehreren Servern, brauchen alle denselben Schlüssel und ein gemeinsames Cache-Backend, zum Beispiel
Redis.

## Fehlersuche

| Problem                                    | Ursache                                                                               |
| ------------------------------------------ | ------------------------------------------------------------------------------------- |
| Das Widget erscheint nicht                 | `Altcha.js` fehlt: `./flow resource:publish --collection static` ausführen            |
| „Secure context (HTTPS) required“          | Die Seite wird ohne HTTPS aufgerufen                                                  |
| `/altcha/challenge` liefert 401 oder 404   | Caches leeren. Bei 404 prüfen, ob eine andere Route oder der Webserver die URL abfängt |
| Die Prüfung schlägt immer fehl             | Server mit unterschiedlichen Schlüsseln, oder die Aufgabe ist abgelaufen              |

## Entwicklung

Unit-Tests:

```sh
ddev exec bin/phpunit -c Build/BuildEssentials/PhpUnit/UnitTests.xml DistributionPackages/Wegmeister.Altcha/Tests/Unit
```

### Widget aktualisieren

Das Widget liegt in Version **3.9.0** im Package. `altcha-org/altcha` ab Version 2 braucht das Widget ab Version 3.

```sh
npm pack altcha@3.9.0 && tar -xzf altcha-3.9.0.tgz
TARGET=DistributionPackages/Wegmeister.Altcha/Resources/Public/JavaScript/Vendor/altcha
cp package/dist/external/altcha.min.js package/dist/external/altcha.css package/dist/workers/pbkdf2.js package/LICENSE.txt $TARGET/
cp package/dist/i18n/{cs,de}.js $TARGET/i18n/
```

Dabei die Versionsnummer anpassen, auch hier in der README. Verwendet wird die Variante `external`, weil sie ohne
Inline-Styles und `blob:`-Worker auskommt.

Das Widget steht unter der MIT-Lizenz, siehe `Resources/Public/JavaScript/Vendor/altcha/LICENSE.txt`.

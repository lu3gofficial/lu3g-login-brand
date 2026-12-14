# LU3G Login Brand

Plugin WordPress di LU3G (impostazioni: menu **LU3G → Accesso**; senza LU3G Hub, voce "Accesso LU3G"):
- **Schermata di accesso** nello stile LU3G ("Tema LU3G", la schermata di https://report.lu3g.com riprodotta in WordPress),
  con testi, Google Fonts, quattro entrate animate e la schermata di caricamento dopo l'accesso (nove animazioni).
- **Verifica in due passaggi** (dalla 1.8.0): codice a 6 cifre di un'app di autenticazione, attivabile da ogni utente
  dal profilo con un QR code, codici di recupero, obbligatoria per i ruoli scelti. Il codice si scrive nella stessa
  schermata di accesso LU3G.
- **Stile LU3G in tutta la bacheca** (facoltativo, spento di serie): menu laterale e barra in alto scuri, voci a pillola,
  logo LU3G in cima al menu, font DM Sans, pulsanti e link nei colori LU3G.

L'aspetto "Colori del sito" con "Analizza il sito" è stato tolto nella 1.8.0.

## Installazione su un sito
1. Scarica `lu3g-login-brand.zip` dall'ultima [release](../../releases/latest).
2. WordPress → Plugin → Aggiungi nuovo → Carica plugin → Attiva.
3. Menu LU3G → Accesso: testi, font (tutti i Google Fonts), effetti, sicurezza, bacheca; Salva.
4. Gli aggiornamenti arrivano da soli dalle release di questo repository (Bacheca → Aggiornamenti): non serve configurare nulla.
   Facoltativo: `define( 'LU3G_GITHUB_TOKEN', 'github_pat_...' );` in `wp-config.php` alza il limite di richieste all'API GitHub.

Se sul sito c'è lo snippet WPCode "Schermata di accesso a wp-admin con logo LU3G", il plugin ha la precedenza e lo snippet
non fa nulla: si può disattivare.

## Pubblicare una nuova versione
1. Modifica il codice.
2. Aumenta la versione in `lu3g-login-brand.php` (`Version:` e `const VERSION`) e in `readme.txt`.
3. Aggiungi la sezione della versione in `CHANGELOG.md` (diventa la nota della release).
4. Commit, poi tag e invio:
   ```sh
   git tag v1.2.0 && git push && git push --tags
   ```
5. L'automazione `.github/workflows/release.yml` controlla la versione, crea lo zip e pubblica la release.
   I siti vedono l'aggiornamento in Bacheca → Aggiornamenti (entro 6 ore, o subito con "Controlla di nuovo").

Pacchetto in locale: `sh bin/build.sh` → `dist/lu3g-login-brand.zip`.

## Struttura
- `lu3g-login-brand.php` – avvio, impostazioni, menu, filtri della schermata di accesso.
- `includes/class-totp.php` – codici a tempo (RFC 6238), cifratura del segreto salvato.
- `includes/class-2fa.php` – verifica in due passaggi: passaggio del codice nell'accesso, profilo, ruoli obbligati, colonna Utenti.
- `assets/qr.js` – generatore di QR code scritto per il plugin (nessuna libreria esterna); `assets/2fa.js`, `assets/2fa.css` – riquadro nel profilo.
- `tests/totp.test.php` – prove del codice a tempo con i vettori della RFC 6238 (`php tests/totp.test.php`).
- `assets/lu3g-chiaro.svg`, `assets/lu3g-scuro.svg` – logo LU3G per fondi scuri e per fondi chiari.
- `includes/class-layout-report.php` – aspetto "Tema LU3G" (valore salvato `report`).
- `includes/class-dashboard.php` – stile LU3G e animazioni in tutta la bacheca (opzione "Stile LU3G in tutta la bacheca").
- `includes/class-splash.php` – schermata di caricamento dopo l'accesso.
- `includes/class-fonts.php` – Google Fonts: elenco (`assets/data/google-fonts.json`) e importazione sul sito al salvataggio.
- `includes/class-admin.php`, `assets/admin.css`, `assets/admin-ui.js` – pagina delle impostazioni con anteprima.
- `assets/fonts/` – DM Sans e Manrope (variabili, latin), licenza SIL Open Font License 1.1.
- `includes/class-updater.php` – aggiornamenti dalle release GitHub.

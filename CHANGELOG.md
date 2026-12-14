# Registro delle modifiche

## 1.8.2
- Corretto: passando il mouse sul blocco bianco della voce attiva il fondo spariva (vinceva la regola dell'hover delle
  altre voci) e testo e icona neri non si vedevano più sul nero. Ora il blocco resta bianco anche in hover e con lo stato
  "opensub" che WordPress aggiunge dopo una breve sosta; la voce in hover diventa grigio chiaro.
- Menu laterale più largo: 190px invece di 160px (solo con lo stile LU3G acceso e il menu aperto, da 961px in su).
  Si allineano anche il contenuto, il piè di pagina, l'editor a blocchi (fuori dal tutto schermo), la barra di
  WooCommerce e quella di Elementor.
- Animazioni del menu (con "Animazioni nella bacheca", mai con "riduci animazioni"): blocco della voce attiva che compare
  con un leggero ingrandimento e le sue voci che entrano una dopo l'altra; icona e nome che si spostano appena al
  passaggio del mouse; voci del sottomenu che rientrano in hover; etichette dei gruppi che compaiono; sottomenu a comparsa
  che scivolano dal bordo; freccia di "Riduci menu" che si muove.
- Tra 783px e 960px (menu chiuso a icone da WordPress) l'intestazione mostra solo il logo, più piccolo.

## 1.8.1
- **Menu laterale "blocco bianco"** (stile LU3G della bacheca, scelto tra tre proposte):
  - intestazione con logo LU3G, nome del sito e "Pannello", separata da una riga;
  - voce attiva e il suo sottomenu in un unico blocco bianco arrotondato dentro la colonna, voce del sottomenu attiva
    su grigio chiaro, contatori neri;
  - etichette di gruppo "Contenuti" e "Sistema" al posto dei separatori di WordPress (gli altri separatori restano righe);
  - i sottomenu a comparsa partono dal bordo del menu.
- Corretto: con WordPress 7.2 le icone del menu (ora SVG che prendono il colore del testo) restavano bianche sul fondo
  bianco della voce attiva; anche le icone a immagine (es. LU3G) diventano nere nel blocco.
- Corretto: il sottomenu della voce attiva sporgeva oltre il bordo del menu.

## 1.8.0
- **Verifica in due passaggi.** Ogni utente la attiva dal profilo: QR code (generato nella pagina da `assets/qr.js`,
  scritto per il plugin, nessun servizio esterno) o chiave da scrivere a mano, primo codice per confermare, 10 codici di
  recupero da usare una volta (copia / scarica). All'accesso, dopo la password, la schermata di accesso LU3G chiede il
  codice a 6 cifre (pagina `wp-login.php?action=lu3g_2fa`, stesso stile), con "Ricordami" e la pagina di destinazione
  di prima.
  - Codici TOTP standard (RFC 6238, verificati con i vettori ufficiali): Google Authenticator, Microsoft Authenticator,
    Authy, 1Password… Ogni codice vale una volta; tolleranza di ±30 secondi.
  - Segreto salvato cifrato (AES-256-GCM con i sali di wp-config.php); codici di recupero salvati come hash.
  - Dopo la password l'accesso appena creato (cookie e sessione) si annulla finché il codice non è giusto; gli altri
    plugin legati all'accesso partono solo dopo il codice. 10 minuti e 5 tentativi per passaggio; 10 errori in 15
    minuti bloccano l'utente per 15 minuti. XML-RPC con la sola password bloccato per chi ha la verifica attiva.
  - Menu LU3G → Accesso → Sicurezza: interruttore generale, obbligatoria per i ruoli scelti (chi non l'ha attivata
    resta sul profilo finché non la attiva), quanti utenti l'hanno attiva. Colonna "Due passaggi" in Utenti; un
    amministratore la spegne a un altro utente dal suo profilo. Emergenza: `define( 'LU3G_2FA_OFF', true );`.
- **Stile LU3G in tutta la bacheca** (prima "Colori in tutta la bacheca"), spento di serie: menu e barra come
  report.lu3g.com, voci del menu a pillola, voce attiva bianca, logo LU3G in cima al menu (si può spegnere), font DM Sans.
  Corretto: i pulsanti principali con il focus avevano il testo scuro sul fondo nero.
- **Tolto l'aspetto "Colori del sito"** con "Analizza il sito": resta solo il Tema LU3G (i siti che usavano l'altro
  aspetto passano al Tema LU3G). Tolti anche il riquadro "Firma LU3G" e `assets/admin.js`.
- **Impostazioni sotto il menu LU3G** (LU3G Hub → Accesso), come gli altri plugin LU3G; senza LU3G Hub voce di menu
  "Accesso LU3G". Il vecchio indirizzo Impostazioni → Accesso LU3G porta alla pagina nuova.

## 1.7.4
- `includes/class-updater.php` ora è generato dal modello comune di [lu3g-updater](https://github.com/lu3gofficial/lu3g-updater) (1.0.0), a partire dal nuovo file `.lu3g-updater`. Rispetto a prima l'updater aggiunge da sé il link "Controlla aggiornamenti" nella pagina Plugin, quindi è stato tolto da `action_links()` del plugin (resta il link Impostazioni).
- Release avviabile anche da GitHub, senza computer: *Actions → Release → Run workflow* sul branch `main`. Il tag lo crea l'automazione dalla `Version` del plugin, e si ferma se quella versione è già pubblicata.

## 1.7.3 – 2026-10-27
- Pagina Plugin: link "Controlla aggiornamenti" nella riga del plugin, porta a Bacheca → Aggiornamenti e rilegge subito
  GitHub (senza aspettare le 6 ore della cache).

## 1.7.2 – 2026-10-27
- Pagina delle impostazioni: link "Novità" accanto alla versione, porta alle note delle release su GitHub.
- Prima versione ricevuta in automatico dai siti passati a mano alla 1.7.1 (prova degli aggiornamenti da lu3gofficial).

## 1.7.1 – 2026-10-27
- Aggiornamenti indipendenti dal proprietario del repository GitHub: senza token il pacchetto è il link pubblico di
  download (WordPress lo scarica da solo), con il token l'indirizzo API dell'allegato è riconosciuto qualunque sia il
  proprietario. Così uno spostamento del repository non blocca più "Aggiorna adesso" (con la 1.6.0 succedeva).

## 1.7.0 – 2026-10-27
- L'aspetto "Report LU3G" si chiama ora **Tema LU3G** (il valore salvato resta lo stesso: nessuna impostazione da rifare).
- Nuova scheda **Bacheca** (spenta di serie): i colori dell'aspetto scelto in tutta la bacheca di WordPress – menu laterale,
  barra in alto (anche sul sito), pulsanti, link, campi e componenti dell'editor a blocchi. Con "Tema LU3G" nero e bianco
  come report.lu3g.com, con "Colori del sito" fondo e accento del sito; testi sempre calcolati per restare leggibili.
  "Animazioni nella bacheca": pagine che entrano, sottomenu e menu della barra a comparsa, pulsanti con pressione al clic,
  riquadri della bacheca in sequenza (mai nell'editor a blocchi, mai con "riduci animazioni").
- Schermata di accesso: quattro entrate a scelta (Sale, Zoom, Sfocatura, Cascata) con miniature animate; messaggi che
  scendono dall'alto ed errore con un piccolo scatto. Tema LU3G: freccia del pulsante che scatta all'hover, logo che ruota
  appena, etichette che si accendono, occhio della password animato.
- Schermata di caricamento: tre animazioni nuove (Apertura, Zoom, Scansione), nove in tutto.
- Pagina delle impostazioni: barra delle sezioni che segue lo scorrimento, schede che entrano in sequenza, "Rivedi l'entrata"
  nell'anteprima, miniatura della bacheca con i colori che avrà, rotellina durante il salvataggio.

## 1.6.1 – 2026-10-27
- Il repository è passato all'organizzazione GitHub lu3gofficial: aggiornati Plugin URI, Update URI e sorgente
  degli aggiornamenti (lu3gofficial/lu3g-login-brand). I siti con versioni precedenti si aggiornano comunque,
  perché GitHub reindirizza il vecchio indirizzo.

## 1.6.0 – 2026-10-23
- Schermata di caricamento dopo l'accesso: sei animazioni a scelta (Linea, Dissolvenza, Pulsazione, Anello, Sipario,
  Cerchio), ognuna con una miniatura animata nelle impostazioni e il pulsante "Prova a schermo intero".
- Logo ed effetti della schermata in un piccolo elemento stampato all'apertura della pagina (in_admin_header /
  wp_body_open); lo sfondo resta html::before, presente dal primo disegno. Sempre solo CSS e una volta sola dopo il login.
- Anteprima per gli amministratori: `?lu3g_splash=1&lu3g_splash_style=<nome>`.

## 1.5.0 – 2026-10-23
- Nuova pagina delle impostazioni: intestazione LU3G, schede (Aspetto, Testi, Font, Colori e logo del sito, Effetti,
  Firma LU3G), anteprima della schermata di accesso che si aggiorna mentre si modificano i campi, barra "Salva" fissa
  con avviso di modifiche non salvate.
- Tutti i Google Fonts (1.829 famiglie con caratteri latini) selezionabili per titoli e testi, con ricerca, filtro per
  categoria e anteprima del font. Al salvataggio il font viene scaricato sul sito (wp-content/uploads/lu3g-login-brand/fonts):
  la pagina di accesso non contatta Google.
- "Analizza il sito" aggiorna subito l'anteprima.

## 1.4.0 – 2026-10-23
- Schermata di caricamento dopo l'accesso (opzione "Dopo l'accesso", attiva di serie): logo e riga di avanzamento per circa
  1,3 secondi, poi dissolvenza con leggero scorrimento verso la Bacheca. Una sola volta, sulla prima pagina dopo il login;
  la pagina si carica intanto sotto; solo CSS; con "riduci animazioni" solo una dissolvenza breve.
  Anteprima per gli amministratori: `?lu3g_splash=1` su una pagina di wp-admin.
- Aspetto "Report LU3G": testo dei campi sempre leggibile anche in hover, clic, focus e con il riempimento automatico del
  browser (prima, con l'autocompletamento di Chrome attivo, il fondo tornava chiaro sotto al testo bianco); pagina dichiarata
  scura al browser (color-scheme: dark), come nell'app.

## 1.3.2 – 2026-10-23
- Aspetto "Report LU3G" da telefono: margini laterali di 24px come nell'app.

## 1.3.1 – 2026-10-23
- Aspetto "Report LU3G": la colonna è larga 390px come nell'app (prima si stringeva al contenuto).

## 1.3.0 – 2026-10-23
- Nuovo aspetto "Report LU3G" (predefinito): la schermata di https://report.lu3g.com/login riprodotta in WordPress.
  Fondo #09090b, colonna di 390px, logo LU3G 46px, titolo in Manrope, campi scuri, occhio della password con l'icona
  dell'app, pulsante bianco con freccia, link in una riga sotto il modulo. Font DM Sans e Manrope inclusi nel plugin (SIL OFL).
- Titolo e testo del pulsante modificabili; per le altre pagine (password dimenticata, nuova password) titolo automatico.
- L'aspetto precedente resta disponibile: Impostazioni → Accesso LU3G → Aspetto → "Colori del sito".

## 1.2.1 – 2026-10-23
- "Controlla di nuovo" in Bacheca → Aggiornamenti rilegge subito GitHub (prima poteva usare la release in cache fino a 6 ore).

## 1.2.0 – 2026-10-23
- Interazioni animate nella schermata di accesso (opzione "Animazioni" in Impostazioni → Accesso LU3G, attiva di serie):
  entrata in sequenza di riga d'accento, loghi, modulo e link; alone del colore di accento che si muove piano sullo sfondo;
  pulsante "Accedi" con il colore che scorre all'hover e piccola pressione al clic; campi che si illuminano e si sollevano
  appena quando ci si scrive; loghi che si sollevano al passaggio del mouse.
- Tutte le animazioni si spengono per chi ha "riduci animazioni" nel sistema operativo; solo CSS (transform e opacity).

## 1.1.1 – 2026-10-23
- Repository pubblico: gli aggiornamenti arrivano senza token (LU3G_GITHUB_TOKEN resta facoltativo).
- Collegamento al repository nella pagina dei plugin ("Plugin URI").

## 1.1.0 – 2026-10-23
- Aggiornamenti automatici dalle release GitHub.
- Logo LU3G per fondi chiari: lettere bianche con una classe esplicita (prima restavano nere in alcuni visualizzatori).

## 1.0.0 – 2026-10-23
- Prima versione: schermata di accesso a wp-admin con logo del sito e logo LU3G affiancati, colori e font del sito.
- "Analizza il sito" (Impostazioni → Accesso LU3G) legge logo, colore scuro, colore dei pulsanti e font dalla homepage.

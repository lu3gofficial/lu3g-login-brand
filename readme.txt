=== LU3G Login Brand ===
Versione: 1.8.1
Richiede: WordPress 6.0+, PHP 7.4+

Schermata di accesso a wp-admin nello stile LU3G ("Tema LU3G", come report.lu3g.com), verifica in due passaggi con
un'app di autenticazione e, a scelta, lo stile LU3G in tutta la bacheca di WordPress.
Impostazioni: menu LU3G → Accesso (senza LU3G Hub: voce "Accesso LU3G").

== Installazione su un nuovo sito ==
1. Da LU3G Hub: installa e attiva "LU3G Login Brand". Oppure Plugin → Aggiungi nuovo → Carica plugin → lu3g-login-brand.zip.
2. Menu LU3G → Accesso: testi, font, effetti, sicurezza, bacheca. Salva.
3. Apri la schermata di accesso in una finestra privata per vedere il risultato.

== Verifica in due passaggi ==
- Ogni utente la attiva dal proprio profilo (Utenti → Profilo → "Verifica in due passaggi"): inquadra il QR code con
  l'app (Google Authenticator, Microsoft Authenticator, Authy, 1Password…), scrive il primo codice e salva i 10 codici
  di recupero. Il QR code è generato nella pagina: nessun servizio esterno.
- All'accesso, dopo la password, la schermata di accesso LU3G chiede il codice a 6 cifre (o un codice di recupero).
- Menu LU3G → Accesso → Sicurezza: obbligatoria per alcuni ruoli; colonna "Due passaggi" nell'elenco Utenti; un
  amministratore può spegnerla a un altro utente dal suo profilo.
- Emergenza: define( 'LU3G_2FA_OFF', true ); in wp-config.php spegne il controllo.

== Aggiornamenti ==
Il plugin si aggiorna da solo dalle release di https://github.com/lu3gofficial/lu3g-login-brand (repository pubblico):
le nuove versioni compaiono in Bacheca → Aggiornamenti, senza configurare nulla.

== Font ==
DM Sans e Manrope (assets/fonts) sono distribuiti con licenza SIL Open Font License 1.1.
Gli altri Google Fonts si scelgono in menu LU3G → Accesso → Font: al salvataggio il font scelto viene scaricato in
wp-content/uploads/lu3g-login-brand/fonts/ e la pagina di accesso lo carica dal sito (ogni font mantiene la sua licenza, OFL o Apache).

== Note ==
- Nessun file esterno: i due loghi LU3G (per fondo scuro e per fondo chiaro) sono nella cartella assets.
- I selettori partono da "body.login" perché da WordPress 7.1 lo stile della pagina di accesso arriva dopo quello del plugin.
- La 1.8.0 ha tolto l'aspetto "Colori del sito" e "Analizza il sito": i siti che lo usavano passano al Tema LU3G.
- Se sul sito c'è già una personalizzazione dell'accesso (per esempio uno snippet in WPCode), disattivala per non sovrapporre gli stili.
- Opzioni salvate in wp_options, chiave "lu3g_login_brand".

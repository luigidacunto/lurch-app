# Da dove cominciare: amministratore regionale

> **A chi serve:** amministratori regionali appena arrivati nel pannello, in particolare quando una regione comincia a usare LURCH.

Le cose da fare all'inizio e poi di tanto in tanto, in ordine. Ogni passo rimanda alla pagina che lo spiega nel dettaglio. Rispetto all'amministratore locale ([Da dove cominciare: amministratore locale](05-da-dove-cominciare-admin-locale.md)) il regionale prepara anche il terreno per tutta la regione: comitati, testi, operatori della regione.

## GAIA e LURCH

**GAIA resta il gestionale ufficiale della CRI.** Lì si registrano soci, corsi e qualifiche e lì si generano i certificati: i dati ufficiali sono quelli di GAIA.

LURCH non lo sostituisce. Prende da GAIA soci e qualifiche e ci aggiunge strumenti di lavoro: scadenze delle qualifiche in tutta la regione, organizzazione di corsi ed eventi (preregistrazioni, quote, pasti e pernottamenti, badge, presenze), graduatorie a criteri e punteggi, esami.

Per questo un dato sbagliato si corregge **su GAIA** e poi si reimporta. Una correzione fatta solo in LURCH resta solo in LURCH: non arriva a GAIA né ai certificati.

## 1. Controlla la regione nel pannello

I dati della regione li imposta il **superadmin** in [Comitati regionali](../03-archivi/02-comitati-regionali.md), una voce che l'amministratore regionale non vede. Chiedi che siano completi:

- rappresentante legale, email istituzionale e sede legale, che entrano nei testi della privacy;
- indirizzo del portale della regione e logo;
- **account di posta in uscita**: senza un account completo gli invii degli eventi della regione sono bloccati.

## 2. Completa i comitati locali

In **Archivi → Comitati locali** devono esserci tutti i comitati della regione, con le sottosedi. Il **nome** deve essere scritto come su GAIA: gli import riconoscono il comitato dal nome, e un comitato che manca o è scritto diversamente fa saltare le righe dei suoi soci. Rappresentante legale, sede ed email servono solo ai comitati che organizzano eventi o corsi propri in L.U.R.C.H.: compaiono nel testo privacy di quei moduli e, se mancano, al loro posto si legge «informazione mancante». Non serve compilarli per tutti: basta farlo quando un comitato comincia a usare il pannello (l'amministratore locale non può modificare i dati del proprio comitato).

Vedi [Comitati locali](../03-archivi/03-comitati-locali.md).

## 3. Controlla i testi della regione

Per privacy, email e istruzioni di pagamento esiste un **testo nazionale di partenza** (default globale). Se alla regione serve un testo diverso, ne crei uno per la regione, che vale per i suoi eventi e corsi. Il caso tipico sono le istruzioni di pagamento, con beneficiario e IBAN della regione.

Vedi [Template privacy](../04-impostazioni/02-template-privacy.md), [Template email](../04-impostazioni/04-template-email.md) e [Istruzioni di pagamento](../04-impostazioni/03-istruzioni-pagamento.md).

## 4. Account: amministratori e operatori

Gli **amministratori**, regionali e locali, li attiva l'amministratore del portale su richiesta del presidente del Comitato o di un suo delegato: chi può chiederli, a chi scrivere e cosa indicare è in [Chiedere un nuovo amministratore](../04-impostazioni/01-utenti.md#chiedere-un-nuovo-amministratore). In **Impostazioni → Utenti** li vedi e, se qualcuno non deve più entrare, lo puoi **disattivare**.

Gli **operatori** della regione li crei tu, sempre in **Impostazioni → Utenti**, con i permessi che servono.

Vedi [Utenti](../04-impostazioni/01-utenti.md) e [Ruoli e permessi](03-ruoli-e-permessi.md). Ai nuovi amministratori locali indica la loro pagina di partenza: [Da dove cominciare: amministratore locale](05-da-dove-cominciare-admin-locale.md).

## 5. Importa i soci della regione

Dagli export Excel di GAIA, in **Archivi → Soci → Azioni → Importa da Excel**, in quest'ordine:

1. i **volontari**;
2. i **volontari in estensione**, dopo, perché l'estensione si aggiunge solo a un socio già in archivio;
3. i **dipendenti**, compresi quelli assunti direttamente dal Comitato Regionale, che solo il regionale può importare.

Puoi caricare un file con tutta la regione: le righe di comitati di altre regioni vengono scartate e compaiono tra gli errori. Puoi importare anche i soci di un singolo comitato, e lo può fare anche il suo amministratore locale: conviene stabilire chi se ne occupa.

Vedi [Import da GAIA e soci dimessi](../03-archivi/01-soci/03-import-da-gaia.md).

## 6. Tieni aggiornato l'archivio soci

Rifai l'import quando sai che le liste dei comitati sono cambiate, e comunque un paio di volte l'anno, per sicurezza.

- Con **Segna come dimessi i volontari mancanti da questa lista** scegli l'**ambito**: un comitato locale o tutta la regione. Chi non è più nel file viene segnato come dimesso, non cancellato.
- **Attenzione:** con un file regionale che contiene anche le estensioni il pannello non segna i dimessi: servono due import, uno senza estensioni (per i dimessi) e uno con (per le estensioni). Vedi [Segnare i dimessi](../03-archivi/01-soci/03-import-da-gaia.md#segnare-i-dimessi-e-pulire-le-estensioni).
- **Dipendenti:** l'import aggiunge i rapporti di lavoro ma non li toglie mai. La fine di un rapporto si registra a mano nella [scheda del socio](../03-archivi/01-soci/02-scheda-del-socio.md).

## 7. Carica le qualifiche

Le qualifiche si agganciano ai soci già in archivio: prima i soci, poi le qualifiche. Ci sono due strade.

- **Un corso alla volta, per tutta la regione (la più rapida).** Su GAIA cerca i volontari per titolo, cioè per il corso che ti interessa, esporta l'elenco in Excel e caricalo in **Gestione operativa → Qualifiche → Azioni → Importa Excel G.A.I.A.** L'elenco comprende i volontari che il tuo utente GAIA vede. Vedi [Importare da GAIA](../02-gestione-operativa/05-qualifiche/02-importare-da-gaia.md).
- **Tutto il curriculum dei soci, un comitato alla volta.** Con lo userscript GAIA, pulsante **Importa qualifiche GAIA (comitato)**, che compare nella ricerca qualifiche dopo aver scelto un comitato locale: non esiste un import per tutta la regione. È lento (per 250 soci dai 25 ai 45 minuti, con la scheda del browser aperta): serve la prima volta e ogni tanto, e i comitati se lo possono dividere con i loro amministratori locali. Vedi [Un intero comitato locale](../05-strumenti/01-userscript-bridge-gaia/02-usarlo.md#un-intero-comitato-locale) e, prima, [Installazione e aggiornamento](../05-strumenti/01-userscript-bridge-gaia/01-installazione-e-aggiornamento.md) dello userscript.

Le due strade si possono alternare e i file caricare in qualsiasi ordine: l'import tiene sempre la data più recente.

## 8. Segui le scadenze

In **Gestione operativa → Qualifiche** cerchi su tutta la regione o su un comitato locale, con o senza soci in estensione e dipendenti.

- Il colore della scadenza dice lo stato: verde valida, arancione in scadenza, rosso scaduta.
- **Azioni → Scarica Excel** dà l'elenco con le email.

Vedi [Ricerca ed export](../02-gestione-operativa/05-qualifiche/01-ricerca-ed-export.md).

Le scadenze seguono le regole nazionali del [Catalogo corsi](../03-archivi/04-catalogo-corsi.md), che per te è in sola lettura. Se la regione usa per un corso una validità diversa da quella nazionale, chiedi al superadmin di impostare l'override regionale.

## 9. Corsi, eventi, graduatorie ed esami, quando servono

- **Evento**: lasciando vuoto il comitato locale l'evento è **regionale** e lo vedono gli amministratori regionali; con un comitato locale è di quel comitato. Vedi [Eventi](../02-gestione-operativa/01-eventi/README.md).
- **Corso**: la parte didattica e amministrativa dentro un evento. Vedi [Corsi](../02-gestione-operativa/02-corsi/README.md).
- **Graduatoria**: quando i posti sono limitati e i partecipanti vanno selezionati. Vedi [Graduatorie](../02-gestione-operativa/04-graduatorie/README.md).
- **Esame**: valutazione finale di un corso. Vedi [Esami](../02-gestione-operativa/03-esami.md).

Vedi anche i corsi, gli eventi e le graduatorie dei comitati locali della regione, e i dati sanitari dei soci (allergie, diete), che l'amministratore locale non vede.

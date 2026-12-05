# Da dove cominciare: amministratore locale

> **A chi serve:** amministratori locali appena arrivati nel pannello.

Le cose da fare all'inizio e poi di tanto in tanto, in ordine. Ogni passo rimanda alla pagina che lo spiega nel dettaglio.

## GAIA e LURCH

**GAIA resta il gestionale ufficiale della CRI.** Lì si registrano soci, corsi e qualifiche e lì si generano i certificati: i dati ufficiali sono quelli di GAIA.

LURCH non lo sostituisce. Prende da GAIA soci e qualifiche e ci aggiunge strumenti di lavoro:

- vedere in un colpo chi, nel tuo comitato, ha una qualifica valida, in scadenza o scaduta, ed esportare l'elenco;
- organizzare corsi ed eventi: preregistrazioni, quote, pasti e pernottamenti, badge, presenze;
- selezionare i partecipanti con graduatorie a criteri e punteggi.

Per questo un dato sbagliato si corregge **su GAIA** e poi si reimporta. Una correzione fatta solo in LURCH resta solo in LURCH: non arriva a GAIA né ai certificati.

## 1. Controlla i soci del tuo comitato

In **Archivi → Soci** il filtro è già fissato sul tuo comitato. Controlla che ci siano:

- i **volontari** del comitato;
- i **soci in estensione** e i **dipendenti**, che compaiono accendendo **Includi soci in estensione** e **Includi dipendenti**.

Vedi [Ricerca ed elenco](../03-archivi/01-soci/01-ricerca-ed-elenco.md).

Se mancano, importali dagli export Excel di GAIA in quest'ordine:

1. i volontari;
2. i volontari in estensione, dopo, perché l'estensione si aggiunge solo a un socio già in archivio;
3. i dipendenti.

Vedi [Import da GAIA e soci dimessi](../03-archivi/01-soci/03-import-da-gaia.md).

## 2. Tieni aggiornato l'archivio soci

Rifai l'import dei soci:

- quando sai che la lista del comitato è cambiata (nuovi ingressi, dimissioni, trasferimenti);
- comunque un paio di volte l'anno, per sicurezza.

Con **Segna come dimessi i volontari mancanti da questa lista** acceso, chi non è più nel file viene segnato come dimesso: non viene cancellato. Vedi [Segnare i dimessi](../03-archivi/01-soci/03-import-da-gaia.md#segnare-i-dimessi-e-pulire-le-estensioni).

**Dipendenti:** l'import aggiunge i rapporti di lavoro ma non li toglie mai. Quando un dipendente lascia il comitato, registra a mano la fine del rapporto nella [scheda del socio](../03-archivi/01-soci/02-scheda-del-socio.md).

## 3. Carica le qualifiche

Le qualifiche si agganciano ai soci già in archivio: prima i soci (passi 1 e 2), poi le qualifiche. Ci sono due strade.

- **Un corso alla volta, per tutto il comitato (la più rapida).** Su GAIA cerca i volontari per titolo, cioè per il corso che ti interessa, esporta l'elenco in Excel e caricalo in **Gestione operativa → Qualifiche → Azioni → Importa Excel G.A.I.A.** Bastano pochi minuti per corso: è la strada giusta per i corsi che vuoi seguire. Vedi [Importare da GAIA](../02-gestione-operativa/05-qualifiche/02-importare-da-gaia.md).
- **Tutto il curriculum di tutti i soci.** Con lo userscript GAIA, pulsante **Importa qualifiche GAIA (comitato)** nella ricerca qualifiche. Prende ogni corso di ogni socio, ma è lungo: per un comitato di 250 soci dai 25 ai 45 minuti, con la scheda del browser aperta. Serve la prima volta e ogni tanto. Vedi [Un intero comitato locale](../05-strumenti/01-userscript-bridge-gaia/02-usarlo.md#un-intero-comitato-locale) e, prima, [Installazione e aggiornamento](../05-strumenti/01-userscript-bridge-gaia/01-installazione-e-aggiornamento.md) dello userscript.

Le due strade si possono alternare e i file caricare in qualsiasi ordine: l'import tiene sempre la data più recente.

## 4. Segui le scadenze

In **Gestione operativa → Qualifiche** scegli il corso (anche più di uno) e premi **Avvia ricerca**.

- Il colore della scadenza dice lo stato: verde valida, arancione in scadenza, rosso scaduta.
- Con una sola qualifica puoi ordinare l'elenco per scadenza; **Stato scadenza** tiene solo le valide o solo le scadute.
- **Azioni → Scarica Excel** dà l'elenco con le email, per avvisare chi deve rinnovare.

Vedi [Ricerca ed export](../02-gestione-operativa/05-qualifiche/01-ricerca-ed-export.md). Come si calcola la scadenza: [Qualifiche](../02-gestione-operativa/05-qualifiche/README.md) e [Catalogo corsi](../03-archivi/04-catalogo-corsi.md).

Una qualifica che manca o è sbagliata va corretta su GAIA e reimportata. Se serve subito, la puoi aggiungere a mano: vedi [Qualifiche del socio](../02-gestione-operativa/05-qualifiche/03-qualifiche-del-socio.md).

## 5. Corsi, eventi e graduatorie, quando servono

Non sono obbligatori: servono quando il comitato organizza qualcosa.

- **Evento**: il contenitore di corsi e campi, con la logistica (sede, pasti, pernottamenti, staff, badge, presenze). Vedi [Eventi](../02-gestione-operativa/01-eventi/README.md).
- **Corso**: la parte didattica e amministrativa dentro un evento (iscritti, moduli di preregistrazione, quote, comunicazioni). Vedi [Corsi](../02-gestione-operativa/02-corsi/README.md).
- **Graduatoria**: quando i posti sono limitati e i partecipanti vanno selezionati tra chi si candida. Vedi [Graduatorie](../02-gestione-operativa/04-graduatorie/README.md).

# Notizie

> **A chi serve:** amministratori (superadmin, regionali e locali). Gli operatori non vedono questa voce.

Le **notizie** sono comunicazioni interne sul funzionamento del pannello: una novità, una manutenzione, un'indicazione su come lavorare. Le ultime 5 compaiono nella Dashboard, nel riquadro **Ultime notizie**; la voce **Notizie** del menu, subito sotto Dashboard, le elenca tutte.

## Chi scrive e chi legge

| Ruolo | Scrive | Legge |
|---|---|---|
| **Superadmin** | Notizie per tutte le regioni o per alcune | Tutte |
| **Amministratore regionale** | Notizie per la sua regione | Quelle destinate agli amministratori regionali della sua regione |
| **Amministratore locale** | — | Quelle destinate agli amministratori locali della sua regione |

Il superadmin modifica tutte le notizie; l'amministratore regionale solo quelle della sua regione, anche se scritte da un altro amministratore regionale.

## Leggere

Nell'elenco un clic sulla riga apre la notizia, all'indirizzo `/admin/notizie/` seguito dal suo numero. Il filtro **Archiviate** mostra le notizie tolte dalla Dashboard, che restano consultabili. Le icone di modifica compaiono solo sulle notizie che puoi modificare.

<!-- screenshot: route=/admin/notizie · v1.88.0 · 2026-12-05 · admin regionale -->
![Elenco delle notizie](../../immagini/notizie/elenco.png)

Nella pagina della notizia, sopra il testo, ci sono data, autore e destinatari; chi può modificarla trova il pulsante **Azioni**.

<!-- screenshot: route=/admin/notizie/{id} · v1.88.0 · 2026-12-05 · admin regionale -->
![Una notizia aperta](../../immagini/notizie/notizia.png)

## Scrivere una notizia

**Notizie → Nuova notizia**:

<!-- screenshot: route=/admin/notizie/create · v1.88.0 · 2026-12-05 · admin regionale -->
![Nuova notizia scritta da un amministratore regionale](../../immagini/notizie/nuova.png)

- **Titolo** e **Testo**: il testo ammette grassetto, corsivo, elenchi e collegamenti.
- **Destinatari**: amministratori regionali, amministratori locali o entrambi.
- **Tutte le regioni** (solo superadmin): spento, compare **Regioni**, dove si scelgono le regioni destinatarie. L'amministratore regionale scrive sempre e solo per la sua regione.
- **Pubblicata**: spenta, la notizia resta in **bozza** e la vede solo chi può modificarla. Accesa, compare subito ai destinatari, con la data di pubblicazione; correzioni successive non cambiano la data.

## Notizie fissate

Il superadmin può segnare una notizia come **Fissata**: nella Dashboard resta in fondo al riquadro **Ultime notizie**, sotto **In evidenza**, anche quando ne arrivano di nuove, e nell'elenco ha l'icona del segnalibro accanto al titolo. Al massimo 2 notizie fissate per ciascun ruolo destinatario; per fissarne un'altra bisogna prima togliere la spunta a una delle due.

Le notizie fissate di partenza sono le **guide rapide**, una per gli amministratori regionali e una per i locali: riassumono da dove cominciare e rimandano alle pagine di questa guida. Sono il punto di riferimento anche per chi torna nel pannello dopo molto tempo.

## Archiviare

Le notizie non si cancellano. Una notizia superata si **archivia** (dalla pagina della notizia, **Azioni → Archivia**, o dal menu a tre puntini della riga): esce dalla Dashboard e resta tra le archiviate. **Ripristina** la rimette in Dashboard; se era fissata, archiviandola perde il posto in evidenza, che va rimesso a mano.

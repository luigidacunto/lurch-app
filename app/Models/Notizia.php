<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Notizia interna del pannello. Scrivono il superadmin (a tutte le regioni o ad alcune) e
 * l'amministratore regionale (solo alla propria regione); leggono gli amministratori regionali
 * e locali indicati in `ruoli_destinatari`. Gli operatori non leggono notizie.
 */
class Notizia extends Model
{
    protected $table = 'notizie';

    /** Ruoli che possono ricevere una notizia. */
    public const RUOLI_DESTINATARI = [
        'admin'        => 'Amministratori regionali',
        'admin_locale' => 'Amministratori locali',
    ];

    /** Notizie fissate (pubblicate e non archiviate) al massimo per ciascun ruolo destinatario. */
    public const MAX_FISSATE_PER_RUOLO = 2;

    protected $fillable = [
        'titolo', 'corpo', 'autore_id', 'comitato_regionale_id', 'tutte_le_regioni',
        'ruoli_destinatari', 'fissata', 'pubblicata_at', 'archiviata_at',
    ];

    protected $casts = [
        'tutte_le_regioni'  => 'boolean',
        'fissata'           => 'boolean',
        'ruoli_destinatari' => 'array',
        'pubblicata_at'     => 'datetime',
        'archiviata_at'     => 'datetime',
    ];

    public function autore(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autore_id');
    }

    /** Regione dell'amministratore regionale che l'ha scritta; vuota per le notizie del superadmin. */
    public function comitatoRegionale(): BelongsTo
    {
        return $this->belongsTo(ComitatoRegionale::class, 'comitato_regionale_id');
    }

    /** Regioni destinatarie, quando non è indirizzata a tutte. */
    public function regioni(): BelongsToMany
    {
        return $this->belongsToMany(ComitatoRegionale::class, 'notizia_comitato_regionale', 'notizia_id', 'comitato_regionale_id');
    }

    public static function puoScrivere(?User $user): bool
    {
        return (bool) ($user?->isSuperadmin() || $user?->isAdmin());
    }

    public static function puoLeggere(?User $user): bool
    {
        return (bool) ($user?->isSuperadmin() || $user?->isAdmin() || $user?->isAdminLocale());
    }

    /** Solo il superadmin fissa le notizie (decisione del proprietario, 2026-12-05). */
    public static function puoFissare(?User $user): bool
    {
        return (bool) $user?->isSuperadmin();
    }

    /**
     * Ruoli destinatari (etichette) che hanno già il numero massimo di notizie fissate
     * pubblicate e non archiviate, esclusa la notizia $esclusaId. Vuoto = si può fissare.
     *
     * @param  array<int, string>  $ruoli
     * @return array<int, string>
     */
    public static function ruoliSenzaPostiFissi(array $ruoli, ?int $esclusaId = null): array
    {
        return collect($ruoli)
            ->filter(fn (string $ruolo) => static::query()
                ->where('fissata', true)
                ->whereNotNull('pubblicata_at')
                ->whereNull('archiviata_at')
                ->whereJsonContains('ruoli_destinatari', $ruolo)
                ->when($esclusaId, fn (Builder $q) => $q->whereKeyNot($esclusaId))
                ->count() >= static::MAX_FISSATE_PER_RUOLO)
            ->map(fn (string $ruolo) => mb_strtolower(static::RUOLI_DESTINATARI[$ruolo] ?? $ruolo))
            ->values()
            ->all();
    }

    /** Il superadmin modifica tutto; l'amministratore regionale solo le notizie della propria regione. */
    public function puoModificare(?User $user): bool
    {
        if ($user?->isSuperadmin()) {
            return true;
        }

        return (bool) $user?->isAdmin()
            && $this->comitato_regionale_id !== null
            && $this->comitato_regionale_id === $user->comitato_regionale_id;
    }

    /** Notizie pubblicate, non archiviate, indirizzate al ruolo e alla regione dell'utente. */
    public function scopePerLettore(Builder $query, User $user): Builder
    {
        $query->whereNotNull('pubblicata_at')->whereNull('archiviata_at');

        return $user->isSuperadmin() ? $query : $query->where(fn (Builder $q) => $this->destinataA($q, $user));
    }

    /**
     * Elenco del pannello: le notizie destinate all'utente (anche archiviate) più quelle che può
     * modificare (anche bozze). Nessuna per chi non legge notizie.
     */
    public function scopeVisibiliA(Builder $query, User $user): Builder
    {
        if ($user->isSuperadmin()) {
            return $query;
        }
        if (! static::puoLeggere($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where(fn (Builder $d) => $this->destinataA($d->whereNotNull('pubblicata_at'), $user));
            if ($user->isAdmin()) {
                $q->orWhere('comitato_regionale_id', $user->comitato_regionale_id);
            }
        });
    }

    private function destinataA(Builder $query, User $user): Builder
    {
        return $query
            ->whereJsonContains('ruoli_destinatari', $user->ruolo)
            ->where(fn (Builder $r) => $r
                ->where('tutte_le_regioni', true)
                ->orWhereHas('regioni', fn (Builder $c) => $c->where('comitati_regionali.id', $user->comitato_regionale_id)));
    }

    public function stato(): string
    {
        return match (true) {
            $this->archiviata_at !== null => 'Archiviata',
            $this->pubblicata_at !== null => 'Pubblicata',
            default                       => 'Bozza',
        };
    }
}

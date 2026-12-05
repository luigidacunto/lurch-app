<?php

namespace App\Services;

use App\Models\ComitatoLocale;
use App\Models\ComitatoRegionale;
use App\Models\ComitatoSottosede;
use App\Models\QualificaSocio;
use App\Models\Socio;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Numeri della dashboard sui soci gestiti dall'utente: stesso territorio della ricerca
 * qualifiche (QualificheSociQueryBuilder::limitaAlTerritorio, estensioni comprese),
 * solo soci attivi (non dimessi, non eliminati).
 */
class StatisticheDashboard
{
    /** Prefisso delle colonne di soci per il livello dell'utente; null = superadmin. */
    private ?string $colonna;

    private ?int $id;

    public function __construct(private User $user)
    {
        [$this->colonna, $this->id] = QualificheSociQueryBuilder::ambito($user) ?? [null, null];
    }

    public function livello(): string
    {
        return match ($this->colonna) {
            'comitato_locale'    => 'locale',
            'comitato_regionale' => 'regionale',
            default              => 'nazionale',
        };
    }

    public function soci(): Builder
    {
        $query = Socio::query()->whereNull('dimesso_il');
        QualificheSociQueryBuilder::limitaAlTerritorio($query, $this->user, includiEstensioni: true);

        return $query;
    }

    /** Soci con il legame indicato nel territorio: '' appartenenza, '_estensione', '_dipendente'. */
    private function conLegame(string $legame): Builder
    {
        // Senza territorio (superadmin) il livello regionale basta: chi ha il comitato
        // locale ha sempre anche quello regionale.
        $colonna = ($this->colonna ?? 'comitato_regionale') . $legame . '_id';

        return $this->soci()->when(
            $this->id !== null,
            fn ($q) => $q->where($colonna, $this->id),
            fn ($q) => $q->whereNotNull($colonna),
        );
    }

    /** @return array<string, int> */
    public function conteggiSoci(): array
    {
        return [
            'totale'        => $this->soci()->count(),
            'volontari'     => $this->conLegame('')->count(),
            'estensione'    => $this->conLegame('_estensione')->count(),
            'dipendenti'    => $this->conLegame('_dipendente')->count(),
            'senza_email'   => $this->soci()->where(fn ($q) => $q->whereNull('email')->orWhere('email', ''))->count(),
            'senza_id_gaia' => $this->soci()->whereNull('gaia_persona_id')->count(),
        ];
    }

    /** @return array{comitati: int, regioni: int|null}|null  null per il livello locale */
    public function conteggiComitati(): ?array
    {
        return match ($this->livello()) {
            'locale'    => null,
            'regionale' => ['comitati' => ComitatoLocale::where('attivo', true)->where('comitato_regionale_id', $this->id)->count(), 'regioni' => null],
            default     => ['comitati' => ComitatoLocale::where('attivo', true)->count(), 'regioni' => ComitatoRegionale::where('attivo', true)->count()],
        };
    }

    /**
     * I 5 comitati locali (o, per il livello locale, sottocomitati) con più volontari.
     *
     * @return array<int, array{nome: string, volontari: int}>
     */
    public function piuNumerosi(): array
    {
        [$gruppo, $modello] = $this->livello() === 'locale'
            ? ['sottosede_appartenenza_id', ComitatoSottosede::class]
            : ['comitato_locale_id', ComitatoLocale::class];

        $righe = $this->conLegame('')
            ->whereNotNull($gruppo)
            ->groupBy($gruppo)
            ->orderByDesc('volontari')
            ->orderBy($gruppo)
            ->limit(5)
            ->toBase()
            ->get([DB::raw("{$gruppo} as id"), DB::raw('count(*) as volontari')]);

        $nomi = (new $modello)->newQueryWithoutScopes()->whereIn('id', $righe->pluck('id'))->pluck('nome', 'id');

        return $righe
            ->map(fn ($r) => ['nome' => $nomi[$r->id] ?? '—', 'volontari' => (int) $r->volontari])
            ->all();
    }

    /** @return array<string, int> */
    public function conteggiQualifiche(): array
    {
        // Le righe dei corsi aggregatori sono calcolate dalle altre: contarle raddoppierebbe.
        $qualifiche = fn () => QualificaSocio::query()
            ->whereIn('socio_id', $this->soci()->select('soci.id'))
            ->whereHas('catalogoCorso', fn ($q) => $q->where('aggregatore', false));

        $oggi = today();

        return [
            'totale'       => $qualifiche()->count(),
            'soci'         => $qualifiche()->distinct()->count('socio_id'),
            'scadute'      => $qualifiche()->whereDate('scadenza_calcolata', '<', $oggi)->count(),
            'in_scadenza'  => $qualifiche()->whereBetween('scadenza_calcolata', [$oggi, $oggi->copy()->addMonths(3)])->count(),
        ];
    }
}

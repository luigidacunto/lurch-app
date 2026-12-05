<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\NotiziaResource;
use App\Models\Notizia;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Dashboard: le ultime 5 notizie pubblicate per l'utente (amministratori; gli operatori non le ricevono). */
class UltimeNotizie extends Widget
{
    protected static ?int $sort = -1;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.ultime-notizie';

    public static function canView(): bool
    {
        return Notizia::puoLeggere(auth()->user());
    }

    /** Le ultime 5 non fissate. */
    public function notizie(): Collection
    {
        return $this->elenco(false, 5);
    }

    /** Le fissate, in fondo sotto «In evidenza»: non scorrono via con le notizie nuove. */
    public function fissate(): Collection
    {
        return $this->elenco(true, null);
    }

    /** @return Collection<int, array{titolo:string, url:string, data:string, autore:string, estratto:string}> */
    private function elenco(bool $fissate, ?int $quante): Collection
    {
        return Notizia::perLettore(auth()->user())
            ->where('fissata', $fissate)
            ->with('autore')
            ->latest('pubblicata_at')
            ->when($quante, fn ($q) => $q->limit($quante))
            ->get()
            ->map(fn (Notizia $n) => [
                'titolo'   => $n->titolo,
                'url'      => NotiziaResource::getUrl('view', ['record' => $n]),
                'data'     => $n->pubblicata_at->format('d/m/Y'),
                'autore'   => $n->autore?->name ?? '—',
                'estratto' => self::estratto($n->corpo),
            ]);
    }

    /** Inizio del testo senza HTML: paragrafi, voci di elenco e a capo diventano spazi. */
    public static function estratto(?string $html): string
    {
        $testo = strip_tags(preg_replace('#</(p|li|h[1-6]|div|blockquote)>|<br\s*/?>#i', '$0 ', (string) $html));

        return Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode($testo))), 160);
    }

    public function urlTutte(): string
    {
        return NotiziaResource::getUrl();
    }
}

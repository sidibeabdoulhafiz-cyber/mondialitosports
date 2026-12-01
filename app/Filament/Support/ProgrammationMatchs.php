<?php

namespace App\Filament\Support;

use App\Services\Competition\Notifications;
use App\Services\Competition\Programmation;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Formulaire de programmation en masse (un tour, ou les matchs cochés dans la liste) avec aperçu avant validation. */
final class ProgrammationMatchs
{
    public static function champs(Collection $matchs): array
    {
        return [
            Text::make($matchs->count().' match(s) à programmer. Les matchs commencés ou terminés ne sont jamais déplacés.')->color('gray'),
            Grid::make(3)->schema([
                DatePicker::make('date')->label('Date du 1er match')->required()->native(false)->displayFormat('d/m/Y')->default(today()->addDay())->live(),
                TimePicker::make('heure')->label('Heure du 1er match')->required()->seconds(false)->default('15:00')->live(),
                TextInput::make('intervalle')->label('Minutes entre deux créneaux')->numeric()->integer()->minValue(10)->maxValue(600)->default(60)->required()->live(onBlur: true),
            ]),
            Grid::make(2)->schema([
                TagsInput::make('terrains')->label('Terrains (un match par terrain et par créneau)')->placeholder('Ex. : Stade municipal')->live(),
                TimePicker::make('fin')->label('Pas de match après')->seconds(false)->default('21:00')->live(),
            ]),
            Text::make(function (Get $get) use ($matchs) {
                if (! $get('date') || ! $get('heure')) {
                    return '';
                }
                $plan = app(Programmation::class)->proposer($matchs, self::debut($get('date'), $get('heure')), (int) ($get('intervalle') ?: 60), (array) ($get('terrains') ?? []), substr((string) ($get('fin') ?: '21:00'), 0, 5));
                $lignes = $matchs->take(8)->map(fn ($m) => ($m->equipeDomicile?->nom ?? '?').' – '.($m->equipeExterieur?->nom ?? '?').' : '
                    .$plan[$m->id]['date']->translatedFormat('D j M H\hi').($plan[$m->id]['terrain'] ? ' · '.$plan[$m->id]['terrain'] : ''));

                return 'Aperçu : '.$lignes->implode(' | ').($matchs->count() > 8 ? ' | … et '.($matchs->count() - 8).' autre(s)' : '');
            })->color('gray'),
            Toggle::make('prevenir')->label('Envoyer à chaque président le programme de son équipe par e-mail')->default(true),
        ];
    }

    public static function appliquer(Collection $matchs, array $data): int
    {
        $plan = app(Programmation::class)->proposer($matchs, self::debut($data['date'], $data['heure']), (int) $data['intervalle'], (array) ($data['terrains'] ?? []), substr((string) ($data['fin'] ?? '21:00'), 0, 5));
        $n = app(Programmation::class)->appliquer($plan, auth()->user());
        if ($n && ! empty($data['prevenir'])) {
            app(Notifications::class)->matchs($matchs->map->fresh(), 'Programme de vos matchs');
        }

        return $n;
    }

    private static function debut($date, $heure): Carbon
    {
        return Carbon::parse(Carbon::parse($date)->toDateString().' '.substr((string) $heure, 0, 5));
    }
}

<?php

namespace App\Support;

/**
 * Villes et villages proposés dans les listes (tournois, équipes).
 * Département de Toumodi : chefs-lieux de sous-préfecture et villages (recensement RGPH 2014),
 * plus les grandes villes du pays.
 */
final class Localites
{
    public const GRANDES_VILLES = [
        'Abidjan', 'Bouaké', 'Daloa', 'Yamoussoukro', 'San-Pédro', 'Korhogo', 'Man', 'Gagnoa', 'Abengourou', 'Divo',
        'Dimbokro', 'Tiébissou', 'Taabo', 'Djékanou',
    ];

    public const DEPARTEMENT_TOUMODI = [
        // Sous-préfecture de Toumodi
        'Toumodi', 'Abli-Aloukro', 'Abli-Bonikro', 'Agbagnassou', 'Akouékouadiokro', 'Bendressou', 'Blé', 'Diékèkro',
        'Kahankro', 'Ouaouakro', 'Pokoukro', 'Sakassou', 'Toto-Kouassikro', 'Akakro N’zikpri', 'Akunvikro', 'Anikro',
        'Assounvouè', 'Bofrébo', 'Comékro', 'Dougba', 'Kadjokro', 'Kouamé-Bonou', 'Lahourébo', 'Lomo-Sud',
        'Loukou-Yaokro', 'N’doukahakro', 'Tontonou', 'Tontonou-Koffikro', 'Yobouébo', 'Zahakro',
        // Sous-préfecture de Kokumbo
        'Kokumbo', 'Kimoukro', 'Kplessou', 'Makankouamékro', 'Niamkey Konankro', 'N’zabonou', 'Oko',
        // Sous-préfecture de Kpouèbo
        'Kpouèbo', 'Adaou', 'Akakro-N’gban', 'Assakra', 'Dida-Blé', 'Dida-Kouadiokro', 'Dida-N’glossou', 'Dida-Yaokro',
        'Kalékoua', 'Moronou', 'Oussou', 'Zougoussi',
        // Sous-préfecture d'Angoda
        'Angoda', 'Assafou', 'Djangoménou', 'Gbakroukro', 'Gbofia', 'Kétékré-Bonikro', 'Koffidjèkro',
    ];

    public static function toutes(): array
    {
        return array_values(array_unique([...self::DEPARTEMENT_TOUMODI, ...self::GRANDES_VILLES]));
    }
}

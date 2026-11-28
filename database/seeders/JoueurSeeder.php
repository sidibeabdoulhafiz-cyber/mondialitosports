<?php

namespace Database\Seeders;

use App\Models\Joueur;
use Illuminate\Database\Seeder;

class JoueurSeeder extends Seeder
{
    public function run(): void
    {
        // Postes IDs :
        // 1=Gardien, 2=Défenseur central, 3=Latéral droit, 4=Latéral gauche
        // 5=Milieu défensif, 6=Milieu central, 7=Milieu offensif
        // 8=Ailier droit, 9=Ailier gauche, 10=Attaquant de pointe

        $nomsParEquipe = [
            1  => [['Koné', 'Salif'], ['Bamba', 'Cheick'], ['Coulibaly', 'Lassina'], ['Traoré', 'Ousmane'], ['Diallo', 'Ibrahima'], ['Camara', 'Moussa'], ['Touré', 'Adama'], ['Fofana', 'Seydou'], ['Keita', 'Dramane'], ['Doumbia', 'Lacina']],
            2  => [['Gbagbo', 'Didier'], ['Drogba', 'Wilfried'], ['Kalou', 'Serge'], ['Zokora', 'Aristide'], ['Toure', 'Yaya'], ['Sery', 'Jean'], ['Kone', 'Arouna'], ['Tiote', 'Cheick'], ['Tiene', 'Siaka'], ['Gervinho', 'Chris']],
            3  => [['Ouattara', 'Issiaka'], ['Diabaté', 'Souleymane'], ['Sanogo', 'Adama'], ['Dao', 'Hamidou'], ['Cissé', 'Mamadou'], ['Bah', 'Tidiane'], ['Sy', 'Boubacar'], ['Barry', 'Ibrahima'], ['Baldé', 'Alpha'], ['Diallo', 'Mamadou']],
            4  => [['Yao', 'Kouassi'], ['Eboué', 'Gilles'], ['N\'Dri', 'Hervé'], ['Konaté', 'Basile'], ['Ahui', 'Stephane'], ['Koffi', 'Wilfried'], ['Assou', 'Junior'], ['Gboko', 'Franck'], ['Doho', 'Arsene'], ['Brou', 'Narcisse']],
            5  => [['Djibril', 'Cissé'], ['Keita', 'Naby'], ['Diarra', 'Mahamadou'], ['Sissoko', 'Moussa'], ['Kanté', 'Lassana'], ['Kouyaté', 'Cheick'], ['Camara', 'Seydou'], ['Bah', 'El Hadj'], ['Soumah', 'Ibrahima'], ['Bangoura', 'Mamadou']],
            6  => [['Sow', 'Moussa'], ['Dieng', 'Pape'], ['Gueye', 'Idrissa'], ['Sarr', 'Ismaila'], ['Ndoye', 'Bamba'], ['Fall', 'Cheikh'], ['Mbaye', 'Lamine'], ['Diouf', 'Elhadji'], ['Faye', 'Abdoulaye'], ['Coly', 'Ferdinand']],
            7  => [['Zaha', 'Wilfried'], ['Gradel', 'Max'], ['Bony', 'Wilfried'], ['Dié', 'Jean'], ['Aka', 'Didier'], ['Konan', 'Sylvain'], ['Gnaly', 'Romaric'], ['Digbo', 'Gilles'], ['Irie', 'Sébastien'], ['Niangbo', 'Cyriac']],
            8  => [['Tetteh', 'Kwame'], ['Mensah', 'John'], ['Ayew', 'Andre'], ['Boateng', 'Kevin'], ['Appiah', 'Stephen'], ['Muntari', 'Sulley'], ['Gyan', 'Asamoah'], ['Pimpong', 'Matthew'], ['Annan', 'Michael'], ['Essien', 'Michael']],
            9  => [['Dembélé', 'Moussa'], ['Traoré', 'Bertrand'], ['Sidibé', 'Djibril'], ['Sissoko', 'Yaya'], ['Maïga', 'Cheick'], ['Koné', 'Lassana'], ['Coulibaly', 'Souleymane'], ['Haïdara', 'Abdoulaye'], ['Diakité', 'Adama'], ['Bagayoko', 'Salif']],
            10 => [['Touré', 'Kolo'], ['Drogba', 'Junior'], ['Koné', 'Arouna'], ['Zoro', 'Marc'], ['Meïté', 'Bernard'], ['Aké', 'Carlos'], ['Douré', 'Blaise'], ['Niangoran', 'Franck'], ['Konaté', 'Abou'], ['Gosso', 'Jean-Jacques']],
            11 => [['Eto\'o', 'Samuel Jr'], ['Song', 'Alex Jr'], ['Bassong', 'Sébastien'], ['Mbia', 'Stéphane'], ['Webó', 'Pierre'], ['Choupo', 'Eric'], ['Nkoulou', 'Nicolas'], ['Matip', 'Joël'], ['Djoum', 'Arnaud'], ['Siani', 'Mathieu']],
            12 => [['Doumbia', 'Seydou'], ['Traoré', 'Adama'], ['Diaby', 'Abou'], ['Coulibaly', 'Cheick'], ['Bakayoko', 'Tiémoué'], ['Fofana', 'Wesley'], ['Konaté', 'Ibrahima'], ['Camara', 'Lassana'], ['Diabaté', 'Cheick'], ['Kouyaté', 'Ismaël']],
            13 => [['Sessegnon', 'Stéphane'], ['Togo', 'Komlan'], ['Adebayor', 'Mfm'], ['Gakpé', 'Sérgio'], ['Romao', 'Jean'], ['Nibombé', 'Dare'], ['Salifou', 'Moustapha'], ['Latyr', 'Adidja'], ['Agassa', 'Kossi'], ['Dossevi', 'Thomas']],
            14 => [['Didi', 'Hamza'], ['Lacen', 'Medhi'], ['Brahimi', 'Yacine'], ['Mandi', 'Aïssa'], ['Bensebaini', 'Ramy'], ['Benzia', 'Yassine'], ['Ghoulam', 'Faouzi'], ['Slimani', 'Islam'], ['Mahrez', 'Riyad'], ['Feghouli', 'Sofiane']],
            15 => [['Yaya', 'Sanogo'], ['Cheick', 'Fantamadi'], ['Moussa', 'Diabaté'], ['Adama', 'Ouattara'], ['Kalilou', 'Traoré'], ['Sory', 'Konaté'], ['Fousseny', 'Coulibaly'], ['Oumar', 'Sissoko'], ['Hassane', 'Camara'], ['Lassine', 'Sinayoko']],
            16 => [['Ebosele', 'Festy'], ['Ajala', 'Tunde'], ['Okafor', 'Noah Jr'], ['Chukwueze', 'Samuel Jr'], ['Ndidi', 'Onyinye Jr'], ['Iheanacho', 'Kelechi Jr'], ['Lookman', 'Ademola Jr'], ['Awoniyi', 'Taiwo Jr'], ['Aribo', 'Joe Jr'], ['Aina', 'Ola Jr']],
            17 => [['Ziyech', 'Hakim Jr'], ['En-Nesyri', 'Youssef Jr'], ['Ounahi', 'Azzedine Jr'], ['Hakimi', 'Achraf Jr'], ['Aguerd', 'Nayef Jr'], ['Bono', 'Yassine Jr'], ['Amrabat', 'Sofyan Jr'], ['Boufal', 'Sofiane Jr'], ['Sabiri', 'Abdelhamid Jr'], ['El Yamiq', 'Jawad Jr']],
            18 => [['Kessié', 'Franck Jr'], ['Pepe', 'Nicolas Jr'], ['Sangaré', 'Ibrahim Jr'], ['Haller', 'Sébastien Jr'], ['Zaha', 'Wilfried Jr'], ['Gradel', 'Max Jr'], ['Konan', 'Ghislain'], ['Ouattara', 'Simon'], ['Gbamin', 'Jean'], ['Konaté', 'Yacouba']],
            19 => [['Salah', 'Mo Jr'], ['Mané', 'Sadio Jr'], ['Koulibaly', 'Kalidou Jr'], ['Mendy', 'Edouard Jr'], ['Gueye', 'Pape Jr'], ['Sarr', 'Ismaïla Jr'], ['Diatta', 'Krepin Jr'], ['Diallo', 'Seny'], ['Sabaly', 'Youssouf'], ['Jakobs', 'Fodé']],
            20 => [['Sané', 'Leroy Jr'], ['Gnabry', 'Serge Jr'], ['Müller', 'Thomas Jr'], ['Kimmich', 'Joshua Jr'], ['Goretzka', 'Leon Jr'], ['Rüdiger', 'Antonio Jr'], ['Süle', 'Niklas Jr'], ['Musiala', 'Jamal Jr'], ['Wirtz', 'Florian Jr'], ['Havertz', 'Kai Jr']],
        ];

        $postes = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
        $dorsards = [1, 5, 8, 10, 9, 3, 7, 11, 6, 4];

        $equipes = \App\Models\Equipe::orderBy('id')->pluck('id')->values();

        foreach ($equipes as $index => $equipeId) {
            $joueurs = $nomsParEquipe[$index + 1]; // clé 1 à 20

            foreach ($joueurs as $jIndex => $joueur) {
                Joueur::create([
                    'equipe_id'      => $equipeId, // ← vrai ID
                    'poste_id'       => $postes[$jIndex],
                    'nom'            => $joueur[0],
                    'prenom'         => $joueur[1],
                    'dorsard'        => $dorsards[$jIndex],
                    'est_actif'      => true,
                    'date_naissance' => '200' . rand(0, 5) . '-0' . rand(1, 9) . '-' . rand(10, 28),
                ]);
            }
        }
    }
}

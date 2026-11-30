<?php

namespace App\Console\Commands;

use App\Services\SasPay;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Test de la connexion SasPay : php artisan saspay:test 100
 * Crée une page de paiement de test (aucun paiement réel avec une clé sk_test_…) et affiche son adresse,
 * puis vérifie son statut : php artisan saspay:test --session=ID
 */
class TesterSasPay extends Command
{
    protected $signature = 'saspay:test {montant=100} {--session= : vérifier le statut d’une page de paiement déjà créée}';

    protected $description = 'Teste la connexion à SasPay (création d’une page de paiement de test)';

    public function handle(): int
    {
        if (! SasPay::estConfigure()) {
            $this->error('Ajoutez SASPAY_SECRET_KEY=sk_test_… dans le fichier .env, puis relancez.');

            return self::FAILURE;
        }
        $this->info('Mode : '.(SasPay::estTest() ? 'TEST (aucun argent réel)' : 'PRODUCTION (argent réel !)').' · '.SasPay::urlApi());
        $http = Http::baseUrl(SasPay::urlApi())->withToken((string) config('mondialito.saspay.cle'))->acceptJson()->timeout(30);

        // Réglages du compte : réseaux et codes OTP éventuels
        $tarifs = $http->get('/pricing/my-rates/');
        if ($tarifs->status() === 401) {
            $this->error('Clé refusée par SasPay (401) : vérifiez SASPAY_SECRET_KEY.');

            return self::FAILURE;
        }
        if ($tarifs->successful()) {
            $this->info('Clé acceptée. Réseaux du compte :');
            foreach ((array) ($tarifs->json('data') ?? $tarifs->json()) as $t) {
                if (is_array($t)) {
                    $this->line('  · '.collect($t)->only(['network', 'network_code', 'country', 'payin_fee', 'otp_required'])->map(fn ($v, $k) => $k.'='.json_encode($v, JSON_UNESCAPED_UNICODE))->implode(' '));
                }
            }
        }

        if ($id = $this->option('session')) {
            $r = $http->get('/checkout-sessions/'.$id.'/status/');
            $this->line(json_encode($r->json(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return $r->successful() ? self::SUCCESS : self::FAILURE;
        }

        $r = $http->asJson()->post('/checkout-sessions/', [
            'amount' => number_format((int) $this->argument('montant'), 2, '.', ''),
            'currency' => 'XOF',
            'country' => config('mondialito.saspay.pays'),
            'description' => 'Test Mondialito Sports',
            'customer_email' => config('mondialito.email'),
            'customer_name' => 'Test Mondialito',
            'return_url' => url('/'),
            'metadata' => ['test' => true],
        ]);
        $d = $r->json('data') ?? $r->json();
        if (! $r->successful() || empty($d['checkout_url'])) {
            $this->error('Échec ('.$r->status().') : '.$r->body());

            return self::FAILURE;
        }
        $this->info('Connexion SasPay OK.');
        $this->line('Page de paiement : '.$d['checkout_url']);
        $this->line('Ouvrez-la, payez, puis vérifiez : php artisan saspay:test --session='.$d['id']);

        return self::SUCCESS;
    }
}

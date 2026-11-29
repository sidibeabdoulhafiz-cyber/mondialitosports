{{-- Pages légales : une colonne, titres courts, texte simple. Modèle à faire relire par un juriste avant la mise en ligne. --}}
@php
    $contact = route('contact');
    $mail = $c['email'] ?? null;
    $liens = ['confidentialite' => 'Confidentialité', 'conditions' => 'Conditions d’utilisation', 'cookies' => 'Cookies'];
@endphp
<div class="ms-page bg-white">
    <article class="mx-auto max-w-3xl px-5 py-12 sm:px-6 sm:py-16">
        <nav class="mb-8 flex flex-wrap gap-2" aria-label="Pages légales">
            @foreach ($liens as $cle => $libelle)
                <a href="{{ route('legal.'.$cle) }}" wire:navigate @if ($page === $cle) aria-current="page" @endif
                    class="ms-focus rounded-full px-4 py-2 text-sm font-semibold ring-1 {{ $page === $cle ? 'bg-ms-navy text-white ring-ms-navy' : 'text-ms-navy ring-ms-ligne hover:bg-ms-fond' }}">{{ $libelle }}</a>
            @endforeach
        </nav>

        <header>
            <h1 class="ms-titre text-4xl sm:text-5xl">{{ $titre }}</h1>
            <p class="mt-3 text-sm text-ms-gris">Dernière mise à jour : {{ $majLe }}</p>
        </header>

        <div class="mt-10 space-y-10 text-[17px] leading-relaxed text-ms-navy/85 [&_h2]:ms-titre [&_h2]:text-2xl [&_h2]:text-ms-navy [&_li]:ml-5 [&_li]:list-disc [&_ul]:mt-3 [&_ul]:space-y-1.5 [&_p+p]:mt-3">

        @if ($page === 'confidentialite')
            <section>
                <h2>Qui est responsable de vos données</h2>
                <p>Le site est édité par Mondialito Sports, {{ $c['ville'] ?? 'Côte d’Ivoire' }}. Pour toute question sur vos données, écrivez-nous{{ $mail ? ' à '.$mail : '' }} ou passez par la <a href="{{ $contact }}" class="ms-lien">page Contact</a>.</p>
                <p>Nous appliquons la loi ivoirienne n° 2013-450 du 19 juin 2013 relative à la protection des données à caractère personnel. L’autorité de contrôle est l’ARTCI (Autorité de Régulation des Télécommunications/TIC de Côte d’Ivoire).</p>
            </section>
            <section>
                <h2>Les données que nous collectons</h2>
                <ul>
                    <li><strong>Votre compte</strong> : nom, adresse e-mail, téléphone (facultatif), photo de profil (facultative), mot de passe (enregistré chiffré, jamais lisible).</li>
                    <li><strong>Vos paiements Wave</strong> : montant, numéro de transaction et capture du reçu que vous envoyez, pour vérifier le paiement. Nous ne recevons jamais votre code Wave.</li>
                    <li><strong>Vos billets</strong> : nom du titulaire et QR code, contrôlé à l’entrée.</li>
                    <li><strong>Les équipes et les joueurs</strong> (saisis par le président) : nom, prénom, poste, numéro, date de naissance et photo des joueurs, pour l’effectif et les licences.</li>
                    <li><strong>Les votes</strong> : votre choix et le paiement éventuel.</li>
                    <li><strong>Les alertes</strong> : si vous les activez, l’adresse technique de votre navigateur pour vous envoyer les notifications.</li>
                    <li><strong>Les messages</strong> envoyés par la page Contact.</li>
                    <li><strong>Des journaux techniques</strong> (adresse IP, erreurs), pour la sécurité du site.</li>
                </ul>
            </section>
            <section>
                <h2>Pourquoi nous les utilisons</h2>
                <ul>
                    <li>Gérer votre compte, vos billets, vos paiements, vos votes et vos licences.</li>
                    <li>Organiser les tournois : inscriptions, effectifs, feuilles de match, classements.</li>
                    <li>Vous envoyer les e-mails utiles (confirmation de compte, reçus, billets) et les alertes que vous avez demandées.</li>
                    <li>Protéger le site contre la fraude et les abus.</li>
                </ul>
                <p>Nous ne vendons pas vos données et nous ne faisons pas de publicité ciblée.</p>
            </section>
            <section>
                <h2>Ce qui est public</h2>
                <p>Les noms des équipes, les compositions, les buteurs, les cartons, les scores et les classements sont publiés sur le site : c’est le principe d’une compétition. Les listes de licences d’une équipe ne sont visibles que de son président et de l’administration ; une licence se vérifie par son numéro.</p>
            </section>
            <section>
                <h2>Avec qui nous les partageons</h2>
                <ul>
                    <li>Notre hébergeur (LWS), qui conserve le site et la base de données.</li>
                    <li>Brevo, qui envoie nos e-mails.</li>
                    <li>Les services de notification de votre navigateur (Google, Apple, Mozilla…), seulement si vous activez les alertes.</li>
                    <li>Les autorités, uniquement si la loi nous y oblige.</li>
                </ul>
            </section>
            <section>
                <h2>Combien de temps nous les gardons</h2>
                <ul>
                    <li>Compte : tant qu’il est ouvert. Vous pouvez le supprimer à tout moment depuis Mon espace, Mon profil.</li>
                    <li>Paiements et reçus : le temps exigé par nos obligations comptables.</li>
                    <li>Résultats sportifs (buts, cartons, classements) : conservés comme archives des compétitions.</li>
                    <li>Journaux techniques : 14 jours.</li>
                </ul>
            </section>
            <section>
                <h2>Vos droits</h2>
                <p>Vous pouvez demander l’accès à vos données, leur correction ou leur suppression, et vous opposer à leur utilisation. Beaucoup de choses se font directement dans Mon espace (profil, mot de passe, suppression du compte). Pour le reste, contactez-nous{{ $mail ? ' à '.$mail : '' }} : nous répondons dans un délai d’un mois. Vous pouvez aussi saisir l’ARTCI.</p>
            </section>
            <section>
                <h2>Les mineurs</h2>
                <p>Un joueur mineur peut figurer dans un effectif : son président d’équipe s’engage à avoir l’accord de ses parents pour sa photo et ses informations. Les parents peuvent demander leur retrait à tout moment.</p>
            </section>
            <section>
                <h2>Sécurité</h2>
                <p>Connexion chiffrée (https), mots de passe chiffrés, double authentification possible, justificatifs de paiement stockés hors de la partie publique du site et visibles de l’administration seulement.</p>
            </section>

        @elseif ($page === 'conditions')
            <section>
                <h2>Objet</h2>
                <p>Ces conditions encadrent l’utilisation du site Mondialito Sports : actualités, tournois, billetterie, votes et licences. En créant un compte ou en effectuant un achat, vous les acceptez.</p>
            </section>
            <section>
                <h2>Votre compte et votre rôle</h2>
                <ul>
                    <li>Les informations de votre compte doivent être exactes. Vous gardez votre mot de passe secret.</li>
                    <li>Tout compte est d’abord <strong>spectateur</strong> : il achète des billets et vote.</li>
                    <li>Le rôle de <strong>président d’équipe</strong> se demande depuis Mon espace et est validé par Mondialito Sports. Seul un président inscrit une équipe, gère ses joueurs et achète des licences.</li>
                    <li>Les agents de contrôle et les administrateurs sont désignés par Mondialito Sports.</li>
                </ul>
            </section>
            <section>
                <h2>Inscription d’une équipe et effectif</h2>
                <ul>
                    <li>Le président certifie l’exactitude des informations de ses joueurs et l’accord des joueurs (et des parents pour un mineur).</li>
                    <li>Il ajoute et corrige ses joueurs ; le retrait d’un joueur se fait sur demande, acceptée ou refusée par l’administration.</li>
                    <li>Le règlement de chaque tournoi (format, qualification, affrontements, licences) s’applique en plus de ces conditions.</li>
                    <li>Mondialito Sports peut refuser une inscription ou disqualifier une équipe qui ne respecte pas le règlement.</li>
                </ul>
            </section>
            <section>
                <h2>Paiements</h2>
                <p>Les paiements (inscription, billets, licences, votes) se font avec Wave au montant indiqué. Vous envoyez ensuite le reçu ; le paiement est validé après vérification par l’administration. Un achat peut être annulé tant que le reçu n’a pas été envoyé. Un paiement validé n’est remboursé qu’en cas d’annulation de l’événement par Mondialito Sports.</p>
            </section>
            <section>
                <h2>Billets</h2>
                <p>Un billet est nominatif et ne sert qu’une fois : son QR code est contrôlé à l’entrée. Toute copie ou revente rend le billet invalide.</p>
            </section>
            <section>
                <h2>Votes</h2>
                <p>Les règles de chaque vote (durée, gratuit ou payant, nombre de voix) sont affichées sur sa page. Toute fraude entraîne l’annulation des voix concernées.</p>
            </section>
            <section>
                <h2>Contenus et comportement</h2>
                <p>Les textes, photos, logos et vidéos du site appartiennent à Mondialito Sports ou à leurs auteurs. Vous ne pouvez pas les reprendre sans autorisation. En envoyant un logo ou une photo, vous confirmez en avoir le droit. Les propos injurieux ou les tentatives de fraude entraînent la fermeture du compte.</p>
            </section>
            <section>
                <h2>Responsabilité</h2>
                <p>Nous faisons de notre mieux pour publier des scores et des horaires exacts ; en cas de différence, la feuille de match officielle fait foi. Le site peut être interrompu pour maintenance.</p>
            </section>
            <section>
                <h2>Données personnelles et contact</h2>
                <p>Voir notre <a href="{{ route('legal.confidentialite') }}" class="ms-lien">politique de confidentialité</a>. Pour une question ou une réclamation, utilisez la <a href="{{ $contact }}" class="ms-lien">page Contact</a>. Ces conditions relèvent du droit ivoirien.</p>
            </section>

        @else
            <section>
                <h2>En bref</h2>
                <p>Mondialito Sports n’utilise <strong>aucun cookie publicitaire ni outil de mesure d’audience</strong>. Seuls les éléments nécessaires au fonctionnement du site sont enregistrés dans votre navigateur : c’est pourquoi aucun bandeau ne vous demande votre accord.</p>
            </section>
            <section>
                <h2>Les cookies utilisés</h2>
                <ul>
                    <li><strong>Session</strong> ({{ config('session.cookie') }}) : vous garde connecté pendant votre visite.</li>
                    <li><strong>Sécurité</strong> (XSRF-TOKEN) : protège les formulaires contre les envois frauduleux.</li>
                    <li><strong>Se souvenir de moi</strong> (remember_web_…) : seulement si vous cochez cette case à la connexion.</li>
                </ul>
            </section>
            <section>
                <h2>Le stockage du navigateur</h2>
                <ul>
                    <li>Les annonces que vous avez fermées, pour ne pas vous les remontrer tout de suite.</li>
                    <li>Votre abonnement aux alertes, géré par votre navigateur, si vous l’avez activé.</li>
                </ul>
                <p>Les annonces fermées restent sur votre appareil. Pour les alertes, seule l’adresse technique d’envoi est connue de Mondialito Sports.</p>
            </section>
            <section>
                <h2>Gérer ou supprimer</h2>
                <p>Vous pouvez supprimer les cookies et le stockage du site dans les réglages de votre navigateur. Vous serez alors déconnecté. Les alertes se désactivent avec la cloche du tournoi ou dans les réglages du navigateur.</p>
            </section>
        @endif

        </div>

        <p class="mt-12 rounded-2xl bg-ms-fond px-5 py-4 text-sm text-ms-gris">Une question ? <a href="{{ $contact }}" wire:navigate class="ms-lien">Contactez Mondialito Sports</a>.</p>
    </article>
</div>

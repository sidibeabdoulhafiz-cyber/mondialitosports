<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="footer-band" align="center">
<p class="footer-titre">Mondialito Sports</p>
<p class="footer-texte">Le média qui fait vivre le sport · Toumodi, Côte d’Ivoire</p>
<p class="footer-liens">
<a href="{{ url('/') }}">Le site</a>&nbsp;&nbsp;·&nbsp;&nbsp;<a href="{{ url('/tournoi-actif') }}">Tournoi actif</a>&nbsp;&nbsp;·&nbsp;&nbsp;<a href="{{ url('/billetterie') }}">Billetterie</a>&nbsp;&nbsp;·&nbsp;&nbsp;<a href="{{ url('/contact') }}">Contact</a>
</p>
<p class="footer-liens">
<a href="https://wa.me/{{ config('mondialito.whatsapp') }}">WhatsApp {{ config('mondialito.telephone') }}</a>@foreach (array_filter((array) config('mondialito.reseaux', [])) as $nomReseau => $lienReseau)&nbsp;&nbsp;·&nbsp;&nbsp;<a href="{{ $lienReseau }}">{{ $nomReseau }}</a>@endforeach
</p>
</td>
</tr>
<tr>
<td class="content-cell footer-legal" align="center">
{{ Illuminate\Mail\Markdown::parse($slot) }}
</td>
</tr>
</table>
</td>
</tr>

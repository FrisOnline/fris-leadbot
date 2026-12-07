=== Fris Leadbot ===
Subtiele lead-chat rechtsonder, gekoppeld aan Gravity Forms en GTM.

== Installatie ==
1. Plugins > Nieuwe plugin > Plugin uploaden > fris-leadbot.zip > Activeren.
2. De plugin maakt zelf een Gravity Forms-formulier "Fris Leadbot" aan, met een
   e-mailnotificatie naar het adres uit Instellingen > Fris Leadbot.
3. Controleer Instellingen > Fris Leadbot (vertraging, WhatsApp-nummer, ontvanger).
4. Per pagina verbergen: vink "Chatbot verbergen op deze pagina" aan in de editor
   (bijv. contact, bedankpagina, privacyverklaring).
5. Cachingplugin (WP Rocket e.d.): cache legen na activeren. Het endpoint gebruikt
   geen nonce, dus het werkt ook op gecachete pagina's.

== Wat staat waar ==
- assets/leadbot.js   Eén script (defer, footer), geen jQuery of andere dependencies.
- assets/leadbot.css  Wordt alleen binnen de Shadow DOM geladen: raakt het thema niet.
- includes/           Instellingen, Gravity Forms-koppeling, REST-route, frontend.
- Er wordt niets in het thema of functions.php geplaatst.

== Per site instellen (1.1) ==
Instellingen > Fris Leadbot, tabbladen Algemeen, Gesprek, Teksten, Weergave, Import/export.
Alles staat in één optie (fris_leadbot). Alleen meegegeven sleutels veranderen.
- REST (beheerder):  GET/POST /wp-json/fris-leadbot/v1/config   (?dry=1 = alleen tonen)
- WP-CLI:            wp fris-leadbot config get | set --file=x.json [--dry-run]
- Per pagina verbergen via REST: POST /wp/v2/pages/<id> {"meta":{"_fris_leadbot_hide":"1"}}
Kleuren: standaard de design tokens van de site (--primary, --on-primary, --accent, --ink,
--ink-soft, --surface, --surface-alt, --line, --font-body, --font-heading, --radius) met de
Fris-kleuren als fallback. "Vaste Fris-kleuren" (style.colors = eigen) houdt de oude look;
een site die van 1.0 komt krijgt die automatisch.

== GTM-events (dataLayer) ==
leadbot_open        leadbot_trigger = auto | click
leadbot_challenge   leadbot_challenge = gekozen keuze
leadbot_method      leadbot_method = call | whatsapp | email
leadbot_whatsapp    WhatsApp geopend; leadbot_wa_source = chip | button | after_form
leadbot_lead        formulier succesvol verstuurd  -> gebruik als conversie
leadbot_call_click  klik op het telefoonnummer bij een foutmelding
leadbot_close       chat weggeklikt
Let op: de chat zit in een Shadow DOM. GTM-kliktriggers (Alleen links) zien de wa.me-link
niet; gebruik triggers van het type Aangepaste gebeurtenis op bovenstaande events.
Tip: maak in GTM Data Layer Variables voor leadbot_challenge en leadbot_method en
stuur leadbot_lead + leadbot_whatsapp als GA4-key events / Google Ads-conversies.

== Spam ==
Honeypot, minimale invultijd (2,5 s) en max. 5 inzendingen per uur per IP.

== Updates ==
Broncode en releases: https://github.com/FrisOnline/fris-leadbot
De plugin kijkt elke ~6 uur naar het manifest van de laatste GitHub-release
(FRIS_LEADBOT_UPDATE_URL, overschrijfbaar in wp-config.php) en werkt zichzelf bij.
Automatisch bijwerken uit: define( 'FRIS_LEADBOT_AUTO_UPDATE', false ) in wp-config.php.
Release maken (versie eerst verhogen in fris-leadbot.php, committen en pushen):
  python3 fris-bouwset/tools/plugin-release.py fris-leadbot --github=FrisOnline/fris-leadbot --changelog="..."

== Verwijderen ==
Instellingen blijven bij verwijderen bewaard. Alles wissen: define( 'FRIS_LEADBOT_DELETE_DATA', true )
in wp-config.php vóór het verwijderen. Het Gravity Forms-formulier en de leads blijven altijd bewaard.

== Voor developers ==
Filters: fris_leadbot_show (bool), fris_leadbot_config (array: teksten, keuzes),
fris_leadbot_lead (array vóór verzending). Action: fris_leadbot_submitted.
Verwijderen van de plugin laat het Gravity Forms-formulier en de leads staan.

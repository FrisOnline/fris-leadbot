<?php
defined( 'ABSPATH' ) || exit;

/**
 * Standaardteksten in je- en u-vorm. In de optie staan alleen afwijkingen (texts).
 * Plekhouders: {bedrijf} (server), {challenge} {question} {name} (browser).
 */
class Fris_Leadbot_Texts {

	/** Labels voor de instellingenpagina, in volgorde. */
	public static function labels() {
		return array(
			'title'            => 'Naam in de kop',
			'subtitle'         => 'Ondertitel in de kop',
			'panelLabel'       => 'Schermlezerlabel van de chat',
			'launcher'         => 'Label van het chatbolletje',
			'q1'               => 'Openingsvraag',
			'other'            => 'Knop "iets anders"',
			'help'             => 'Na een keuze (vraag naar contactmethode)',
			'mCall'            => 'Knop bellen',
			'mWhatsapp'        => 'Knop WhatsApp',
			'mEmail'           => 'Knop e-mail',
			'askCall'          => 'Na kiezen voor bellen',
			'askEmail'         => 'Na kiezen voor e-mail',
			'otherQ'           => 'Na "iets anders"',
			'howContact'       => 'Na de vrije vraag',
			'askDetails'       => 'Vraag om gegevens (vrije vraag)',
			'fCompany'         => 'Veld bedrijfsnaam',
			'fName'            => 'Veld naam',
			'fMobile'          => 'Veld telefoon (bellen)',
			'fPhone'           => 'Veld telefoon (vrije vraag)',
			'phonePlaceholder' => 'Voorbeeld in het telefoonveld',
			'fEmail'           => 'Veld e-mail',
			'fQuestion'        => 'Veld vraag',
			'fOtherQuestion'   => 'Veld vrije vraag',
			'next'             => 'Knop volgende',
			'submitCall'       => 'Verstuurknop bellen',
			'submitEmail'      => 'Verstuurknop e-mail',
			'submitOther'      => 'Verstuurknop vrije vraag',
			'thanksCall'       => 'Bedankt (bellen/WhatsApp)',
			'thanksEmail'      => 'Bedankt (e-mail)',
			'waPrefill'        => 'WhatsApp-bericht na een keuze',
			'waPrefillOther'   => 'WhatsApp-bericht na een vrije vraag',
			'waOpened'         => 'Na openen van WhatsApp',
			'waAfter'          => 'WhatsApp na het formulier',
			'waButton'         => 'Knop WhatsApp openen',
			'privacy'          => 'Privacyzin',
			'privacyLink'      => 'Linktekst privacy',
			'optional'         => 'Woord "optioneel"',
			'errRequired'      => 'Fout: verplicht',
			'errEmail'         => 'Fout: e-mail',
			'errPhone'         => 'Fout: telefoon',
			'errSubmit'        => 'Fout: versturen mislukt',
			'close'            => 'Knop minimaliseren',
			'restart'          => 'Knop opnieuw beginnen',
		);
	}

	public static function defaults( $vorm = 'je' ) {
		$base = array(
			'panelLabel'       => 'Chat met {bedrijf}',
			'title'            => '{bedrijf}',
			'launcher'         => 'Open de chat',
			'close'            => 'Chat minimaliseren',
			'restart'          => 'Opnieuw beginnen',
			'optional'         => 'optioneel',
			'other'            => 'Iets anders',
			'mWhatsapp'        => 'Via WhatsApp',
			'mEmail'           => 'E-mail',
			'fCompany'         => 'Bedrijfsnaam',
			'fName'            => 'Naam',
			'fEmail'           => 'E-mailadres',
			'phonePlaceholder' => '06 12345678',
			'next'             => 'Volgende',
			'submitEmail'      => 'Verstuur',
			'submitOther'      => 'Verstuur',
			'privacyLink'      => 'Privacyverklaring',
			'errRequired'      => 'Dit veld is verplicht.',
			'errEmail'         => 'Vul een geldig e-mailadres in.',
			'errPhone'         => 'Vul een geldig telefoonnummer in.',
			'waOpened'         => 'WhatsApp is geopend in een nieuw venster. Opende er niets? Gebruik dan deze knop:',
			'waButton'         => 'Open WhatsApp',
		);

		if ( 'u' === $vorm ) {
			return $base + array(
				'subtitle'       => 'We denken graag met u mee',
				'q1'             => 'Goedendag! Waarmee kunnen we u helpen?',
				'help'           => 'Daar helpen we u graag mee. Hoe kunnen we het beste contact met u opnemen?',
				'askCall'        => 'Laat uw gegevens achter, dan bellen we u terug.',
				'askEmail'       => 'Laat uw gegevens achter, dan mailen we u.',
				'otherQ'         => 'Vertel het maar: wat kunnen we voor u doen?',
				'howContact'     => 'Duidelijk. Hoe wilt u dat we contact met u opnemen?',
				'askDetails'     => 'Nog even uw gegevens, dan komen we bij u terug.',
				'mCall'          => 'Bel mij terug',
				'fMobile'        => 'Telefoonnummer',
				'fPhone'         => 'Telefoonnummer',
				'fQuestion'      => 'Uw vraag',
				'fOtherQuestion' => 'Uw vraag',
				'submitCall'     => 'Bel mij terug',
				'privacy'        => 'We gebruiken uw gegevens alleen om contact met u op te nemen.',
				'errSubmit'      => 'Het versturen is niet gelukt. Probeer het opnieuw of bel ons:',
				'thanksCall'     => 'Bedankt {name}! We nemen zo snel mogelijk contact met u op.',
				'thanksEmail'    => 'Bedankt {name}! U ontvangt zo snel mogelijk een reactie per e-mail.',
				'waPrefill'      => 'Goedendag {bedrijf}, ik heb een vraag over {challenge}.',
				'waPrefillOther' => 'Goedendag {bedrijf}, {question}',
				'waAfter'        => 'Liever direct appen? Dat kan ook:',
			);
		}

		// je-vorm: de oorspronkelijke teksten van Fris Online.
		return $base + array(
			'subtitle'       => 'We denken graag met je mee',
			'q1'             => 'Hoi! Wat is jouw grootste uitdaging op dit moment?',
			'help'           => 'Daar helpen we je graag mee. Hoe kunnen we het beste contact met je opnemen?',
			'askCall'        => 'Top! Laat je gegevens achter, dan bellen we je terug.',
			'askEmail'       => 'Top! Laat je gegevens achter, dan mailen we je.',
			'otherQ'         => 'Vertel het maar: wat kunnen we voor je betekenen?',
			'howContact'     => 'Duidelijk! Hoe wil je dat we contact met je opnemen?',
			'askDetails'     => 'Nog even je gegevens, dan komen we bij je terug.',
			'mCall'          => 'Bel me terug',
			'fMobile'        => 'Mobiel nummer',
			'fPhone'         => 'Telefoonnummer',
			'fQuestion'      => 'Je vraag',
			'fOtherQuestion' => 'Je vraag',
			'submitCall'     => 'Bel me terug',
			'privacy'        => 'We gebruiken je gegevens alleen om contact met je op te nemen.',
			'errSubmit'      => 'Oeps, versturen lukte niet. Probeer het opnieuw of bel ons:',
			'thanksCall'     => 'Bedankt {name}! We nemen zo snel mogelijk contact met je op.',
			'thanksEmail'    => 'Bedankt {name}! Je ontvangt zo snel mogelijk een reactie per e-mail.',
			'waPrefill'      => 'Hoi {bedrijf}! Mijn grootste uitdaging: {challenge}. Kunnen jullie me helpen?',
			'waPrefillOther' => 'Hoi {bedrijf}! {question}',
			'waAfter'        => 'Liever direct appen? Dat kan ook:',
		);
	}

	/** Teksten zoals de browser ze krijgt: standaard + afwijkingen, {bedrijf} ingevuld. */
	public static function effective( array $o ) {
		$texts = array_merge( self::defaults( $o['aanspreekvorm'] ), (array) $o['texts'] );
		$name  = (string) $o['brand']['name'];
		foreach ( $texts as $k => $v ) {
			$texts[ $k ] = str_replace( '{bedrijf}', $name, (string) $v );
		}
		return $texts;
	}
}

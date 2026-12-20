<?php
/**
 * Vánoční motiv: lišta s otevírací dobou, světýlka, sníh na hlavní stránce a adventní kalendář.
 * Přepínač v Nastavení → Skalička: Vypnuto / Jen pro správce (náhled) / Zapnuto pro všechny.
 * Adventní kalendář je jen informační, bez slev. Po 6. 1. 2027 se motiv sám vypne.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SKALICKA_XMAS_YEAR  = 2026;
const SKALICKA_XMAS_UNTIL = '2027-01-06';
const SKALICKA_XMAS_TEST_FROM  = '2026-12-02 10:30:00'; // jednorázové 12min veřejné okno pro zkoušku na mobilu
const SKALICKA_XMAS_TEST_UNTIL = '2026-12-02 10:42:00';
const SKALICKA_XMAS_FROM  = '2026-12-02 19:00:00'; // režim „auto“: veřejně od tohoto času (Praha)
const SKALICKA_SILVESTR_FROM  = '2026-12-30 00:00:00'; // silvestrovský režim: veřejně od tohoto času (Praha)
const SKALICKA_SILVESTR_UNTIL = '2027-01-01 00:00:00'; // a do půlnoci na Silvestra
const SKALICKA_SILVESTR_MIDNIGHT = '2027-01-01T00:00:00+01:00'; // odpočet v liště

/** Silvestrovské prvky: '' | 'preview' (jen správce, ?silvestr_nahled=1) | 'on' (veřejně 30. 12. až do půlnoci). */
function skalicka_silvestr_mode() {
	$now = wp_date( 'Y-m-d H:i:s' );
	if ( $now >= SKALICKA_SILVESTR_FROM && $now < SKALICKA_SILVESTR_UNTIL ) {
		return 'on';
	}
	if ( current_user_can( 'manage_options' ) && isset( $_GET['silvestr_nahled'] ) && '1' === $_GET['silvestr_nahled'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 'preview';
	}
	return '';
}

/** off | preview (vidí jen správce) | on (vidí všichni) */
function skalicka_xmas_mode() {
	$m = (string) skalicka_opt( 'xmas_mode' );
	if ( 'off' === $m || wp_date( 'Y-m-d' ) > SKALICKA_XMAS_UNTIL ) {
		return 'off';
	}
	if ( 'on' === $m || ( 'auto' === $m && ( wp_date( 'Y-m-d H:i:s' ) >= SKALICKA_XMAS_FROM || ( wp_date( 'Y-m-d H:i:s' ) >= SKALICKA_XMAS_TEST_FROM && wp_date( 'Y-m-d H:i:s' ) < SKALICKA_XMAS_TEST_UNTIL ) ) ) ) {
		return 'on';
	}
	return current_user_can( 'manage_options' ) ? 'preview' : 'off';
}

add_filter( 'body_class', function ( $c ) {
	$m = skalicka_xmas_mode();
	if ( 'off' !== $m ) {
		$c[] = 'sk-xmas';
		if ( 'preview' === $m ) {
			$c[] = 'sk-xmas-preview';
		}
	}
	$sv = skalicka_silvestr_mode();
	if ( '' !== $sv ) {
		$c[] = 'sk-silvestr';
		if ( 'preview' === $sv ) {
			$c[] = 'sk-silvestr-preview';
		}
	}
	return $c;
} );

/** Obsah 24 okének: [nadpis, text, odkaz (typ), text tlačítka]. Žádné slevy. */
function skalicka_xmas_doors() {
	$d = array(
		1  => array( 'Vítejte v adventu', 'Do Vánoc otevíráme každý den jedno okénko. Čekají vás hádanky, nápady na hraní doma a informace z herny. Okénka se otevírají podle data, tak se k nám vracejte.' ),
		2  => array( 'Hádanka', 'Má spoustu jehliček, ale nic neušije. Stojí v pokoji, svítí a voní. Co je to?', null, null, 'Vánoční stromek.', 'Ukaž řešení' ),
		3  => array( 'Tip na doma: papírové vločky', 'Čtvercový papír několikrát přeložte a ostrými nůžkami (s dohledem dospělého) vystřihněte do okrajů tvary. Po rozložení vznikne vločka. Každá je jiná, tak jako každé dítě. Nalepte je na okno.' ),
		4  => array( 'Barborky', 'Dnes je svatá Barbora. Podle tradice se dnes řežou třešňové větvičky, barborky. Dáte je do vázy s vodou, a když do Vánoc rozkvetou, má to přinést štěstí.' ),
		5  => array( 'Dnes večer chodí Mikuláš', 'Mikuláš, anděl a čert obcházejí děti. Tip: zahrajte si doma na Mikuláše. Kdo je anděl, kdo čert a kdo přednese básničku?' ),
		6  => array( '2. adventní neděle', 'Dnes je druhá adventní neděle, na adventním věnci hoří dvě svíčky. Každou adventní neděli se zapaluje o jednu víc, až na Štědrý den svítí všechny čtyři. Zkuste si s dětmi doma zapálit svíčku a chvíli se na ni jen dívat.', null, null, null, null, 2 ),
		7  => array( 'Členství v herně', 'Měsíční členství znamená neomezený vstup pro jedno dítě a tematické akce a lekce zdarma po předchozí rezervaci. Jak to funguje, najdete na stránce Členství.', 'clenstvi', 'Jak funguje členství' ),
		8  => array( 'Tip na doma: Ježíškova pošta', 'Pomozte dětem napsat nebo nakreslit dopis Ježíškovi. I čtyřleté dítě nakreslí, co chce, a vy připíšete slova. Dopis pak dejte za okno nebo na parapet.' ),
		9  => array( 'Vtip', 'Co řekl jeden sněhulák druhému?', null, null, 'Voníš mrkví.', 'Ukaž pointu' ),
		10 => array( 'Hádanka', 'Přichází v zimě bez klepání a bílý kabát dává všem, kam sáhne. Co je to?', null, null, 'Sníh.', 'Ukaž řešení' ),
		11 => array( 'Tip na doma: zimní výprava', 'Vezměte děti na krátkou procházku a hledejte stopy. Která zvířata tu šla před vámi? Ptáci, psi, zajíci? Doma pak stopy nakreslete.' ),
		12 => array( 'Hádanka', 'Visí na stromku, je kulatá a třpytivá a odrazí vaši tvář. Co je to?', null, null, 'Vánoční baňka.', 'Ukaž řešení' ),
		13 => array( '3. adventní neděle a svatá Lucie', 'Dnes je třetí adventní neděle, na věnci hoří tři svíčky. A také svatá Lucie: podle tradice se kolem Barbory nebo Lucie zasévá vánoční pšenice, aby byla do svátků zelená. Stačí talířek, vlhká vata a zrnka pšenice. Zalévejte a sledujte, jak roste.', null, null, null, null, 3 ),
		14 => array( 'Narozeniny v herně', 'Plánujete oslavu v novém roce? Podívejte se, jak oslavy u nás fungují a co je potřeba domluvit.', 'oslavy', 'Oslavy v herně' ),
		15 => array( 'Tip na doma: papírový řetěz', 'Nastříhejte barevný papír na proužky a spojujte je do kroužků. Řetěz může růst celý týden, každý den o jeden kroužek. Do Štědrého dne vám dojde až ke stromku.' ),
		16 => array( 'Kavárna', 'Zatímco děti hrají, vy si v klidu dáte kávu nebo něco k jídlu. Aktuální nabídku najdete v menu na webu.', 'menu', 'Menu kavárny' ),
		17 => array( 'Hádanka', 'Zvoní, ale nemá pusu. Visí na saních, na dveřích i u kapsy. Co je to?', null, null, 'Rolnička.', 'Ukaž řešení' ),
		18 => array( 'Tip na doma: minuta ticha', 'Zkuste s dětmi jednu minutu úplně ticha. Kdo uslyší nejvíc zvuků, vyhrál. Je to dobré na zklidnění před večerem, a nejde o žádnou soutěž.' ),
		19 => array( 'Vtip', 'Jak se jmenuje sněhulák v létě?', null, null, 'Kaluž.', 'Ukaž pointu' ),
		20 => array( '4. adventní neděle', 'Dnes je čtvrtá adventní neděle, na věnci hoří všechny čtyři svíčky. Do Štědrého dne zbývají čtyři dny. Pozor, o svátcích máme zavřeno 25.–27. 12. a 1. 1. Všechny změny otevírací doby najdete v kalendáři.', 'kalendar', 'Kalendář herny', null, null, 4 ),
		21 => array( 'Nejkratší den roku', 'Dnes je zimní slunovrat, nejkratší den a nejdelší noc v roce. Od zítřka se dny zase pomalu prodlužují.' ),
		22 => array( 'Tip na doma: ledová ozdoba', 'Při mrazu dejte ven misku s vodou, do ní šišku, větvičku nebo bobule a provázek. Ráno z ní bude ledová ozdoba na zahradu nebo balkon.' ),
		23 => array( 'Hádanka', 'Čím víc ho zahříváte, tím víc se z něj ztrácí. Je bílý a má mrkev místo nosu. Co je to?', null, null, 'Sněhulák.', 'Ukaž řešení' ),
		24 => array( 'Štědrý den', 'Děkujeme, že jste s námi byli celý rok. Přejeme klidné a veselé Vánoce a ať Ježíšek nosí, co si děti přejí. Aktuální otevírací dobu najdete nahoře na stránce.' ),
	);
	$links = array(
		'clenstvi' => skalicka_page_url( 'clenstvi' ),
		'lekce'    => skalicka_page_url( 'lekce' ),
		'oslavy'   => skalicka_page_url( 'oslavy' ),
		'menu'     => skalicka_page_url( 'menu' ),
		'kalendar' => skalicka_calendar_url(),
	);
	$out = array();
	foreach ( $d as $n => $row ) {
		$item = array( 'n' => $n, 't' => $row[0], 'x' => $row[1] );
		if ( ! empty( $row[2] ) && isset( $links[ $row[2] ] ) ) {
			$item['u'] = $links[ $row[2] ];
			$item['l'] = $row[3];
		}
		if ( ! empty( $row[6] ) ) {
			$item['c'] = (int) $row[6];
		}
		if ( ! empty( $row[4] ) ) {
			$item['a'] = $row[4];
			$item['b'] = $row[5];
		}
		$out[] = $item;
	}
	return $out;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( 'off' === skalicka_xmas_mode() && '' === skalicka_silvestr_mode() ) {
		return;
	}
	wp_enqueue_style( 'skalicka-vanoce', get_template_directory_uri() . '/assets/css/vanoce.css', array( 'skalicka' ), SKALICKA_VERSION );
	wp_enqueue_script( 'skalicka-vanoce', get_template_directory_uri() . '/assets/js/vanoce.js', array(), SKALICKA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'skalicka-vanoce', 'window.SK_XMAS = ' . wp_json_encode( array(
		'year'    => SKALICKA_XMAS_YEAR,
		'preview' => 'preview' === skalicka_xmas_mode(),
		'doors'   => skalicka_xmas_doors(),
		'until'   => SKALICKA_XMAS_UNTIL,
		'silvestr' => '' !== skalicka_silvestr_mode(),
		'midnight' => SKALICKA_SILVESTR_MIDNIGHT,
	) ) . ';', 'before' );
} );

/* Lišta s otevírací dobou + světýlka nad hlavičkou. */
add_action( 'wp_body_open', function () {
	$sv = skalicka_silvestr_mode();
	if ( ( 'off' === skalicka_xmas_mode() && '' === $sv ) || is_admin() ) {
		return;
	}
	$text = trim( (string) skalicka_opt( 'xmas_banner' ) );
	if ( '' !== $sv ) {
		$text = 'Silvestr: otevřeno 9–15, přejeme šťastný nový rok';
	}
	if ( '' !== $text ) :
		?>
		<div class="sk-xbar" id="sk-xbar" data-hide-after="2027-01-02">
			<div class="sk-wrap">
				<span class="sk-xbar-star" aria-hidden="true">✦</span>
				<span><?php echo esc_html( $text ); ?></span>
				<?php if ( '' !== $sv ) : ?>
					<span class="sk-xbar-odpocet" id="sk-odpocet" aria-live="off">Do půlnoci zbývá <b id="sk-odpocet-cas">--:--:--</b></span>
				<?php endif; ?>
				<a href="<?php echo esc_url( skalicka_calendar_url() ); ?>">Kalendář</a>
			</div>
		</div>
	<?php endif; ?>
	<div class="sk-xlights" aria-hidden="true"></div>
	<?php
}, 5 );

/* ---------- Kresby (vlastní, ploché, v barvách značky) ---------- */

function skalicka_xmas_svg( $name ) {
	$o = 'stroke="#3C3231" stroke-width="3" stroke-linejoin="round" stroke-linecap="round"';
	switch ( $name ) {
		case 'snehulak':
			return '<svg class="sk-xc sk-xc-snehulak" viewBox="0 0 120 160" aria-hidden="true">'
				. '<ellipse cx="60" cy="153" rx="36" ry="5" fill="rgba(0,0,0,.16)"/>'
				. '<path d="M26 104 L6 88 M12 94 L6 101" fill="none" stroke="#6B4A2F" stroke-width="4" stroke-linecap="round"/>'
				. '<path d="M94 104 L114 88 M108 94 L114 101" fill="none" stroke="#6B4A2F" stroke-width="4" stroke-linecap="round"/>'
				. '<circle cx="60" cy="112" r="38" fill="#fff" ' . $o . '/>'
				. '<circle cx="60" cy="58" r="27" fill="#fff" ' . $o . '/>'
				. '<path d="M33 46 Q60 2 87 46 Z" fill="#2E8B57" ' . $o . '/>'
				. '<rect x="30" y="42" width="60" height="11" rx="5.5" fill="#fff" ' . $o . '/>'
				. '<circle cx="60" cy="12" r="7" fill="#fff" ' . $o . '/>'
				. '<g class="sk-xc-oci"><circle cx="50" cy="62" r="3.4" fill="#3C3231"/><circle cx="70" cy="62" r="3.4" fill="#3C3231"/></g>'
				. '<path d="M60 67 L90 72 L60 76 Z" fill="#F28C28" ' . $o . '/>'
				. '<g fill="#3C3231"><circle cx="47" cy="75" r="1.8"/><circle cx="52" cy="80" r="1.8"/><circle cx="60" cy="82" r="1.8"/><circle cx="68" cy="80" r="1.8"/><circle cx="73" cy="75" r="1.8"/></g>'
				. '<rect x="68" y="88" width="14" height="30" rx="5" fill="#C8361F" ' . $o . '/>'
				. '<rect x="34" y="82" width="52" height="13" rx="6.5" fill="#C8361F" ' . $o . '/>'
				. '<path d="M46 83v11M60 83v11M74 83v11" stroke="#fff" stroke-width="3" stroke-linecap="round"/>'
				. '<g fill="#3C3231"><circle cx="58" cy="108" r="4"/><circle cx="58" cy="124" r="4"/><circle cx="58" cy="140" r="4"/></g>'
				. '</svg>';
		case 'jezisek':
			return '<svg class="sk-xc sk-xc-jezisek" viewBox="0 0 110 135" aria-hidden="true">'
				. '<ellipse cx="28" cy="74" rx="22" ry="31" transform="rotate(-18 28 74)" fill="#fff" ' . $o . '/>'
				. '<ellipse cx="82" cy="74" rx="22" ry="31" transform="rotate(18 82 74)" fill="#fff" ' . $o . '/>'
				. '<path d="M28 130 L40 68 H70 L82 130 Z" fill="#FFF1B8" ' . $o . '/>'
				. '<path d="M29 122 L81 122 L82 130 L28 130 Z" fill="#FECC06" ' . $o . '/>'
				. '<circle cx="55" cy="46" r="22" fill="#F6D2B8" ' . $o . '/>'
				. '<path d="M34 42 Q36 20 57 21 Q77 22 76 42 Q66 30 55 32 Q44 32 34 42 Z" fill="#E9B679" ' . $o . '/>'
				. '<path d="M52 21 Q58 10 64 18" fill="none" ' . $o . '/>'
				. '<ellipse cx="55" cy="14" rx="18" ry="5.5" fill="none" stroke="#FECC06" stroke-width="5"/>'
				. '<path d="M45 49 q3.5 3.5 7 0 M58 49 q3.5 3.5 7 0" fill="none" stroke="#3C3231" stroke-width="2.4" stroke-linecap="round"/>'
				. '<circle cx="42" cy="56" r="4" fill="#F4A9A0" opacity=".8"/><circle cx="68" cy="56" r="4" fill="#F4A9A0" opacity=".8"/>'
				. '<path d="M50 58 q5 5 10 0" fill="none" stroke="#3C3231" stroke-width="2.4" stroke-linecap="round"/>'
				. '<path d="M55 82 L58.6 90.4 L67.6 91 L60.7 96.8 L63 105.6 L55 100.8 L47 105.6 L49.3 96.8 L42.4 91 L51.4 90.4 Z" fill="#FECC06" ' . $o . '/>'
				. '<circle cx="40" cy="92" r="6" fill="#F6D2B8" ' . $o . '/><circle cx="70" cy="92" r="6" fill="#F6D2B8" ' . $o . '/>'
				. '</svg>';
		case 'stromek':
			return '<svg class="sk-xc sk-xc-stromek" viewBox="0 0 100 135" aria-hidden="true">'
				. '<rect x="42" y="106" width="16" height="22" rx="2" fill="#8B5A2B" ' . $o . '/>'
				. '<path d="M50 16 L78 54 H22 Z" fill="#2E8B57" ' . $o . '/>'
				. '<path d="M50 38 L84 82 H16 Z" fill="#2E8B57" ' . $o . '/>'
				. '<path d="M50 64 L91 110 H9 Z" fill="#2E8B57" ' . $o . '/>'
				. '<path d="M50 4 L53.4 11.6 L61.6 12.2 L55.4 17.4 L57.4 25.4 L50 21 L42.6 25.4 L44.6 17.4 L38.4 12.2 L46.6 11.6 Z" fill="#FECC06" ' . $o . '/>'
				. '<g class="sk-xc-svetla"><circle cx="42" cy="50" r="4.6" fill="#C8361F" stroke="#3C3231" stroke-width="2"/><circle cx="60" cy="72" r="4.6" fill="#FECC06" stroke="#3C3231" stroke-width="2"/><circle cx="36" cy="84" r="4.6" fill="#fff" stroke="#3C3231" stroke-width="2"/><circle cx="66" cy="98" r="4.6" fill="#C8361F" stroke="#3C3231" stroke-width="2"/><circle cx="50" cy="60" r="4.6" fill="#fff" stroke="#3C3231" stroke-width="2"/><circle cx="24" cy="102" r="4.6" fill="#FECC06" stroke="#3C3231" stroke-width="2"/></g>'
				. '</svg>';
		case 'kapr':
			return '<svg class="sk-xm" viewBox="0 0 100 80" aria-hidden="true">'
				. '<path d="M74 42 L97 24 L90 42 L97 60 Z" fill="#C8821F" ' . $o . '/>'
				. '<path d="M42 24 Q54 6 68 26 Z" fill="#C8821F" ' . $o . '/>'
				. '<ellipse cx="46" cy="42" rx="33" ry="21" fill="#E0B25A" ' . $o . '/>'
				. '<path d="M35 25 Q43 42 35 59" fill="none" ' . $o . '/>'
				. '<circle cx="24" cy="37" r="5" fill="#fff" ' . $o . '/><circle cx="23" cy="37" r="2" fill="#3C3231"/>'
				. '<path d="M13 46 q4 3 8 0" fill="none" ' . $o . '/>'
				. '<path d="M48 36 q4 4 8 0 M58 44 q4 4 8 0 M46 48 q4 4 8 0" fill="none" stroke="#3C3231" stroke-width="2.4" stroke-linecap="round"/>'
				. '</svg>';
		case 'rizek':
			return '<svg class="sk-xm" viewBox="0 0 100 80" aria-hidden="true">'
				. '<path d="M10 44 C5 28 24 14 44 17 C62 12 86 21 88 40 C92 58 72 70 50 67 C30 74 13 62 10 44 Z" fill="#E3A857" ' . $o . '/>'
				. '<g fill="#B8741F"><circle cx="30" cy="34" r="2.4"/><circle cx="46" cy="28" r="2.4"/><circle cx="60" cy="38" r="2.4"/><circle cx="38" cy="48" r="2.4"/><circle cx="54" cy="55" r="2.4"/><circle cx="24" cy="50" r="2.4"/></g>'
				. '<circle cx="78" cy="55" r="15" fill="#FECC06" ' . $o . '/><circle cx="78" cy="55" r="10" fill="#FFF1B8"/>'
				. '<path d="M78 45 V65 M68 55 H88 M71 48 L85 62 M85 48 L71 62" stroke="#FECC06" stroke-width="2" stroke-linecap="round"/>'
				. '</svg>';
		case 'salat':
			return '<svg class="sk-xm" viewBox="0 0 100 80" aria-hidden="true">'
				. '<path d="M16 42 C20 22 34 16 50 17 C66 16 80 22 84 42 Z" fill="#FFF1B8" ' . $o . '/>'
				. '<g stroke="#3C3231" stroke-width="2"><circle cx="34" cy="30" r="3.6" fill="#F28C28"/><circle cx="48" cy="26" r="3.6" fill="#2E8B57"/><circle cx="62" cy="30" r="3.6" fill="#F28C28"/><circle cx="42" cy="36" r="3.6" fill="#2E8B57"/><circle cx="56" cy="36" r="3.6" fill="#C8361F"/></g>'
				. '<path d="M50 17 Q46 6 54 4 Q58 12 50 17 Z" fill="#2E8B57" ' . $o . '/>'
				. '<path d="M12 42 H88 C88 64 70 76 50 76 C30 76 12 64 12 42 Z" fill="#fff" ' . $o . '/>'
				. '<rect x="10" y="38" width="80" height="9" rx="4.5" fill="#C8361F" ' . $o . '/>'
				. '</svg>';
		case 'ohnostroj':
			$bursts = array( array( 30, 54, 21, '#C8361F' ), array( 72, 32, 26, '#FECC06' ), array( 112, 56, 20, '#2E8B57' ) );
			$g_out  = '';
			$g_in   = '';
			foreach ( $bursts as $b ) {
				for ( $k = 0; $k < 8; $k++ ) {
					$a   = deg2rad( $k * 45 );
					$x1  = round( $b[0] + cos( $a ) * $b[2] * 0.35, 1 );
					$y1  = round( $b[1] + sin( $a ) * $b[2] * 0.35, 1 );
					$x2  = round( $b[0] + cos( $a ) * $b[2], 1 );
					$y2  = round( $b[1] + sin( $a ) * $b[2], 1 );
					$g_out .= '<path d="M' . $x1 . ' ' . $y1 . 'L' . $x2 . ' ' . $y2 . '"/>';
					$g_in  .= '<path d="M' . $x1 . ' ' . $y1 . 'L' . $x2 . ' ' . $y2 . '" stroke="' . $b[3] . '"/>';
				}
			}
			return '<svg class="sk-xm sk-xm--wide" viewBox="0 0 142 90" aria-hidden="true">'
				. '<g fill="none" stroke="#3C3231" stroke-width="8" stroke-linecap="round">' . $g_out . '</g>'
				. '<g fill="none" stroke-width="3.6" stroke-linecap="round">' . $g_in . '</g>'
				. '<g fill="#FECC06" ' . $o . '><path d="M14 16 L16 21 L21 22 L17 25.5 L18 31 L14 28 L10 31 L11 25.5 L7 22 L12 21 Z"/><path d="M126 18 L128 22 L132 23 L129 26 L130 30 L126 28 L122 30 L123 26 L120 23 L124 22 Z"/></g>'
				. '</svg>';
		case 'pernicek':
			return '<svg class="sk-xc sk-xc-pernicek" viewBox="0 0 72 92" aria-hidden="true">'
				. '<path d="M36 32 C22 32 16 37 8 39 C3 43 7 51 15 49 L23 47 C23 59 19 67 15 77 C13 84 21 86 27 82 L36 72 L45 82 C51 86 59 84 57 77 C53 67 49 59 49 47 L57 49 C65 51 69 43 64 39 C56 37 50 32 36 32 Z" fill="#C98A4B" ' . $o . '/>'
				. '<circle cx="36" cy="19" r="14" fill="#C98A4B" ' . $o . '/>'
				. '<g fill="#3C3231"><circle cx="31" cy="17" r="1.8"/><circle cx="41" cy="17" r="1.8"/></g>'
				. '<path d="M30 23 q6 5 12 0" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>'
				. '<g fill="#C8361F"><circle cx="36" cy="46" r="2.8"/><circle cx="36" cy="57" r="2.8"/></g>'
				. '<path d="M10 45 q3 4 6 0 M56 45 q3 4 6 0 M17 77 q4 3 8 0 M47 77 q4 3 8 0" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>'
				. '</svg>';
	}
	return '';
}

/** Zavěšená ozdoba: [barva, tvar, délka provázku]. */
function skalicka_xmas_baubles() {
	$set = array(
		array( '#C8361F', 'koule', 26 ), array( '#FECC06', 'hvezda', 44 ), array( '#2E8B57', 'koule', 30 ), array( '#fff', 'kapka', 52 ),
		array( '#C8361F', 'hvezda', 34 ), array( '#2E8B57', 'kapka', 46 ), array( '#FECC06', 'koule', 28 ), array( '#fff', 'koule', 40 ),
		array( '#C8361F', 'kapka', 32 ), array( '#2E8B57', 'hvezda', 50 ), array( '#FECC06', 'kapka', 28 ), array( '#C8361F', 'koule', 42 ),
	);
	$o   = 'stroke="#3C3231" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round"';
	$out = '<div class="sk-baubles" aria-hidden="true">';
	foreach ( $set as $i => $b ) {
		list( $c, $t, $len ) = $b;
		$h = $len + 36;
		$body = '';
		if ( 'koule' === $t ) {
			$body = '<rect x="11" y="' . $len . '" width="10" height="6" rx="1.5" fill="#FECC06" ' . $o . '/><circle cx="16" cy="' . ( $len + 20 ) . '" r="14" fill="' . $c . '" ' . $o . '/><ellipse cx="11" cy="' . ( $len + 14 ) . '" rx="3.5" ry="5" fill="#fff" opacity=".55"/>';
		} elseif ( 'kapka' === $t ) {
			$body = '<rect x="11" y="' . $len . '" width="10" height="6" rx="1.5" fill="#FECC06" ' . $o . '/><path d="M16 ' . ( $len + 5 ) . ' C30 ' . ( $len + 18 ) . ' 28 ' . ( $len + 38 ) . ' 16 ' . ( $len + 38 ) . ' C4 ' . ( $len + 38 ) . ' 2 ' . ( $len + 18 ) . ' 16 ' . ( $len + 5 ) . ' Z" fill="' . $c . '" ' . $o . '/><ellipse cx="10" cy="' . ( $len + 22 ) . '" rx="3" ry="6" fill="#fff" opacity=".55"/>';
			$h += 6;
		} else {
			$y    = $len + 18;
			$body = '<path d="M16 ' . ( $y - 17 ) . ' L19.8 ' . ( $y - 6 ) . ' L31 ' . ( $y - 5 ) . ' L22 ' . ( $y + 3 ) . ' L25 ' . ( $y + 14 ) . ' L16 ' . ( $y + 8 ) . ' L7 ' . ( $y + 14 ) . ' L10 ' . ( $y + 3 ) . ' L1 ' . ( $y - 5 ) . ' L12.2 ' . ( $y - 6 ) . ' Z" fill="' . $c . '" ' . $o . '/>';
		}
		$out .= '<svg class="sk-bauble' . ( $i % 3 ? ' sk-bauble--d' : '' ) . '" style="--i:' . (int) $i . '" viewBox="0 0 32 ' . $h . '" width="32" height="' . $h . '"><path d="M16 0 V' . $len . '" stroke="#3C3231" stroke-width="1.8" fill="none"/>' . $body . '</svg>';
	}
	return $out . '</div>';
}

/**
 * Adventní kalendář na hlavní stránce: hned za úvodní sekcí (hero).
 * Vrací HTML sekce, nebo prázdný řetězec, když je motiv vypnutý.
 */
/**
 * Adventní věnec: čtyři svíčky, prvních $n hoří (SVG).
 */
function skalicka_xmas_candles( $n, $cls = 'sk-candles' ) {
	$n    = max( 0, min( 4, (int) $n ) );
	$cols = array( '#C8361F', '#FFF8F2', '#C8361F', '#FFF8F2' );
	$out  = '<svg class="' . esc_attr( $cls ) . '" viewBox="0 0 130 84" role="img" aria-label="' . esc_attr( $n . ( 1 === $n ? ' svíčka hoří' : ( $n < 5 ? ' svíčky hoří' : ' svíček hoří' ) ) ) . '">';
	$out .= '<ellipse cx="65" cy="74" rx="62" ry="9" fill="#1E6B46"/><ellipse cx="65" cy="72" rx="56" ry="6" fill="#2E8B57"/>';
	for ( $i = 0; $i < 4; $i++ ) {
		$x    = 17 + $i * 32;
		$out .= '<rect x="' . ( $x - 7 ) . '" y="30" width="14" height="42" rx="3" fill="' . $cols[ $i ] . '" stroke="#3C3231" stroke-width="2"/>';
		$out .= '<path d="M' . $x . ' 30v-5" stroke="#3C3231" stroke-width="2" stroke-linecap="round"/>';
		if ( $i < $n ) {
			$out .= '<g class="sk-flame"><ellipse cx="' . $x . '" cy="14" rx="9" ry="13" fill="#FFE27A" opacity=".45"/><path d="M' . $x . ' 2c5 7 7 11 7 16a7 7 0 0 1-14 0c0-5 2-9 7-16z" fill="#FECC06" stroke="#E8590C" stroke-width="1.5"/><path d="M' . $x . ' 11c2.5 3.5 3.5 6 3.5 8.5a3.5 3.5 0 0 1-7 0c0-2.5 1-5 3.5-8.5z" fill="#FF8A3D"/></g>';
		}
	}
	return $out . '</svg>';
}

/**
 * Karta „Vánoční otevírací doba“ na úvodní stránce: zkrácené dny 24. 12. a 31. 12.
 * Každý blok zmizí po svém dni, celá karta po 31. 12.
 */
function skalicka_xmas_hours_html() {
	if ( 'off' === skalicka_xmas_mode() ) {
		return '';
	}
	$today = wp_date( 'Y-m-d' );
	$items = array();
	if ( $today <= '2026-12-24' ) {
		$items[] = array(
			'date'  => '24. 12.',
			'time'  => '9:00–13:00',
			'title' => 'Štědrý den: potřebujete mít doma chvilku času před velkým večerem?',
			'text'  => 'Na Štědrý den máme otevřeno do jedné. Pokud ještě něco chystáte, pošlete děti k nám, klidně i s tatínkem, dědečkem nebo babičkou. Ať se vyběhají, vy dobalíte dárky a k obědu se vrátí hladoví.',
			'art'   => array( 'stromek', 'kapr', 'rizek', 'salat' ),
		);
	}
	if ( $today <= '2026-12-31' ) {
		$items[] = array(
			'date'  => '31. 12.',
			'time'  => '9:00–15:00',
			'title' => 'Silvestr: otevřeno do tří',
			'text'  => 'Poslední den v roce máme otevřeno do 15:00. Přijďte se s námi rozloučit s rokem 2026. Děti se vyběhají a večer budou unavené. Děkujeme, že jste s námi byli, a v novém roce se zase těšíme.',
			'art'   => array( 'ohnostroj' ),
		);
	}
	if ( ! $items ) {
		return '';
	}
	ob_start();
	?>
	<section class="sk-xh" id="vanocni-doba" aria-labelledby="sk-xh-h">
		<h2 id="sk-xh-h">Vánoční otevírací doba</h2>
		<div class="sk-xh-grid">
			<?php foreach ( $items as $it ) : ?>
				<div class="sk-xh-card">
					<div class="sk-xh-art" aria-hidden="true">
						<?php foreach ( $it['art'] as $sk_art ) { echo skalicka_xmas_svg( $sk_art ); } // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</div>
					<p class="sk-xh-date"><?php echo esc_html( $it['date'] ); ?></p>
					<p class="sk-xh-time"><?php echo esc_html( $it['time'] ); ?></p>
					<h3><?php echo esc_html( $it['title'] ); ?></h3>
					<p><?php echo esc_html( $it['text'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="sk-xh-closed">Zavřeno máme 25.–27. 12. a 1. 1. Uvidíme se 28. 12.</p>
	</section>
	<?php
	return (string) ob_get_clean();
}

function skalicka_xmas_advent_html() {
	if ( 'off' === skalicka_xmas_mode() ) {
		return '';
	}
	$poukazy = '' !== (string) skalicka_opt( 'xmas_poukazy' );
	$bow     = '<span class="sk-door-bow" aria-hidden="true"></span>';
	ob_start();
	?>
	<div class="wp-block-group sk-bg-vanoce sk-advent" id="advent">
		<?php echo skalicka_xmas_baubles(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<span class="sk-advent-jez" aria-hidden="true"><?php echo skalicka_xmas_svg( 'jezisek' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		<h2>Adventní kalendář</h2>
		<p class="sk-advent-lead">Každý den jedno okénko: hádanka, nápad na hraní doma nebo informace z herny. Žádné slevy a žádné soutěže, jen drobná radost pro děti i rodiče.</p>
		<p class="sk-advent-count" id="sk-advent-count" hidden></p>
		<p class="sk-advent-greet" id="sk-advent-greet" hidden>Veselé Vánoce! O svátcích máme zavřeno, vidíme se 28. 12.</p>
		<div class="sk-advent-grid" id="sk-advent-grid">
			<?php for ( $i = 1; $i <= 24; $i++ ) : ?>
				<button type="button" class="sk-door sk-door--<?php echo (int) ( $i % 4 ); ?>" data-n="<?php echo (int) $i; ?>" aria-disabled="true">
					<?php echo $bow; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="sk-door-n"><?php echo (int) $i; ?></span>
					<span class="sk-door-s" aria-hidden="true"></span>
					<?php if ( in_array( $i, array( 6, 13, 20 ), true ) ) : ?>
						<span class="sk-door-c" aria-hidden="true"><?php echo skalicka_xmas_candles( 6 === $i ? 2 : ( 13 === $i ? 3 : 4 ), 'sk-candles sk-candles--s' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
					<span class="screen-reader-text sk-door-sr">Okénko <?php echo (int) $i; ?>, zatím zavřené</span>
				</button>
			<?php endfor; ?>
		</div>
		<p class="sk-advent-note" id="sk-advent-note" role="status"></p>
		<?php if ( $poukazy ) : ?>
			<p class="sk-advent-gift"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v7h14v-7M12 8v12M12 8c-1.5-4-6-4-5-1 .6 1.7 3.2 1 5 1zm0 0c1.5-4 6-4 5-1-.6 1.7-3.2 1-5 1z"/></svg> Dárkové poukazy jsou k dostání v herně.</p>
		<?php endif; ?>
		<div class="sk-advent-deco" aria-hidden="true">
			<button type="button" class="sk-deco-snehulak" id="sk-snehulak" tabindex="-1"><?php echo skalicka_xmas_svg( 'snehulak' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<span class="sk-deco-jezisek"><?php echo skalicka_xmas_svg( 'jezisek' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="sk-deco-pernicek"><?php echo skalicka_xmas_svg( 'pernicek' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<span class="sk-deco-stromek"><?php echo skalicka_xmas_svg( 'stromek' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
		</div>
		<?php for ( $c = 2; $c <= 4; $c++ ) : ?>
			<template id="sk-candles-<?php echo (int) $c; ?>"><?php echo skalicka_xmas_candles( $c, 'sk-candles sk-candles--l' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></template>
		<?php endfor; ?>
		<dialog class="sk-door-dlg" id="sk-door-dlg" aria-labelledby="sk-door-title">
			<span class="sk-door-jez" aria-hidden="true"><?php echo skalicka_xmas_svg( 'jezisek' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
			<form method="dialog"><button class="sk-door-x" aria-label="Zavřít">×</button></form>
			<div class="sk-card-wrap">
				<div class="sk-card" id="sk-card">
					<div class="sk-card-f sk-card-front" id="sk-card-front">
						<p class="sk-door-big" id="sk-door-big"></p>
						<div class="sk-door-candles" id="sk-door-candles" hidden></div>
						<h3 id="sk-door-title"></h3>
						<p id="sk-door-text"></p>
						<p class="sk-card-act"><button type="button" class="sk-btn" id="sk-door-flip" hidden></button></p>
						<p class="sk-card-act"><a class="sk-btn" id="sk-door-link" href="#" hidden></a></p>
					</div>
					<div class="sk-card-f sk-card-back" id="sk-card-back" inert>
						<p class="sk-door-big sk-door-big--a">Řešení</p>
						<p class="sk-card-ans" id="sk-door-ans"></p>
						<p class="sk-card-act"><button type="button" class="sk-btn sk-btn--light" id="sk-door-back">Zpět na kartu</button></p>
					</div>
				</div>
			</div>
		</dialog>
	</div>
	<?php
	return (string) ob_get_clean();
}

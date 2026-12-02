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

/** off | preview (vidí jen správce) | on (vidí všichni) */
function skalicka_xmas_mode() {
	$m = (string) skalicka_opt( 'xmas_mode' );
	if ( 'off' === $m || wp_date( 'Y-m-d' ) > SKALICKA_XMAS_UNTIL ) {
		return 'off';
	}
	if ( 'on' === $m ) {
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
	return $c;
} );

/** Obsah 24 okének: [nadpis, text, odkaz (typ), text tlačítka]. Žádné slevy. */
function skalicka_xmas_doors() {
	$d = array(
		1  => array( 'Vítejte v adventu', 'Do Vánoc otevíráme každý den jedno okénko. Čekají vás hádanky, nápady na hraní doma a informace z herny. Okénka se otevírají podle data, tak se k nám vracejte.' ),
		2  => array( 'Hádanka', 'Má spoustu jehliček, ale nic neušije. Stojí v pokoji, svítí a voní. Co je to? Řešení: vánoční stromek.' ),
		3  => array( 'Tip na doma: papírové vločky', 'Čtvercový papír několikrát přeložte a ostrými nůžkami (s dohledem dospělého) vystřihněte do okrajů tvary. Po rozložení vznikne vločka. Každá je jiná, tak jako každé dítě. Nalepte je na okno.' ),
		4  => array( 'Barborky', 'Dnes je svatá Barbora. Podle tradice se dnes řežou třešňové větvičky, barborky. Dáte je do vázy s vodou, a když do Vánoc rozkvetou, má to přinést štěstí.' ),
		5  => array( 'Dnes večer chodí Mikuláš', 'Mikuláš, anděl a čert obcházejí děti. Tip: zahrajte si doma na Mikuláše. Kdo je anděl, kdo čert a kdo přednese básničku?' ),
		6  => array( 'Hádanka', 'Přichází v zimě bez klepání a bílý kabát dává všem, kam sáhne. Co je to? Řešení: sníh.' ),
		7  => array( 'Členství v herně', 'Měsíční členství znamená neomezený vstup pro jedno dítě a tematické akce a lekce zdarma po předchozí rezervaci. Jak to funguje, najdete na stránce Členství.', 'clenstvi', 'Jak funguje členství' ),
		8  => array( 'Tip na doma: Ježíškova pošta', 'Pomozte dětem napsat nebo nakreslit dopis Ježíškovi. I čtyřleté dítě nakreslí, co chce, a vy připíšete slova. Dopis pak dejte za okno nebo na parapet.' ),
		9  => array( 'Vtip', 'Co řekl jeden sněhulák druhému? Voníš mrkví.' ),
		10 => array( 'Pohybovky ve čtvrtek', 'Každý čtvrtek v 16:00 máme Pohybovky pro děti od 3 do 6 let: tanec, dětská jóga a pohybové hry, každý týden jiný program. Počet míst je omezený, rezervace online.', 'lekce', 'Lekce a rezervace' ),
		11 => array( 'Tip na doma: zimní výprava', 'Vezměte děti na krátkou procházku a hledejte stopy. Která zvířata tu šla před vámi? Ptáci, psi, zajíci? Doma pak stopy nakreslete.' ),
		12 => array( 'Hádanka', 'Visí na stromku, je kulatá a třpytivá a odrazí vaši tvář. Co je to? Řešení: vánoční baňka.' ),
		13 => array( 'Svatá Lucie', 'Dnes je svatá Lucie. Podle tradice se kolem Barbory nebo Lucie zasévá vánoční pšenice, aby byla do svátků zelená. Zkuste to s dětmi, stačí talířek, vlhká vata a zrnka pšenice. Zalévejte a sledujte, jak roste.' ),
		14 => array( 'Narozeniny v herně', 'Plánujete oslavu v novém roce? Podívejte se, jak oslavy u nás fungují a co je potřeba domluvit.', 'oslavy', 'Oslavy v herně' ),
		15 => array( 'Tip na doma: papírový řetěz', 'Nastříhejte barevný papír na proužky a spojujte je do kroužků. Řetěz může růst celý týden, každý den o jeden kroužek. Do Štědrého dne vám dojde až ke stromku.' ),
		16 => array( 'Kavárna', 'Zatímco děti hrají, vy si v klidu dáte kávu nebo něco k jídlu. Aktuální nabídku najdete v menu na webu.', 'menu', 'Menu kavárny' ),
		17 => array( 'Hádanka', 'Zvoní, ale nemá pusu. Visí na saních, na dveřích i u kapsy. Co je to? Řešení: rolnička.' ),
		18 => array( 'Tip na doma: minuta ticha', 'Zkuste s dětmi jednu minutu úplně ticha. Kdo uslyší nejvíc zvuků, vyhrál. Je to dobré na zklidnění před večerem, a nejde o žádnou soutěž.' ),
		19 => array( 'Vtip', 'Jak se jmenuje sněhulák v létě? Kaluž.' ),
		20 => array( 'Kdy máme zavřeno', 'O svátcích máme zavřeno 25.–27. 12. a 1. 1. Všechny změny otevírací doby najdete v kalendáři a v semaforu nahoře na stránce.', 'kalendar', 'Kalendář herny' ),
		21 => array( 'Nejkratší den roku', 'Dnes je zimní slunovrat, nejkratší den a nejdelší noc v roce. Od zítřka se dny zase pomalu prodlužují.' ),
		22 => array( 'Tip na doma: ledová ozdoba', 'Při mrazu dejte ven misku s vodou, do ní šišku, větvičku nebo bobule a provázek. Ráno z ní bude ledová ozdoba na zahradu nebo balkon.' ),
		23 => array( 'Hádanka', 'Čím víc ho zahříváte, tím víc se z něj ztrácí. Je bílý a má mrkev místo nosu. Co je to? Řešení: sněhulák.' ),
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
		if ( isset( $row[2], $links[ $row[2] ] ) ) {
			$item['u'] = $links[ $row[2] ];
			$item['l'] = $row[3];
		}
		$out[] = $item;
	}
	return $out;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( 'off' === skalicka_xmas_mode() ) {
		return;
	}
	wp_enqueue_style( 'skalicka-vanoce', get_template_directory_uri() . '/assets/css/vanoce.css', array( 'skalicka' ), SKALICKA_VERSION );
	wp_enqueue_script( 'skalicka-vanoce', get_template_directory_uri() . '/assets/js/vanoce.js', array(), SKALICKA_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_add_inline_script( 'skalicka-vanoce', 'window.SK_XMAS = ' . wp_json_encode( array(
		'year'    => SKALICKA_XMAS_YEAR,
		'preview' => 'preview' === skalicka_xmas_mode(),
		'doors'   => skalicka_xmas_doors(),
		'until'   => SKALICKA_XMAS_UNTIL,
	) ) . ';', 'before' );
} );

/* Lišta s otevírací dobou + světýlka nad hlavičkou. */
add_action( 'wp_body_open', function () {
	if ( 'off' === skalicka_xmas_mode() || is_admin() ) {
		return;
	}
	$text = trim( (string) skalicka_opt( 'xmas_banner' ) );
	if ( '' !== $text ) :
		?>
		<div class="sk-xbar" id="sk-xbar" data-hide-after="2027-01-02">
			<div class="sk-wrap">
				<span class="sk-xbar-star" aria-hidden="true">✦</span>
				<span><?php echo esc_html( $text ); ?></span>
				<a href="<?php echo esc_url( skalicka_calendar_url() ); ?>">Kalendář</a>
			</div>
		</div>
	<?php endif; ?>
	<div class="sk-xlights" aria-hidden="true"></div>
	<?php
}, 5 );

/**
 * Adventní kalendář na hlavní stránce: hned za úvodní sekci (hero).
 * Vrací HTML sekce, nebo prázdný řetězec, když je motiv vypnutý.
 */
function skalicka_xmas_advent_html() {
	if ( 'off' === skalicka_xmas_mode() ) {
		return '';
	}
	$poukazy = '' !== (string) skalicka_opt( 'xmas_poukazy' );
	ob_start();
	?>
	<div class="wp-block-group sk-bg-modra sk-advent" id="advent">
		<h2>Adventní kalendář</h2>
		<p class="sk-advent-lead">Každý den jedno okénko: hádanka, nápad na hraní doma nebo informace z herny. Žádné slevy a žádné soutěže, jen drobná radost pro děti i rodiče.</p>
		<p class="sk-advent-greet" id="sk-advent-greet" hidden>Veselé Vánoce! O svátcích máme zavřeno, vidíme se 28. 12.</p>
		<div class="sk-advent-grid" id="sk-advent-grid">
			<?php for ( $i = 1; $i <= 24; $i++ ) : ?>
				<button type="button" class="sk-door sk-door--<?php echo (int) ( $i % 5 ); ?>" data-n="<?php echo (int) $i; ?>" aria-disabled="true">
					<span class="sk-door-n"><?php echo (int) $i; ?></span>
					<span class="sk-door-s" aria-hidden="true"></span>
					<span class="screen-reader-text sk-door-sr">Okénko <?php echo (int) $i; ?>, zatím zavřené</span>
				</button>
			<?php endfor; ?>
		</div>
		<p class="sk-advent-note" id="sk-advent-note" role="status"></p>
		<?php if ( $poukazy ) : ?>
			<p class="sk-advent-gift"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="5" rx="1"/><path d="M5 13v7h14v-7M12 8v12M12 8c-1.5-4-6-4-5-1 .6 1.7 3.2 1 5 1zm0 0c1.5-4 6-4 5-1-.6 1.7-3.2 1-5 1z"/></svg> Dárkové poukazy jsou k dostání v herně.</p>
		<?php endif; ?>
		<dialog class="sk-door-dlg" id="sk-door-dlg" aria-labelledby="sk-door-title">
			<form method="dialog"><button class="sk-door-x" aria-label="Zavřít">×</button></form>
			<p class="sk-door-big" id="sk-door-big"></p>
			<h3 id="sk-door-title"></h3>
			<p id="sk-door-text"></p>
			<p><a class="sk-btn" id="sk-door-link" href="#" hidden></a></p>
		</dialog>
	</div>
	<?php
	return (string) ob_get_clean();
}

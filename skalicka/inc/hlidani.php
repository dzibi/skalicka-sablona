<?php
/**
 * Hlídání dětí (pilot): termíny z Nastavení, shortcode [skalicka_hlidani] pro stránku /hlidani/
 * a pomocné funkce pro plovoucí kartu. Zobrazení: Nastavení → Skalička → Hlídání dětí.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SKALICKA_HLIDANI_MIN = 2;
const SKALICKA_HLIDANI_MAX = 4;

/** Režim: off | admin | on. Při „admin“ vidí správce (preview), ostatní nic. */
function skalicka_hlidani_mode() {
	$m = (string) skalicka_opt( 'hlidani_blok' );
	if ( 'on' === $m ) {
		return 'on';
	}
	if ( 'admin' === $m && current_user_can( 'manage_options' ) ) {
		return 'preview';
	}
	return 'off';
}

/**
 * Budoucí termíny z textu „2026-12-09 09:00-11:00“ (jeden na řádek).
 *
 * @return array<int, array{start:DateTimeImmutable,end:DateTimeImmutable,close:DateTimeImmutable,open:bool}>
 */
function skalicka_hlidani_terminy() {
	$tz   = wp_timezone();
	$now  = new DateTimeImmutable( 'now', $tz );
	$out  = array();
	$rows = preg_split( '/\R/', (string) skalicka_opt( 'hlidani_terminy' ) );
	foreach ( (array) $rows as $row ) {
		if ( ! preg_match( '/^\s*(\d{4}-\d{2}-\d{2})\s+(\d{1,2}:\d{2})\s*-\s*(\d{1,2}:\d{2})\s*$/', $row, $m ) ) {
			continue;
		}
		try {
			$s = new DateTimeImmutable( $m[1] . ' ' . $m[2], $tz );
			$e = new DateTimeImmutable( $m[1] . ' ' . $m[3], $tz );
		} catch ( Exception $x ) {
			continue;
		}
		if ( $e <= $now || $e <= $s ) {
			continue;
		}
		$close = $s->modify( '-1 day' );
		$out[] = array( 'start' => $s, 'end' => $e, 'close' => $close, 'open' => $now < $close );
	}
	usort( $out, function ( $a, $b ) {
		return $a['start'] <=> $b['start'];
	} );
	return $out;
}

/** Termíny, na které jde ještě rezervovat (pro kartu). */
function skalicka_hlidani_otevrene() {
	return array_values( array_filter( skalicka_hlidani_terminy(), function ( $t ) {
		return $t['open'];
	} ) );
}

/** Režim lákadla na úvodní stránce: off | preview | on. */
function skalicka_hlidani_uvod_mode() {
	$m = (string) skalicka_opt( 'hlidani_uvod' );
	if ( 'on' === $m ) {
		return 'on';
	}
	if ( 'admin' === $m && current_user_can( 'manage_options' ) ) {
		return 'preview';
	}
	return 'off';
}

/** Pruh Hlídání na úvodní stránce (pod blokem Lekce). */
function skalicka_hlidani_uvod_html() {
	$mode = skalicka_hlidani_uvod_mode();
	if ( 'off' === $mode ) {
		return '';
	}
	$hl = skalicka_hlidani_otevrene();
	if ( ! $hl ) {
		return '';
	}
	$kus = array();
	foreach ( array_slice( $hl, 0, 2 ) as $t ) {
		$kus[] = skalicka_lekce_den_nom( $t['start'] ) . ' ' . $t['start']->format( 'j. n.' );
	}
	$page = get_page_by_path( 'hlidani' );
	$url  = $page ? get_permalink( $page ) : home_url( '/hlidani/' );
	ob_start();
	?>
	<section class="sk-hlu" id="hlidani-uvod" aria-labelledby="sk-hlu-h">
		<?php if ( 'preview' === $mode ) : ?><p class="sk-lekce-nahled">Náhled – vidí jen správce</p><?php endif; ?>
		<div class="sk-hlu-in">
			<div class="sk-hlu-text">
				<p class="sk-hlu-stitek">Novinka · <?php echo esc_html( implode( ' a ', $kus ) . ', ' . skalicka_time( $hl[0]['start'] ) . '–' . skalicka_time( $hl[0]['end'] ) ); ?></p>
				<h2 id="sk-hlu-h">Dvě hodiny jen pro sebe</h2>
				<p class="sk-hlu-lead">Nakoupíte v OC, zacvičíte si ve fitku hned v budově nebo vyřídíte věci ve městě. Dítě si u nás hraje a hlídá ho naše zaměstnankyně.</p>
				<ul class="sk-hlu-fakta">
					<li>od 3 let</li>
					<li>nejvýš 4 děti</li>
					<li><strong>290 Kč</strong> za 2 hodiny včetně herny</li>
				</ul>
				<a class="sk-btn sk-hlu-btn" href="<?php echo esc_url( $url ); ?>">Více a rezervace</a>
				<p class="sk-hlu-jemne">Platíte až na místě. Zkušební provoz.</p>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

function skalicka_hlidani_url() {
	return (string) skalicka_opt( 'url_res_hlidani' );
}

function skalicka_hlidani_termin_txt( array $t ) {
	return skalicka_lekce_den_nom( $t['start'] ) . ' ' . $t['start']->format( 'j. n.' ) . ', ' . skalicka_time( $t['start'] ) . '–' . skalicka_time( $t['end'] );
}

add_shortcode( 'skalicka_hlidani', function () {
	$terminy = skalicka_hlidani_terminy();
	$url     = skalicka_hlidani_url();
	$min     = SKALICKA_HLIDANI_MIN;
	$max     = SKALICKA_HLIDANI_MAX;
	$jsem_admin = current_user_can( 'manage_options' );
	ob_start();
	?>
	<div class="sk-hl">
		<?php if ( $jsem_admin && 'on' !== (string) skalicka_opt( 'hlidani_blok' ) ) : ?>
			<p class="sk-lekce-nahled">Náhled – vidí jen správce</p>
		<?php endif; ?>

		<section class="sk-hl-hero">
			<h2>Dvě hodiny jen pro sebe</h2>
			<p class="sk-hl-lead">Dítě nám předáte v herně a vy máte dvě hodiny na sebe. Nakoupíte v OC Skalka, vyřídíte věci ve městě, zacvičíte si ve fitku hned v budově, nebo si jen v klidu dáte kávu. Dítě si mezitím hraje a o program se stará naše zaměstnankyně, která u nás vede kroužky a studuje pedagogiku.</p>
			<ul class="sk-hl-fakta">
				<li><b>3+</b> <span>let věku</span></li>
				<li><b><?php echo (int) $max; ?></b> <span>děti nejvýš</span></li>
				<li><b>2 h</b> <span>hlídání</span></li>
				<li><b>290 Kč</b> <span>včetně vstupu do herny</span></li>
			</ul>
		</section>

		<section class="sk-hl-terminy" id="terminy">
			<h2>Termíny</h2>
			<?php if ( ! $terminy ) : ?>
				<p>Další termíny právě chystáme. Sledujte nás na Instagramu a Facebooku.</p>
			<?php else : ?>
				<ul class="sk-hl-seznam">
				<?php foreach ( $terminy as $t ) : ?>
					<li class="sk-hl-termin">
						<div class="sk-hl-datum" aria-hidden="true"><span><?php echo esc_html( skalicka_weekday_short( $t['start'] ) ); ?></span> <b><?php echo esc_html( $t['start']->format( 'j' ) ); ?></b> <span><?php echo esc_html( skalicka_month_gen( $t['start']->format( 'n' ) ) ); ?></span></div>
						<div class="sk-hl-termin-t">
							<strong><?php echo esc_html( skalicka_hlidani_termin_txt( $t ) ); ?></strong>
							<span><?php echo $t['open'] ? esc_html( 'Rezervovat jde do ' . skalicka_lekce_den_gen( $t['close'] ) . ' ' . skalicka_time( $t['close'] ) . '.' ) : 'Rezervace na tento termín je už zavřená.'; ?></span>
						</div>
						<?php if ( $t['open'] ) : ?>
							<?php if ( $url ) : ?>
								<a class="sk-btn sk-btn--zluta" href="<?php echo esc_url( $url ); ?>" rel="noopener">Rezervovat</a>
							<?php else : ?>
								<span class="sk-hl-brzy">Rezervace se připravuje</span>
								<?php if ( $jsem_admin ) : ?><span class="sk-admin-note">Chybí odkaz – doplňte v Nastavení → Skalička (vidí jen správce).</span><?php endif; ?>
							<?php endif; ?>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<p class="sk-hl-jemne">Platíte až na místě. Hlídání se koná od <?php echo (int) $min; ?> přihlášených dětí. Pokud se do uzávěrky nepřihlásí aspoň <?php echo (int) $min; ?>, den předem ho zrušíme a dáme vám vědět.</p>
		</section>

		<section class="sk-hl-jak">
			<h2>Jak to probíhá</h2>
			<ol class="sk-hl-kroky">
				<li><b>Rezervujete online.</b> Vyplníte krátký formulář: kontakt na vás a na osobu, která smí dítě vyzvednout.</li>
				<li><b>Předáte dítě v herně.</b> Přijdete na začátek hlídání, seznámíte se s provozním řádem a předáte dítě. Dostane náramek s číslem na vás.</li>
				<li><b>Máte dvě hodiny pro sebe.</b> Děti mají u nás společné místo a hrají si v herně. Připravíme jim i krátkou aktivitu.</li>
				<li><b>Vyzvednete dítě.</b> Stačí potvrzení rezervace a kód z e-mailu. Dítě vydáme jen určené osobě.</li>
			</ol>
		</section>

		<section class="sk-hl-podm">
			<h2>Co potřebujeme vědět</h2>
			<ul>
				<li>Dítě je ve věku od 3 let, zdravé a bez příznaků infekce (rýma, kašel apod.).</li>
				<li>Dítě je bez plenek a umí samo na toaletu.</li>
				<li>Dítě zvládne být bez rodiče v kolektivu.</li>
				<li>Za pravdivost údajů ve formuláři odpovídá rodič. Alergie a léky nám můžete napsat do poznámky, jsou nepovinné.</li>
				<li>Při předčasném vyzvednutí se poplatek nevrací.</li>
				<li>Pokud zůstanete v herně s dítětem, platíte běžný vstup.</li>
			</ul>
		</section>

		<section class="sk-hl-cena">
			<p><strong>290 Kč</strong> za 2 hodiny včetně vstupu do herny. Platba na místě, hotově, kartou nebo poukazem.</p>
			<p class="sk-hl-jemne">Zkušební provoz. Pokud o hlídání bude zájem, termíny budeme přidávat.</p>
		</section>
	</div>
	<?php
	return (string) ob_get_clean();
} );

add_filter( 'no_texturize_shortcodes', function ( $list ) {
	$list[] = 'skalicka_hlidani';
	return $list;
} );

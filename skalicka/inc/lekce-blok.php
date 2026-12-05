<?php
/**
 * Velký blok „Další lekce“ na úvodní stránce (pod hlavní sekcí).
 * Řízení: Nastavení → Skalička → Blok Lekce (vypnuto / jen správce / všichni) a ruční počet přihlášených dětí.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const SKALICKA_LEKCE_MIN = 4;
const SKALICKA_LEKCE_MAX = 8;

/** Režim bloku: off | admin | on. Správce vidí vždy při „admin“ a „on“. */
function skalicka_lekce_mode() {
	$m = (string) skalicka_opt( 'lekce_blok' );
	if ( ! in_array( $m, array( 'off', 'admin', 'on' ), true ) ) {
		return 'admin';
	}
	if ( 'on' === $m ) {
		return 'on';
	}
	if ( 'admin' === $m && current_user_can( 'manage_options' ) ) {
		return 'preview';
	}
	return 'off';
}

/**
 * Nejbližší lekce, na kterou jde ještě rezervovat (do 1 dne před začátkem), a ta další po ní.
 *
 * @return array{0:?array,1:?array} [hlavní termín, další termín]
 */
function skalicka_lekce_terminy() {
	$now  = new DateTimeImmutable( 'now', wp_timezone() );
	$list = skalicka_upcoming_events( SKALICKA_CAT_POHYBOVKY, 6 );
	$main = null;
	$next = null;
	foreach ( $list as $e ) {
		if ( $e['allday'] ) {
			continue;
		}
		if ( ! $main ) {
			if ( $now < $e['start']->modify( '-1 day' ) ) {
				$main = $e;
			}
			continue;
		}
		if ( ! $next ) {
			$next = $e;
		}
	}
	return array( $main, $next );
}

/** Český tvar „1 dítě / 2 děti / 5 dětí“. */
function skalicka_lekce_deti( $n ) {
	return $n . ( 1 === $n ? ' dítě' : ( $n >= 2 && $n <= 4 ? ' děti' : ' dětí' ) );
}

function skalicka_lekce_den_nom( DateTimeInterface $d ) {
	$n = array( 1 => 'pondělí', 'úterý', 'středa', 'čtvrtek', 'pátek', 'sobota', 'neděle' );
	return $n[ (int) $d->format( 'N' ) ];
}

function skalicka_lekce_den_gen( DateTimeInterface $d ) {
	$n = array( 1 => 'pondělí', 'úterý', 'středy', 'čtvrtka', 'pátku', 'soboty', 'neděle' );
	return $n[ (int) $d->format( 'N' ) ];
}

/** Datum, ke kterému se vztahuje ručně zadaný počet přihlášených (ukládá se při uložení nastavení). */
function skalicka_lekce_pocet_pro_termin() {
	$main = skalicka_lekce_terminy()[0];
	return $main ? $main['start']->format( 'Y-m-d' ) : '';
}

function skalicka_lekce_blok_html() {
	$mode = skalicka_lekce_mode();
	if ( 'off' === $mode ) {
		return '';
	}
	list( $main, $next ) = skalicka_lekce_terminy();
	$url = skalicka_link( 'pohybovky' );
	$cal = skalicka_calendar_url();

	if ( ! $main ) {
		// Žádný rezervovatelný termín: klidná výzva ke kalendáři.
		ob_start();
		?>
		<section class="sk-lekce sk-lekce--prazdno" id="lekce" aria-labelledby="sk-lekce-h">
			<?php if ( 'preview' === $mode ) : ?><p class="sk-lekce-nahled">Náhled – vidí jen správce</p><?php endif; ?>
			<div class="sk-lekce-in">
				<h2 id="sk-lekce-h">Pohybovky pro děti 3–6 let</h2>
				<p class="sk-lekce-lead">Další termíny právě chystáme. Podívejte se do kalendáře, ať vám žádný neuteče.</p>
				<a class="sk-btn sk-btn--zluta sk-lekce-btn" href="<?php echo esc_url( $cal ); ?>">Kalendář akcí</a>
			</div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	$start = $main['start'];
	$end   = $main['end'];
	$close = $start->modify( '-1 day' );
	$ma    = trim( (string) skalicka_opt( 'lekce_prihlaseno' ) );
	$pro   = (string) skalicka_opt( 'lekce_prihlaseno_pro' );
	$znamo = '' !== $ma && $pro === $start->format( 'Y-m-d' );
	$n     = $znamo ? max( 0, min( SKALICKA_LEKCE_MAX, (int) $ma ) ) : 0;
	$plno  = $znamo && $n >= SKALICKA_LEKCE_MAX;
	$jede  = $znamo && $n >= SKALICKA_LEKCE_MIN;
	$min   = SKALICKA_LEKCE_MIN;
	$max   = SKALICKA_LEKCE_MAX;

	ob_start();
	?>
	<section class="sk-lekce" id="lekce" aria-labelledby="sk-lekce-h">
		<?php if ( 'preview' === $mode ) : ?><p class="sk-lekce-nahled">Náhled – vidí jen správce</p><?php endif; ?>
		<div class="sk-lekce-in">
			<div class="sk-lekce-datum" aria-hidden="true">
				<span><?php echo esc_html( skalicka_weekday_short( $start ) ); ?></span>
				<b><?php echo esc_html( $start->format( 'j' ) ); ?></b>
				<span><?php echo esc_html( skalicka_month_gen( $start->format( 'n' ) ) ); ?></span>
			</div>
			<div class="sk-lekce-text">
				<p class="sk-lekce-stitek">Další lekce – <?php echo esc_html( skalicka_lekce_den_nom( $start ) . ' ' . $start->format( 'j. n.' ) . ' v ' . skalicka_time( $start ) ); ?></p>
				<h2 id="sk-lekce-h">Pohybovky pro děti 3–6 let</h2>
				<p class="sk-lekce-lead">Tanec, jóga a pohybové hry. <?php echo esc_html( (int) $start->diff( $end )->format( '%i' ) + 60 * (int) $start->diff( $end )->format( '%h' ) ); ?> minut, nejvýš <?php echo (int) $max; ?> dětí.</p>

				<div class="sk-lekce-miry" role="group" aria-label="Počet přihlášených dětí">
					<div class="sk-lekce-tecky" aria-hidden="true">
						<?php for ( $i = 1; $i <= $max; $i++ ) : ?>
							<span class="sk-tecka<?php echo $i <= $n ? ' is-plna' : ''; ?><?php echo $i <= $min ? ' is-min' : ''; ?>"></span>
						<?php endfor; ?>
					</div>
					<p class="sk-lekce-stav<?php echo $jede ? ' is-jede' : ''; ?>">
						<?php
						if ( $plno ) {
							echo 'Lekce je plná. Podívejte se na další termín.';
						} elseif ( $jede ) {
							$zbyva = $max - $n;
							echo 'Lekce se koná! Přihlášeno ' . esc_html( skalicka_lekce_deti( $n ) ) . ', zbývá ' . (int) $zbyva . ( 1 === $zbyva ? ' volné místo.' : ( $zbyva <= 4 ? ' volná místa.' : ' volných míst.' ) );
						} elseif ( $znamo ) {
							$chybi = $min - $n;
							echo 'Přihlášeno ' . esc_html( skalicka_lekce_deti( $n ) ) . '. Chybí ještě ' . (int) $chybi . ', aby se lekce konala.';
						} else {
							echo 'Lekce se koná od ' . (int) $min . ' přihlášených dětí.';
						}
						?>
					</p>
				</div>

				<?php if ( $plno ) : ?>
					<a class="sk-btn sk-btn--zluta sk-lekce-btn" href="<?php echo esc_url( $cal ); ?>">Další termíny</a>
				<?php else : ?>
					<a class="sk-btn sk-btn--zluta sk-lekce-btn" href="<?php echo esc_url( $url ); ?>">Rezervovat místo</a>
					<p class="sk-lekce-jemne">Platíte až na místě. Rezervovat jde do <?php echo esc_html( skalicka_lekce_den_gen( $close ) . ' ' . skalicka_time( $close ) ); ?>.</p>
				<?php endif; ?>

				<p class="sk-lekce-cena"><strong>150 Kč</strong> včetně herny na celý den. <strong>Členové zdarma.</strong></p>
				<?php if ( $next ) : ?>
					<p class="sk-lekce-dalsi">Další termín: <a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( skalicka_lekce_den_nom( $next['start'] ) . ' ' . $next['start']->format( 'j. n.' ) . ' v ' . skalicka_time( $next['start'] ) ); ?></a></p>
				<?php endif; ?>
			</div>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/** Malá plovoucí karta: Pohybovky a (pilot) Hlídání pod sebou. Zavíratelná, nikdy přes celou obrazovku. */
add_action( 'wp_footer', function () {
	if ( is_admin() || is_page( 'lekce' ) ) {
		return;
	}
	$main  = 'off' === skalicka_lekce_mode() ? null : skalicka_lekce_terminy()[0];
	if ( $main ) {
		$pro   = trim( (string) skalicka_opt( 'lekce_prihlaseno' ) );
		$znamo = '' !== $pro && (string) skalicka_opt( 'lekce_prihlaseno_pro' ) === $main['start']->format( 'Y-m-d' );
		if ( $znamo && (int) $pro >= SKALICKA_LEKCE_MAX ) {
			$main = null; // plno
		}
	}
	$hl_mode = function_exists( 'skalicka_hlidani_mode' ) ? skalicka_hlidani_mode() : 'off';
	$hl      = ( 'off' !== $hl_mode && ! is_page( 'hlidani' ) ) ? skalicka_hlidani_otevrene() : array();
	if ( ! $main && ! $hl ) {
		return;
	}
	$key = ( $main ? $main['start']->format( 'Y-m-d' ) : '-' ) . '_' . ( $hl ? $hl[0]['start']->format( 'Y-m-d' ) : '-' );
	?>
	<aside class="sk-lekce-karta" id="sk-lekce-karta" data-klic="<?php echo esc_attr( $key ); ?>" hidden aria-label="Další lekce a hlídání">
		<button type="button" class="sk-lekce-karta-x" aria-label="Zavřít">×</button>
		<?php if ( $main ) : $start = $main['start']; ?>
			<div class="sk-karta-radek">
				<p class="sk-lekce-karta-t"><strong>Pohybovky</strong> <?php echo esc_html( skalicka_weekday_short( $start ) . ' ' . $start->format( 'j. n.' ) . ' v ' . skalicka_time( $start ) ); ?></p>
				<p class="sk-lekce-karta-s">Platíte až na místě</p>
				<a class="sk-btn sk-btn--zluta" href="<?php echo esc_url( skalicka_link( 'pohybovky' ) ); ?>">Rezervovat</a>
			</div>
		<?php endif; ?>
		<?php if ( $hl ) : ?>
			<div class="sk-karta-radek sk-karta-hl">
				<p class="sk-lekce-karta-t"><strong>Hlídání dětí</strong>
					<?php
					$kus = array();
					foreach ( array_slice( $hl, 0, 2 ) as $t ) {
						$kus[] = skalicka_weekday_short( $t['start'] ) . ' ' . $t['start']->format( 'j. n.' );
					}
					echo esc_html( implode( ' a ', $kus ) . ', ' . skalicka_time( $hl[0]['start'] ) . '–' . skalicka_time( $hl[0]['end'] ) );
					?>
				</p>
				<p class="sk-lekce-karta-s">Nákup, fitko nebo vyřizování ve městě · 290 Kč<?php echo 'preview' === $hl_mode ? ' · náhled' : ''; ?></p>
				<a class="sk-btn sk-btn--svetla" href="<?php echo esc_url( get_permalink( get_page_by_path( 'hlidani' ) ) ?: home_url( '/hlidani/' ) ); ?>">Více a rezervace</a>
			</div>
		<?php endif; ?>
	</aside>
	<script>
	(function(){
		var k=document.getElementById('sk-lekce-karta'); if(!k){return;}
		var id='sk-lekce-karta-'+k.getAttribute('data-klic');
		try{ var t=parseInt(localStorage.getItem(id)||'0',10); if(t && Date.now()-t<3*864e5){return;} }catch(e){}
		var blok=document.getElementById('lekce'), vidi=false, ukazano=false, zavreno=false;
		function uprav(){
			var cookie=document.querySelector('.sk-cookie');
			var ma=ukazano && !zavreno && !vidi && !cookie;
			k.hidden=!ma;
		}
		k.querySelector('.sk-lekce-karta-x').addEventListener('click',function(){
			zavreno=true; uprav();
			try{ localStorage.setItem(id,String(Date.now())); }catch(e){}
		});
		if(blok && 'IntersectionObserver' in window){
			new IntersectionObserver(function(e){ vidi=e[0].isIntersecting; uprav(); }).observe(blok);
		}
		var spust=function(){ ukazano=true; uprav(); };
		setTimeout(spust,8000);
		window.addEventListener('scroll',function s(){ if(window.scrollY>300){ window.removeEventListener('scroll',s); spust(); } },{passive:true});
		setInterval(uprav,1500);
	})();
	</script>
	<?php
}, 30 );

<?php
/**
 * Hlavní stránka: obsah stránky nastavené jako úvodní, jinak stránky „Domů“ (adresa domu).
 */
get_header();

$front_id = (int) get_option( 'page_on_front' );
$front    = $front_id ? get_post( $front_id ) : get_page_by_path( 'domu' );
?>
<div class="sk-front">
	<?php
	if ( $front ) {
		global $post;
		$post = $front; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $post );
		$sk_advent = skalicka_xmas_hours_html() . skalicka_xmas_advent_html();
		$sk_lekce  = skalicka_lekce_blok_html() . ( function_exists( 'skalicka_hlidani_uvod_html' ) ? skalicka_hlidani_uvod_html() : '' );
		if ( '' !== $sk_advent || '' !== $sk_lekce ) {
			// Za úvodní sekcí (hero): velký blok Lekce, pak (ve Vánocích) adventní kalendář.
			$sk_blocks = parse_blocks( $front->post_content );
			$sk_cut    = 0;
			foreach ( $sk_blocks as $sk_i => $sk_b ) {
				$sk_cls = isset( $sk_b['attrs']['className'] ) ? (string) $sk_b['attrs']['className'] : '';
				if ( false !== strpos( ' ' . $sk_cls . ' ', ' sk-hero ' ) ) {
					$sk_cut = $sk_i + 1;
					break;
				}
			}
			echo apply_filters( 'the_content', serialize_blocks( array_slice( $sk_blocks, 0, $sk_cut ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			echo $sk_lekce; // phpcs:ignore WordPress.Security.EscapeOutput
			echo $sk_advent; // phpcs:ignore WordPress.Security.EscapeOutput
			echo apply_filters( 'the_content', serialize_blocks( array_slice( $sk_blocks, $sk_cut ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			the_content();
		}
		wp_reset_postdata();
	} else {
		echo '<div class="sk-page"><h1>' . esc_html( get_bloginfo( 'name' ) ) . '</h1><p>Naimportujte obsah webu (Nástroje → Import).</p></div>';
	}
	?>
</div>
<?php
get_footer();

<?php
/**
 * Editorial data model: taxonomies, source records, article metadata, and admin UI.
 *
 * @package Kosvix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function kosvix_register_content_model() {
	register_taxonomy(
		'municipality',
		'post',
		array(
			'labels'       => array(
				'name'          => __( 'Komunat', 'kosvix' ),
				'singular_name' => __( 'Komuna', 'kosvix' ),
			),
			'public'       => true,
			'hierarchical' => true,
			'show_in_rest' => true,
			'rewrite'      => array( 'slug' => 'komuna' ),
		)
	);

	register_taxonomy(
		'topic',
		'post',
		array(
			'labels'       => array(
				'name'          => __( 'Temat', 'kosvix' ),
				'singular_name' => __( 'Tema', 'kosvix' ),
			),
			'public'       => true,
			'hierarchical' => false,
			'show_in_rest' => true,
			'rewrite'      => array( 'slug' => 'tema' ),
		)
	);

	register_post_type(
		'kosvix_source',
		array(
			'labels'       => array(
				'name'          => __( 'Burimet', 'kosvix' ),
				'singular_name' => __( 'Burimi', 'kosvix' ),
				'add_new_item'  => __( 'Shto burim', 'kosvix' ),
				'edit_item'     => __( 'Ndrysho burimin', 'kosvix' ),
			),
			'menu_icon'     => 'dashicons-rss',
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'show_in_rest'  => true,
			'supports'      => array( 'title' ),
			'capability_type' => 'post',
		)
	);
}
add_action( 'init', 'kosvix_register_content_model' );

function kosvix_sanitize_sources( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	$clean = array();
	foreach ( $value as $source ) {
		if ( ! is_array( $source ) || empty( $source['url'] ) ) {
			continue;
		}
		$url = esc_url_raw( $source['url'] );
		if ( ! $url ) {
			continue;
		}
		$clean[] = array(
			'name' => sanitize_text_field( $source['name'] ?? wp_parse_url( $url, PHP_URL_HOST ) ),
			'url'  => $url,
		);
	}
	return $clean;
}

function kosvix_sanitize_timeline( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	$clean = array();
	foreach ( $value as $item ) {
		if ( ! is_array( $item ) || empty( $item['text'] ) ) {
			continue;
		}
		$clean[] = array(
			'time' => sanitize_text_field( $item['time'] ?? '' ),
			'text' => sanitize_textarea_field( $item['text'] ),
		);
	}
	return $clean;
}

function kosvix_register_article_meta() {
	$auth = static function () {
		return current_user_can( 'edit_posts' );
	};

	register_post_meta(
		'post',
		'_kosvix_sources',
		array(
			'type'              => 'array',
			'single'            => true,
			'default'           => array(),
			'sanitize_callback' => 'kosvix_sanitize_sources',
			'auth_callback'     => $auth,
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'name' => array( 'type' => 'string' ),
							'url'  => array( 'type' => 'string', 'format' => 'uri' ),
						),
					),
				),
			),
		)
	);

	register_post_meta(
		'post',
		'_kosvix_timeline',
		array(
			'type'              => 'array',
			'single'            => true,
			'default'           => array(),
			'sanitize_callback' => 'kosvix_sanitize_timeline',
			'auth_callback'     => $auth,
			'show_in_rest'      => array(
				'schema' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'time' => array( 'type' => 'string' ),
							'text' => array( 'type' => 'string' ),
						),
					),
				),
			),
		)
	);

	$fields = array(
		'_kosvix_subtitle'         => array( 'type' => 'string',  'sanitize' => 'sanitize_text_field', 'default' => '' ),
		'_kosvix_confidence'       => array( 'type' => 'number',  'sanitize' => 'floatval',             'default' => 0 ),
		'_kosvix_risk'             => array( 'type' => 'string',  'sanitize' => 'sanitize_key',         'default' => 'low' ),
		'_kosvix_ai_generated'     => array( 'type' => 'boolean', 'sanitize' => 'rest_sanitize_boolean','default' => false ),
		'_kosvix_breaking'         => array( 'type' => 'boolean', 'sanitize' => 'rest_sanitize_boolean','default' => false ),
		'_kosvix_review_required'  => array( 'type' => 'boolean', 'sanitize' => 'rest_sanitize_boolean','default' => false ),
		'_kosvix_image_credit'     => array( 'type' => 'string',  'sanitize' => 'sanitize_text_field', 'default' => '' ),
		'_kosvix_editorial_status' => array( 'type' => 'string',  'sanitize' => 'sanitize_key',        'default' => 'human' ),
	);

	foreach ( $fields as $key => $config ) {
		register_post_meta(
			'post',
			$key,
			array(
				'type'              => $config['type'],
				'single'            => true,
				'default'           => $config['default'],
				'sanitize_callback' => $config['sanitize'],
				'auth_callback'     => $auth,
				'show_in_rest'      => true,
			)
		);
	}
}
add_action( 'init', 'kosvix_register_article_meta' );

function kosvix_article_meta_box() {
	add_meta_box(
		'kosvix-editorial',
		__( 'KOSVIX — Të dhënat editoriale', 'kosvix' ),
		'kosvix_render_article_meta_box',
		'post',
		'normal',
		'high'
	);
	add_meta_box(
		'kosvix-source-details',
		__( 'Konfigurimi i burimit', 'kosvix' ),
		'kosvix_render_source_meta_box',
		'kosvix_source',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'kosvix_article_meta_box' );

function kosvix_render_article_meta_box( $post ) {
	wp_nonce_field( 'kosvix_save_editorial', 'kosvix_editorial_nonce' );
	$subtitle   = get_post_meta( $post->ID, '_kosvix_subtitle', true );
	$confidence = (float) get_post_meta( $post->ID, '_kosvix_confidence', true );
	$risk       = get_post_meta( $post->ID, '_kosvix_risk', true ) ?: 'low';
	$status     = get_post_meta( $post->ID, '_kosvix_editorial_status', true ) ?: 'human';
	$sources    = kosvix_get_sources( $post->ID );
	$timeline   = kosvix_get_timeline( $post->ID );
	$source_text = implode( "\n", array_map( static fn( $s ) => ( $s['name'] ?? '' ) . ' | ' . ( $s['url'] ?? '' ), $sources ) );
	$timeline_text = implode( "\n", array_map( static fn( $i ) => ( $i['time'] ?? '' ) . ' | ' . ( $i['text'] ?? '' ), $timeline ) );
	?>
	<style>.kosvix-admin-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.kosvix-admin-grid label{display:block;font-weight:600;margin-bottom:5px}.kosvix-admin-grid input[type=text],.kosvix-admin-grid input[type=number],.kosvix-admin-grid select,.kosvix-admin-grid textarea{width:100%}.kosvix-admin-wide{grid-column:1/-1}.kosvix-admin-checks{display:flex;flex-wrap:wrap;gap:20px}@media(max-width:782px){.kosvix-admin-grid{grid-template-columns:1fr}}</style>
	<div class="kosvix-admin-grid">
		<p class="kosvix-admin-wide"><label for="kosvix_subtitle"><?php esc_html_e( 'Nëntitulli', 'kosvix' ); ?></label><input type="text" id="kosvix_subtitle" name="kosvix_subtitle" value="<?php echo esc_attr( $subtitle ); ?>"></p>
		<p><label for="kosvix_confidence"><?php esc_html_e( 'Besueshmëria (0–100)', 'kosvix' ); ?></label><input type="number" min="0" max="100" step="0.1" id="kosvix_confidence" name="kosvix_confidence" value="<?php echo esc_attr( $confidence ); ?>"></p>
		<p><label for="kosvix_risk"><?php esc_html_e( 'Rreziku editorial', 'kosvix' ); ?></label><select id="kosvix_risk" name="kosvix_risk"><option value="low" <?php selected( $risk, 'low' ); ?>>Low</option><option value="medium" <?php selected( $risk, 'medium' ); ?>>Medium</option><option value="high" <?php selected( $risk, 'high' ); ?>>High</option></select></p>
		<p><label for="kosvix_status"><?php esc_html_e( 'Origjina editoriale', 'kosvix' ); ?></label><select id="kosvix_status" name="kosvix_status"><option value="human" <?php selected( $status, 'human' ); ?>>Human</option><option value="ai_assisted" <?php selected( $status, 'ai_assisted' ); ?>>AI-assisted</option><option value="ai_generated" <?php selected( $status, 'ai_generated' ); ?>>AI-generated</option></select></p>
		<p><label for="kosvix_image_credit"><?php esc_html_e( 'Krediti/licenca e imazhit', 'kosvix' ); ?></label><input type="text" id="kosvix_image_credit" name="kosvix_image_credit" value="<?php echo esc_attr( get_post_meta( $post->ID, '_kosvix_image_credit', true ) ); ?>"></p>
		<p class="kosvix-admin-wide"><label for="kosvix_sources"><?php esc_html_e( 'Burimet — një për rresht: Emri | URL', 'kosvix' ); ?></label><textarea id="kosvix_sources" name="kosvix_sources" rows="5" placeholder="Policia e Kosovës | https://...\nKomuna e Prishtinës | https://..."><?php echo esc_textarea( $source_text ); ?></textarea></p>
		<p class="kosvix-admin-wide"><label for="kosvix_timeline"><?php esc_html_e( 'Kronologjia — një për rresht: Ora | Përditësimi', 'kosvix' ); ?></label><textarea id="kosvix_timeline" name="kosvix_timeline" rows="5" placeholder="10:20 | Raporti fillestar\n11:05 | Deklarata e Policisë"><?php echo esc_textarea( $timeline_text ); ?></textarea></p>
		<div class="kosvix-admin-wide kosvix-admin-checks">
			<label><input type="checkbox" name="kosvix_ai_generated" value="1" <?php checked( get_post_meta( $post->ID, '_kosvix_ai_generated', true ) ); ?>> <?php esc_html_e( 'Përmbajtje e krijuar me AI', 'kosvix' ); ?></label>
			<label><input type="checkbox" name="kosvix_breaking" value="1" <?php checked( get_post_meta( $post->ID, '_kosvix_breaking', true ) ); ?>> <?php esc_html_e( 'Lajm i fundit', 'kosvix' ); ?></label>
			<label><input type="checkbox" name="kosvix_review_required" value="1" <?php checked( get_post_meta( $post->ID, '_kosvix_review_required', true ) ); ?>> <?php esc_html_e( 'Kërkon rishikim', 'kosvix' ); ?></label>
		</div>
	</div>
	<?php
}

function kosvix_parse_pipe_lines( $raw, $type ) {
	$items = array();
	foreach ( preg_split( '/\R/', (string) $raw ) as $line ) {
		$line = trim( $line );
		if ( ! $line ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( count( $parts ) < 2 ) {
			continue;
		}
		if ( 'source' === $type ) {
			$url = esc_url_raw( $parts[1] );
			if ( $url ) {
				$items[] = array( 'name' => sanitize_text_field( $parts[0] ), 'url' => $url );
			}
		} else {
			$items[] = array( 'time' => sanitize_text_field( $parts[0] ), 'text' => sanitize_textarea_field( $parts[1] ) );
		}
	}
	return $items;
}

function kosvix_save_article_meta( $post_id ) {
	if ( ! isset( $_POST['kosvix_editorial_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kosvix_editorial_nonce'] ) ), 'kosvix_save_editorial' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$text_fields = array(
		'kosvix_subtitle'    => '_kosvix_subtitle',
		'kosvix_risk'        => '_kosvix_risk',
		'kosvix_status'      => '_kosvix_editorial_status',
		'kosvix_image_credit'=> '_kosvix_image_credit',
	);
	foreach ( $text_fields as $input => $meta ) {
		update_post_meta( $post_id, $meta, sanitize_text_field( wp_unslash( $_POST[ $input ] ?? '' ) ) );
	}
	update_post_meta( $post_id, '_kosvix_confidence', min( 100, max( 0, (float) ( $_POST['kosvix_confidence'] ?? 0 ) ) ) );
	update_post_meta( $post_id, '_kosvix_sources', kosvix_parse_pipe_lines( wp_unslash( $_POST['kosvix_sources'] ?? '' ), 'source' ) );
	update_post_meta( $post_id, '_kosvix_timeline', kosvix_parse_pipe_lines( wp_unslash( $_POST['kosvix_timeline'] ?? '' ), 'timeline' ) );
	foreach ( array( 'ai_generated', 'breaking', 'review_required' ) as $flag ) {
		update_post_meta( $post_id, '_kosvix_' . $flag, isset( $_POST[ 'kosvix_' . $flag ] ) ? '1' : '0' );
	}
}
add_action( 'save_post_post', 'kosvix_save_article_meta' );

function kosvix_render_source_meta_box( $post ) {
	wp_nonce_field( 'kosvix_save_source', 'kosvix_source_nonce' );
	$fields = array(
		'url'         => array( 'label' => 'URL', 'type' => 'url' ),
		'rss_url'     => array( 'label' => 'RSS URL', 'type' => 'url' ),
		'type'        => array( 'label' => __( 'Lloji', 'kosvix' ), 'type' => 'text' ),
		'language'    => array( 'label' => __( 'Gjuha', 'kosvix' ), 'type' => 'text' ),
		'reliability' => array( 'label' => __( 'Besueshmëria 0–100', 'kosvix' ), 'type' => 'number' ),
		'method'      => array( 'label' => __( 'Metoda (rss/html/api)', 'kosvix' ), 'type' => 'text' ),
	);
	echo '<table class="form-table"><tbody>';
	foreach ( $fields as $key => $config ) {
		$value = get_post_meta( $post->ID, '_kosvix_source_' . $key, true );
		printf( '<tr><th><label for="kosvix_source_%1$s">%2$s</label></th><td><input class="regular-text" type="%3$s" id="kosvix_source_%1$s" name="kosvix_source_%1$s" value="%4$s"></td></tr>', esc_attr( $key ), esc_html( $config['label'] ), esc_attr( $config['type'] ), esc_attr( $value ) );
	}
	printf( '<tr><th>%s</th><td><label><input type="checkbox" name="kosvix_source_active" value="1" %s> %s</label></td></tr>', esc_html__( 'Gjendja', 'kosvix' ), checked( get_post_meta( $post->ID, '_kosvix_source_active', true ), '1', false ), esc_html__( 'Aktiv', 'kosvix' ) );
	echo '</tbody></table>';
}

function kosvix_save_source_meta( $post_id ) {
	if ( ! isset( $_POST['kosvix_source_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['kosvix_source_nonce'] ) ), 'kosvix_save_source' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array( 'url', 'rss_url', 'type', 'language', 'reliability', 'method' ) as $key ) {
		$value = wp_unslash( $_POST[ 'kosvix_source_' . $key ] ?? '' );
		$value = in_array( $key, array( 'url', 'rss_url' ), true ) ? esc_url_raw( $value ) : sanitize_text_field( $value );
		update_post_meta( $post_id, '_kosvix_source_' . $key, $value );
	}
	update_post_meta( $post_id, '_kosvix_source_active', isset( $_POST['kosvix_source_active'] ) ? '1' : '0' );
}
add_action( 'save_post_kosvix_source', 'kosvix_save_source_meta' );

function kosvix_admin_post_columns( $columns ) {
	$columns['kosvix_confidence'] = __( 'Besueshmëria', 'kosvix' );
	$columns['kosvix_risk']       = __( 'Rreziku', 'kosvix' );
	$columns['kosvix_review']     = __( 'Rishikim', 'kosvix' );
	return $columns;
}
add_filter( 'manage_post_posts_columns', 'kosvix_admin_post_columns' );

function kosvix_admin_post_column_value( $column, $post_id ) {
	if ( 'kosvix_confidence' === $column ) {
		echo esc_html( (float) get_post_meta( $post_id, '_kosvix_confidence', true ) ) . '%';
	} elseif ( 'kosvix_risk' === $column ) {
		echo esc_html( ucfirst( get_post_meta( $post_id, '_kosvix_risk', true ) ?: 'low' ) );
	} elseif ( 'kosvix_review' === $column ) {
		echo get_post_meta( $post_id, '_kosvix_review_required', true ) ? '<strong style="color:#b32d2e">YES</strong>' : '—';
	}
}
add_action( 'manage_post_posts_custom_column', 'kosvix_admin_post_column_value', 10, 2 );

function kosvix_newsroom_dashboard_widget() {
	wp_add_dashboard_widget( 'kosvix_newsroom', __( 'KOSVIX Newsroom', 'kosvix' ), 'kosvix_render_dashboard_widget' );
}
add_action( 'wp_dashboard_setup', 'kosvix_newsroom_dashboard_widget' );

function kosvix_render_dashboard_widget() {
	$review_count = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'draft', 'pending' ),
			'posts_per_page' => 1,
			'meta_key'       => '_kosvix_review_required',
			'meta_value'     => '1',
		)
	);
	$today = wp_count_posts( 'post' )->publish;
	printf( '<p><strong>%1$d</strong> %2$s</p>', (int) $review_count->found_posts, esc_html__( 'artikuj presin rishikim editorial.', 'kosvix' ) );
	printf( '<p><strong>%1$d</strong> %2$s</p>', (int) $today, esc_html__( 'artikuj të publikuar gjithsej.', 'kosvix' ) );
	printf( '<p><a class="button button-primary" href="%1$s">%2$s</a> <a class="button" href="%3$s">%4$s</a></p>', esc_url( admin_url( 'edit.php?post_status=pending&post_type=post' ) ), esc_html__( 'Hap radhën', 'kosvix' ), esc_url( admin_url( 'edit.php?post_type=kosvix_source' ) ), esc_html__( 'Menaxho burimet', 'kosvix' ) );
}

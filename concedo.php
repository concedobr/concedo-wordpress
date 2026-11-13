<?php
/**
 * Plugin Name:       Concedo
 * Plugin URI:        https://www.concedo.com.br/para/wordpress
 * Description:       Cookie banner with prior blocking, Google Consent Mode v2 and consent records for the LGPD. Activate, paste the Concedo key and the banner goes live.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Concedo
 * Author URI:        https://www.concedo.com.br
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       concedo
 * Domain Path:       /languages
 *
 * O plugin faz UMA coisa: imprime o loader do Concedo como primeira linha do <head>, com a
 * chave pública, sem async e sem defer. É o mesmo snippet que o painel entrega para colar à
 * mão; a diferença é não precisar editar o tema nem depender de plugin de cabeçalho. Desde a
 * 1.2.0, com o plugin WP Consent API ativo, também repassa a ele a escolha do banner.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CONCEDO_VERSAO', '1.2.0' );
define( 'CONCEDO_OPCAO_CHAVE', 'concedo_chave_publica' );
/** O caminho versionado do loader, o mesmo de `apps/web/src/app/(dashboard)/_lib/cmp.ts`. */
define( 'CONCEDO_LOADER_URL', 'https://www.concedo.com.br/cmp/v1/loader.js' );

/**
 * A tradução que vai no zip. A do translate.wordpress.org, quando existir, fica em
 * wp-content/languages/plugins e o WordPress a prefere.
 */
function concedo_carregar_traducoes() {
	load_plugin_textdomain( 'concedo', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'concedo_carregar_traducoes' );

/**
 * A URL do loader. O filtro existe para homologação apontar para outro servidor; em
 * produção ninguém precisa dele.
 *
 * @return string
 */
function concedo_url_do_loader() {
	return (string) apply_filters( 'concedo_loader_url', CONCEDO_LOADER_URL );
}

/**
 * A chave pública salva, ou string vazia.
 *
 * @return string
 */
function concedo_chave_publica() {
	return (string) get_option( CONCEDO_OPCAO_CHAVE, '' );
}

/**
 * Valida o formato da chave: `pg_` é a do grupo, que o painel mostra em Implementação; `pk_` é
 * a do site, de antes dos grupos, e continua valendo. Chave inválida não é salva: imprimir um
 * snippet com chave errada deixaria o banner mudo sem ninguém perceber.
 *
 * @param mixed $valor O que veio do formulário.
 * @return string
 */
function concedo_sanitizar_chave( $valor ) {
	$chave = trim( (string) $valor );
	if ( '' === $chave ) {
		return '';
	}
	if ( ! preg_match( '/^p[gk]_[A-Za-z0-9_]{6,80}$/', $chave ) ) {
		add_settings_error(
			CONCEDO_OPCAO_CHAVE,
			'concedo_chave_invalida',
			__( 'This is not a Concedo key. It starts with pg_ and is in the Concedo dashboard, under "Implementação", in the "Chave do grupo" (group key) field.', 'concedo' )
		);
		return concedo_chave_publica();
	}
	return $chave;
}

/**
 * Imprime o snippet. Prioridade 0 no `wp_head`: o loader precisa entrar antes de qualquer
 * tag de analytics ou pixel que outro plugin registre no mesmo hook, senão elas disparam
 * primeiro e não sobra nada para bloquear. Pelo `wp_enqueue_script` ele sairia só na
 * prioridade 9 (`wp_print_head_scripts`), depois de quem imprime direto no `wp_head`.
 *
 * É a mesma prioridade que põe o `consent default` do loader antes do Site Kit: ele imprime o
 * próprio default no `wp_head` 1 (Consent_Mode.php) e enfileira o `gtag/js` pelo
 * `wp_enqueue_scripts`, que o núcleo imprime no `wp_head` 9 (GTag.php). O loader é síncrono,
 * então o default negado já está na dataLayer quando qualquer um dos dois chega.
 */
function concedo_imprimir_loader() {
	$chave = concedo_chave_publica();
	if ( '' === $chave ) {
		return;
	}
	wp_print_script_tag(
		array(
			'src'        => esc_url( concedo_url_do_loader() ),
			'data-chave' => $chave,
		)
	);
}
add_action( 'wp_head', 'concedo_imprimir_loader', 0 );

/**
 * WP Consent API (https://wordpress.org/plugins/wp-consent-api/): é por ela que o Site Kit e os
 * outros plugins perguntam `wp_has_consent()`. O plugin se declara compatível, diz que o
 * consentimento é opt-in e espelha a escolha do banner com `wp_set_consent()`, no navegador.
 * Sem o plugin da API ativo, nada disto roda: os filtros ninguém lê e o script, que depende do
 * `wp-consent-api`, o WordPress não imprime.
 */
add_filter( 'wp_consent_api_registered_' . plugin_basename( __FILE__ ), '__return_true' );

/**
 * Opt-in: antes da escolha, `wp_has_consent()` responde não. Só com chave salva, porque sem
 * ela não há banner e o opt-in deixaria tudo negado sem ninguém para perguntar.
 *
 * @param string $tipo O tipo que outro plugin já tenha informado.
 * @return string
 */
function concedo_tipo_de_consentimento( $tipo ) {
	return '' === concedo_chave_publica() ? $tipo : 'optin';
}
add_filter( 'wp_get_consent_type', 'concedo_tipo_de_consentimento' );

function concedo_enfileirar_wp_consent_api() {
	if ( '' === concedo_chave_publica() ) {
		return;
	}
	wp_enqueue_script( 'concedo-wp-consent-api', plugins_url( 'wp-consent-api.js', __FILE__ ), array( 'wp-consent-api' ), CONCEDO_VERSAO, true );
}
add_action( 'wp_enqueue_scripts', 'concedo_enfileirar_wp_consent_api' );

/**
 * O cookie que o próprio banner grava, para a lista de cookies da WP Consent API. No `init`
 * depois das traduções: texto traduzido antes disso gera aviso desde o WordPress 6.7.
 */
function concedo_registrar_cookies() {
	if ( ! function_exists( 'wp_add_cookie_info' ) ) {
		return;
	}
	wp_add_cookie_info(
		'concedo_consentimento',
		'Concedo',
		'functional',
		__( '180 days by default, set in the Concedo dashboard', 'concedo' ),
		__( 'Stores the choice the visitor made on the cookie banner.', 'concedo' )
	);
}
add_action( 'init', 'concedo_registrar_cookies', 11 );

/**
 * Configurações › Concedo: um campo só, a chave. O `register_setting` põe o formulário atrás
 * do nonce e da capacidade `manage_options` do options.php.
 */
function concedo_registrar_configuracoes() {
	register_setting(
		'concedo',
		CONCEDO_OPCAO_CHAVE,
		array(
			'type'              => 'string',
			'sanitize_callback' => 'concedo_sanitizar_chave',
			'default'           => '',
		)
	);
	add_settings_section( 'concedo_principal', '', '__return_false', 'concedo' );
	add_settings_field(
		CONCEDO_OPCAO_CHAVE,
		__( 'Group key', 'concedo' ),
		'concedo_campo_chave',
		'concedo',
		'concedo_principal',
		array( 'label_for' => CONCEDO_OPCAO_CHAVE )
	);
}
add_action( 'admin_init', 'concedo_registrar_configuracoes' );

function concedo_campo_chave() {
	printf(
		'<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text code" placeholder="pg_..." autocomplete="off" /><p class="description">%3$s</p>',
		esc_attr( CONCEDO_OPCAO_CHAVE ),
		esc_attr( concedo_chave_publica() ),
		esc_html__( 'In the Concedo dashboard, under "Implementação", in the "Chave do grupo" (group key) field.', 'concedo' )
	);
}

function concedo_menu() {
	add_options_page( 'Concedo', 'Concedo', 'manage_options', 'concedo', 'concedo_pagina' );
}
add_action( 'admin_menu', 'concedo_menu' );

/**
 * O cadastro do Concedo com o domínio deste site já preenchido, e a origem marcada para a
 * atribuição saber que a conta veio do plugin.
 *
 * @return string
 */
function concedo_url_de_cadastro() {
	return add_query_arg(
		array(
			'dominio'    => rawurlencode( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ),
			'utm_source' => 'wordpress',
			'utm_medium' => 'plugin',
		),
		'https://www.concedo.com.br/cadastro'
	);
}

function concedo_pagina() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$chave = concedo_chave_publica();
	?>
	<div class="wrap">
		<h1>Concedo</h1>
		<?php settings_errors( CONCEDO_OPCAO_CHAVE ); ?>
		<?php if ( '' !== $chave ) : ?>
			<p>
				<?php
				printf(
					/* translators: %s: the Concedo key saved on this site. */
					esc_html__( 'The banner is installed with the key %s. Colors, texts, categories and languages are changed in the Concedo dashboard, and the next visit to the site already sees the change.', 'concedo' ),
					'<code>' . esc_html( $chave ) . '</code>'
				);
				?>
			</p>
		<?php else : ?>
			<p><?php esc_html_e( 'Paste the Concedo key and save. The banner goes live on the next visit, with prior blocking and Consent Mode v2 on.', 'concedo' ); ?></p>
			<p>
				<?php esc_html_e( 'No Concedo account yet?', 'concedo' ); ?>
				<a class="button button-secondary" href="<?php echo esc_url( concedo_url_de_cadastro() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create free account', 'concedo' ); ?></a>
			</p>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php
			settings_fields( 'concedo' );
			do_settings_sections( 'concedo' );
			submit_button();
			?>
		</form>
		<p><?php esc_html_e( 'After saving, clear the cache of the site, of the cache plugin and of the CDN, and check the installation in the Concedo dashboard.', 'concedo' ); ?></p>
	</div>
	<?php
}

/**
 * Sem chave, o plugin ativo não faz nada: o aviso diz onde colar, em vez de deixar o site sem
 * banner em silêncio.
 */
function concedo_aviso_sem_chave() {
	if ( '' !== concedo_chave_publica() || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$tela = get_current_screen();
	if ( $tela && 'settings_page_concedo' === $tela->id ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' . wp_kses(
		sprintf(
			/* translators: %s: URL of the Settings › Concedo page. */
			__( 'Concedo: paste the key in <a href="%s">Settings › Concedo</a> for the banner to go live.', 'concedo' ),
			esc_url( admin_url( 'options-general.php?page=concedo' ) )
		),
		array( 'a' => array( 'href' => array() ) )
	) . '</p></div>';
}
add_action( 'admin_notices', 'concedo_aviso_sem_chave' );

function concedo_link_de_configuracoes( $links ) {
	array_unshift(
		$links,
		'<a href="' . esc_url( admin_url( 'options-general.php?page=concedo' ) ) . '">' . esc_html__( 'Settings', 'concedo' ) . '</a>'
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'concedo_link_de_configuracoes' );

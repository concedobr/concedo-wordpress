<?php
/**
 * Plugin Name:       Concedo – LGPD Cookie Banner (Aviso de Cookies)
 * Plugin URI:        https://www.concedo.com.br/para/wordpress
 * Description:       Cookie banner with prior blocking, Google Consent Mode v2 and consent records for the LGPD. Activate, save the group key and verify the installation.
 * Version:           1.3.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Concedo
 * Author URI:        https://www.concedo.com.br
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       concedo
 * Domain Path:       /languages
 *
 * O plugin imprime o loader do Concedo na prioridade 0 do wp_head, com a
 * chave pública, sem async e sem defer. É o mesmo snippet que o painel entrega para colar à
 * mão; a diferença é não precisar editar o tema nem depender de plugin de cabeçalho. Desde a
 * 1.2.0, com o plugin WP Consent API ativo, também repassa a ele a escolha do banner. Desde a
 * 1.3.3, o vídeo e o mapa do conteúdo saem do servidor sem `src` e esperam a escolha.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CONCEDO_VERSAO', '1.3.3' );
define( 'CONCEDO_OPCAO_CHAVE', 'concedo_chave_publica' );
/** O caminho versionado do loader, o mesmo de `apps/web/src/app/(dashboard)/_lib/cmp.ts`. */
define( 'CONCEDO_LOADER_URL', 'https://www.concedo.com.br/cmp/v1/loader.js' );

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
	// Atrasado ou juntado a outros arquivos, o loader roda depois das tags que ele segura. A primeira
	// marca é a do Rocket Loader, que só a lê antes do `src`; as outras duas, as do LiteSpeed Cache.
	$atributos = array(
		'data-cfasync'     => 'false',
		'data-no-optimize' => '1',
		'data-no-defer'    => '1',
		'src'              => esc_url( concedo_url_do_loader() ),
		'data-chave'       => $chave,
	);
	if ( ! apply_filters( 'concedo_emitir_consent_mode', true ) ) {
		$atributos['data-consent-mode'] = 'off';
	}
	wp_print_script_tag( $atributos );
}
add_action( 'wp_head', 'concedo_imprimir_loader', 0 );

/**
 * O WP Rocket não tem marca que valha para adiar, atrasar e juntar: ele pergunta por estes filtros.
 *
 * @param array $excluidos Trechos de endereço que ele não mexe.
 * @return array
 */
function concedo_fora_do_wp_rocket( $excluidos ) {
	$excluidos[] = '/cmp/v1/loader.js';
	return $excluidos;
}
add_filter( 'rocket_delay_js_exclusions', 'concedo_fora_do_wp_rocket' );
add_filter( 'rocket_exclude_defer_js', 'concedo_fora_do_wp_rocket' );
add_filter( 'rocket_minify_excluded_external_js', 'concedo_fora_do_wp_rocket' );

/**
 * O vídeo, o mapa e o post incorporado que o Concedo segura até a escolha. São os endereços da base
 * do loader feitos para `<iframe>`; `plugin-wordpress.test.ts` reprova se a base ganhar outro.
 *
 * @param string $endereco O `src` do iframe.
 * @return bool
 */
function concedo_quadro_conhecido( $endereco ) {
	$url = wp_parse_url( $endereco );
	if ( empty( $url['host'] ) ) {
		return false;
	}
	$alvo    = '.' . strtolower( $url['host'] . ( $url['path'] ?? '' ) . ( isset( $url['query'] ) ? '?' . $url['query'] : '' ) );
	$padroes = array(
		'youtube.com/embed',
		'youtube-nocookie.com',
		'player.vimeo.com',
		'google.com/maps/embed',
		'google.com/maps?',
		'facebook.com/plugins',
		'instagram.com/embed',
		'tiktok.com/embed',
		'open.spotify.com/embed',
		'w.soundcloud.com',
		'player.twitch.tv',
		'dailymotion.com',
		'wistia.com',
		'loom.com',
		'rumble.com',
		'pandavideo.com.br',
		'converteai.net',
		'vidalytics.com',
		'sproutvideo.com',
		'brightcove.net',
		'jwplayer.com',
		'kaltura.com',
	);
	foreach ( $padroes as $padrao ) {
		$posicao = strpos( $alvo, '.' . $padrao );
		// Só no host: o caminho e a query podem citar o endereço de outro site.
		if ( false !== $posicao && $posicao < strlen( $url['host'] ) ) {
			return true;
		}
	}
	return false;
}

/**
 * O mapa só abre dentro de iframe: fora dele, o Google responde com erro. O link leva ao mesmo ponto.
 *
 * @param string $endereco O `src` do iframe.
 * @return string
 */
function concedo_endereco_fora_do_quadro( $endereco ) {
	if ( preg_match( '/!2d(-?[\d.]+)!3d(-?[\d.]+)/', $endereco, $centro ) ) {
		return 'https://www.google.com/maps?q=' . $centro[2] . ',' . $centro[1];
	}
	return str_replace( 'output=embed', 'output=', $endereco );
}

/**
 * O navegador pede o `src` do `<iframe>` ao ler a página, antes de qualquer script agir: o vídeo do
 * YouTube saía até para quem tinha recusado (29/12/2026). Aqui o endereço vai em `data-concedo-src`,
 * que o loader devolve ao `src` no aceite.
 *
 * Só na página que o visitante abre: o admin, o editor, a REST, o cron e o AJAX não passam pelo
 * `template_redirect`, e o loader não está no feed nem no e-mail. No resumo automático o link
 * viraria texto solto. Antes do WordPress 6.2 não há `WP_HTML_Tag_Processor`, e nada muda.
 *
 * @param string $html O conteúdo já montado.
 * @return string
 */
function concedo_segurar_quadros( $html ) {
	if ( '' === concedo_chave_publica() || ! did_action( 'template_redirect' ) || is_feed() || doing_filter( 'get_the_excerpt' )
		|| ! class_exists( 'WP_HTML_Tag_Processor' ) || false === stripos( (string) $html, '<iframe' ) ) {
		return $html;
	}
	$tags  = new WP_HTML_Tag_Processor( $html );
	$links = array();
	while ( $tags->next_tag( 'iframe' ) ) {
		$endereco  = $tags->get_attribute( 'src' );
		$endereco  = is_string( $endereco ) ? trim( $endereco ) : '';
		$categoria = $tags->get_attribute( 'data-category' );
		if ( ! wp_parse_url( $endereco, PHP_URL_HOST ) || 'necessarios' === $categoria
			|| null !== $tags->get_attribute( 'data-concedo-permitir' ) ) {
			continue;
		}
		if ( ! in_array( $categoria, array( 'estatisticas', 'marketing', 'personalizacao' ), true ) && ! concedo_quadro_conhecido( $endereco ) ) {
			continue;
		}
		$tags->remove_attribute( 'src' );
		$tags->set_attribute( 'data-concedo-src', $endereco );
		$tags->set_attribute( 'data-concedo-link', (string) count( $links ) );
		$links[] = $endereco;
	}
	$html = $tags->get_updated_html();

	// Sem o script do Concedo (bloqueador de anúncios, rede), nada devolve o vídeo: fica o link para ele.
	foreach ( $links as $n => $endereco ) {
		$fim = stripos( $html, '</iframe', (int) strpos( $html, ' data-concedo-link="' . $n . '"' ) );
		$fim = false === $fim ? false : strpos( $html, '>', $fim );
		if ( false === $fim ) {
			continue;
		}
		$link = sprintf(
			'<a class="concedo-link" href="%1$s" target="_blank" rel="noopener">%2$s</a>',
			esc_url( concedo_endereco_fora_do_quadro( $endereco ) ),
			/* translators: %s: address of the site the content comes from, such as www.youtube.com. */
			esc_html( sprintf( __( 'Open this content on %s', 'concedo' ), wp_parse_url( $endereco, PHP_URL_HOST ) ) )
		);
		$html = substr_replace( $html, $link, $fim + 1, 0 );
	}
	return $html;
}
// Depois do núcleo (12), que só põe `loading="lazy"` no iframe que ainda tem `src`.
foreach ( array( 'the_content', 'widget_text_content', 'widget_custom_html_content', 'widget_block_content' ) as $concedo_filtro ) {
	add_filter( $concedo_filtro, 'concedo_segurar_quadros', 99 );
}

/**
 * O bloco posto no modelo do tema, como o mapa do rodapé, não passa pelo `the_content`.
 *
 * @param string $html O bloco já montado.
 * @return string
 */
function concedo_segurar_quadros_do_bloco( $html ) {
	return doing_filter( 'the_content' ) ? $html : concedo_segurar_quadros( $html );
}
add_filter( 'render_block_core/embed', 'concedo_segurar_quadros_do_bloco' );
add_filter( 'render_block_core/html', 'concedo_segurar_quadros_do_bloco' );

/**
 * O contorno e o link só aparecem enquanto o iframe espera e o loader não pôs o aviso dele. É CSS, e
 * não script, porque tem de valer justamente quando o script não roda.
 */
function concedo_estilo_do_link() {
	if ( '' === concedo_chave_publica() ) {
		return;
	}
	wp_register_style( 'concedo', false, array(), CONCEDO_VERSAO );
	wp_enqueue_style( 'concedo' );
	wp_add_inline_style(
		'concedo',
		'iframe[data-concedo-src]{outline:1px dashed}.concedo-link{display:block;position:relative;z-index:1;padding:8px 0}iframe:not([data-concedo-src])+.concedo-link,[data-concedo-aviso]+iframe+.concedo-link{display:none}'
	);
}
add_action( 'wp_enqueue_scripts', 'concedo_estilo_do_link' );

/**
 * A página guardada antes da chave continuaria sem banner, e a guardada antes de desligar, com ele.
 * Cada plugin de cache limpa pelo gancho ou pela função pública dele; o que não está instalado não faz nada.
 */
function concedo_limpar_cache() {
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook of LiteSpeed Cache.
	do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Hook of Breeze.
	foreach ( array( 'rocket_clean_domain', 'wpfc_clear_all_cache', 'wp_cache_clear_cache', 'w3tc_flush_all', 'wpo_cache_flush', 'sg_cachepress_purge_cache' ) as $limpar ) {
		if ( function_exists( $limpar ) ) {
			$limpar();
		}
	}
}
add_action( 'add_option_' . CONCEDO_OPCAO_CHAVE, 'concedo_limpar_cache' );
add_action( 'update_option_' . CONCEDO_OPCAO_CHAVE, 'concedo_limpar_cache' );
register_activation_hook( __FILE__, 'concedo_limpar_cache' );
register_deactivation_hook( __FILE__, 'concedo_limpar_cache' );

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
	if ( '' === concedo_chave_publica() || ! function_exists( 'wp_add_cookie_info' ) ) {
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
		__( 'Set in the Concedo dashboard: 180 days by default, up to 30 on the free plan', 'concedo' ),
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

/** A conexão fica restrita à nossa tela. O script também limpa retornos para sites já configurados. */
function concedo_script_de_conexao( $tela ) {
	if ( 'settings_page_concedo' !== $tela || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	wp_enqueue_script( 'concedo-conectar', plugins_url( 'conectar.js', __FILE__ ), array(), CONCEDO_VERSAO, true );
}
add_action( 'admin_enqueue_scripts', 'concedo_script_de_conexao' );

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
					esc_html__( 'Group key saved: %s. Verify the installation in the Concedo dashboard.', 'concedo' ),
					'<code>' . esc_html( $chave ) . '</code>'
				);
				?>
			</p>
			<?php
			$proximo = '/painel/grupos?wordpress=' . rawurlencode( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) . '&verificar=1';
			$verificar = add_query_arg( 'proximo', rawurlencode( $proximo ), 'https://www.concedo.com.br/entrar' );
			?>
			<p><a class="button button-primary" href="<?php echo esc_url( $verificar ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Verify installation in Concedo', 'concedo' ); ?></a></p>
			<p><?php esc_html_e( 'The banner opens only on pages that use something the visitor has to choose about, such as Google Analytics, the Meta Pixel or a YouTube video. On a site without trackers it does not appear, and that is expected.', 'concedo' ); ?></p>
		<?php else : ?>
			<div id="concedo-conexao" hidden
				data-site="<?php echo esc_url( home_url( '/' ) ); ?>"
				data-admin="<?php echo esc_url( admin_url( 'options-general.php?page=concedo' ) ); ?>">
				<div id="concedo-inicio">
					<p><?php esc_html_e( 'Connect to activate the matching group for this domain. Sign in to Concedo or create your account if asked. Remove any other installation first.', 'concedo' ); ?></p>
					<p><button type="button" class="button button-primary" id="concedo-conectar"><?php esc_html_e( 'Connect to Concedo', 'concedo' ); ?></button></p>
				</div>
				<p id="concedo-confirmar" hidden>
					<?php
					printf(
						/* translators: %s: site domain. */
						esc_html__( 'Confirm the connection to %s by clicking Save Changes below.', 'concedo' ),
						esc_html( (string) wp_parse_url( home_url(), PHP_URL_HOST ) )
					);
					?>
				</p>
				<p><button type="button" class="button button-secondary" id="concedo-manual" aria-controls="concedo-campo" aria-expanded="false"><?php esc_html_e( 'Enter the key manually', 'concedo' ); ?></button></p>
			</div>
			<p id="concedo-retorno-invalido" role="status" hidden><?php esc_html_e( 'The connection could not be confirmed. Start again in this tab or enter the group key manually.', 'concedo' ); ?></p>
			<div id="concedo-cadastro">
			<p>
				<?php esc_html_e( 'No Concedo account yet?', 'concedo' ); ?>
				<a class="button button-secondary" id="concedo-criar-conta" href="<?php echo esc_url( concedo_url_de_cadastro() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Create free account', 'concedo' ); ?></a>
			</p>
			</div>
		<?php endif; ?>
		<form method="post" action="options.php" id="concedo-formulario">
			<?php settings_fields( 'concedo' ); ?>
			<div id="concedo-campo">
				<?php if ( '' === $chave ) : ?>
					<p><?php esc_html_e( 'Paste the group key from the Concedo dashboard. Save it and verify the installation.', 'concedo' ); ?></p>
				<?php endif; ?>
				<?php do_settings_sections( 'concedo' ); ?>
			</div>
			<?php submit_button(); ?>
		</form>
		<p><?php esc_html_e( 'On saving, the plugin clears the page cache of LiteSpeed Cache, WP Rocket, WP Fastest Cache, WP Super Cache, W3 Total Cache, WP-Optimize, Speed Optimizer and Breeze. If you use another cache or a CDN, clear it yourself.', 'concedo' ); ?></p>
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
			__( 'Concedo: connect your site in <a href="%s">Settings › Concedo</a> and verify the installation.', 'concedo' ),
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

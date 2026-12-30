/**
 * Espelha a escolha do banner do Concedo na WP Consent API. O WordPress só imprime este arquivo
 * com o plugin da API ativo, depois do script dela.
 */
( function () {
	// Categoria da WP Consent API -> categoria do Concedo. As mesmas finalidades do Consent Mode
	// do loader: functional cobre functionality_storage e security_storage, preferences cobre
	// personalization_storage. Não há estatística anônima à parte no banner, então ela segue
	// Estatísticas.
	var MAPA = {
		functional: 'necessarios',
		preferences: 'personalizacao',
		statistics: 'estatisticas',
		'statistics-anonymous': 'estatisticas',
		marketing: 'marketing'
	};

	function espelhar( decisao ) {
		if ( ! decisao || typeof window.wp_set_consent !== 'function' ) {
			return;
		}
		for ( var categoria in MAPA ) {
			window.wp_set_consent( categoria, decisao[ MAPA[ categoria ] ] ? 'allow' : 'deny' );
		}
	}

	// A escolha de agora e a restaurada de quem volta, se o loader ainda não a anunciou.
	document.addEventListener( 'concedo:consentimento', function ( evento ) {
		espelhar( evento.detail && evento.detail.decisao );
	} );
	// Os cookies da WP Consent API têm prazo próprio. Ao renovar a política, o
	// Concedo volta a perguntar sem anunciar uma decisão. Suspender apenas os
	// "allow" antigos, sem criar cookies na primeira visita. Se a configuração
	// ainda estiver em trânsito, o evento acima restaura a escolha validada.
	var atual = window.concedo && typeof window.concedo.consentimento === 'function' && window.concedo.consentimento();
	if ( atual ) {
		espelhar( atual );
	} else if ( typeof window.wp_has_consent === 'function' && typeof window.wp_set_consent === 'function' ) {
		Object.keys( MAPA ).forEach( function ( categoria ) {
			if ( window.wp_has_consent( categoria ) ) {
				window.wp_set_consent( categoria, 'deny' );
			}
		} );
	}
} )();

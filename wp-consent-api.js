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
	// A de quem voltou e o loader já anunciou antes de este arquivo carregar.
	espelhar( window.concedo && window.concedo.consentimento() );
} )();

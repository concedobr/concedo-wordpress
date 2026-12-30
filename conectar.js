/**
 * A autorização começa no botão do administrador. A gravação usa o formulário
 * de opções do WordPress. Só a solicitação iniciada nesta aba pode salvar.
 */
( function () {
	'use strict';

	var local = window.location;
	var caminho = '/wp-admin/options-general.php?page=concedo';
	var intencao = 'concedo.conectar';
	var retorno = local.hash.indexOf( '#concedo=' ) === 0;
	var chave = retorno && /^#concedo=(pg_[a-f0-9]{32})(?:&ativar=([a-f0-9]{32}))?$/.exec( local.hash );
	var painel = document.getElementById( 'concedo-conexao' );
	var campo = document.getElementById( 'concedo_chave_publica' );
	var aviso = document.getElementById( 'concedo-retorno-invalido' );
	var pendente;

	// Mesmo um retorno inválido ou para um site que já possui chave perde o fragmento.
	if ( retorno ) {
		window.history.replaceState( window.history.state, '', local.pathname + local.search );
	}
	try {
		var salva = window.sessionStorage.getItem( intencao );
		window.sessionStorage.removeItem( intencao );
		pendente = salva && JSON.parse( salva );
	} catch {
		if ( aviso && retorno ) {
			aviso.hidden = false;
		}
		return;
	}
	if ( ! painel || ! campo || campo.value ) {
		return;
	}

	var host = local.hostname;
	if ( local.protocol !== 'https:' || local.port ||
		! /^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/.test( host ) ||
		/\.(?:local|localhost|invalid|test|example)$/.test( host ) ||
		local.pathname + local.search !== caminho ||
		painel.dataset.site !== local.origin + '/' ||
		painel.dataset.admin !== local.origin + caminho ) {
		return;
	}

	var formulario = document.getElementById( 'concedo-formulario' );
	var area = document.getElementById( 'concedo-campo' );
	var manual = document.getElementById( 'concedo-manual' );
	var conectar = document.getElementById( 'concedo-conectar' );
	var idade = pendente && Date.now() - pendente.quando;
	var confirmar = !! ( chave && pendente && pendente.caminho === caminho &&
		typeof pendente.quando === 'number' && idade >= 0 && idade < 15 * 60 * 1000 );

	painel.hidden = false;
	document.getElementById( 'concedo-inicio' ).hidden = confirmar;
	document.getElementById( 'concedo-cadastro' ).hidden = confirmar;
	document.getElementById( 'concedo-confirmar' ).hidden = ! confirmar;
	aviso.hidden = ! retorno || confirmar;
	area.hidden = true;
	formulario.hidden = ! confirmar;
	if ( confirmar ) {
		campo.value = chave[1];
		if ( chave[2] && pendente.id === chave[2] && formulario.requestSubmit &&
			formulario.querySelector( 'input[name="_wpnonce"]' ) ) {
			formulario.requestSubmit();
		}
	}

	function usarManual() {
		formulario.hidden = false;
		area.hidden = false;
		manual.setAttribute( 'aria-expanded', 'true' );
		manual.hidden = true;
		document.getElementById( 'concedo-confirmar' ).hidden = true;
		campo.focus();
	}
	manual.addEventListener( 'click', usarManual );

	/** Guarda o pedido nesta aba e abre o Concedo. Sem onde guardar, responde falso e não sai da tela. */
	function pedir( endereco ) {
		var destino = '/painel/grupos?wordpress=' + encodeURIComponent( host );
		var pedido = { caminho: caminho, quando: Date.now() };
		if ( window.crypto && window.crypto.getRandomValues && formulario.requestSubmit && formulario.querySelector( 'input[name="_wpnonce"]' ) ) {
			var bytes = window.crypto.getRandomValues( new Uint8Array( 16 ) );
			pedido.id = Array.from( bytes, function ( b ) {
				return ( '0' + b.toString( 16 ) ).slice( -2 );
			} ).join( '' );
			destino += '&ativar=' + pedido.id;
		}
		try {
			window.sessionStorage.setItem( intencao, JSON.stringify( pedido ) );
		} catch {
			return false;
		}
		local.assign( 'https://www.concedo.com.br' + endereco + '?utm_source=wordpress&utm_medium=plugin&proximo=' + encodeURIComponent( destino ) );
		return true;
	}
	conectar.addEventListener( 'click', function () {
		if ( ! pedir( '/entrar' ) ) {
			aviso.hidden = false;
			usarManual();
		}
	} );
	// Sem JavaScript ou sem onde guardar o pedido, vale o endereço do link, em aba nova.
	document.getElementById( 'concedo-criar-conta' ).addEventListener( 'click', function ( evento ) {
		if ( pedir( '/cadastro' ) ) {
			evento.preventDefault();
		}
	} );
} )();

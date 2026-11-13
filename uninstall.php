<?php
/**
 * Desinstalar apaga a chave: o plugin não deixa nada no banco. O registro de consentimento
 * mora no Concedo, não no WordPress, e continua lá.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'concedo_chave_publica' );

<?php
// Проверка порционного режима: прогон с дедлайном 40 с на порцию, как у кнопки в админке.
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admins[0] );
$st = lai_mig_20261224_state();
$n = 0; $t0 = microtime( true );
while ( 'done' !== $st['phase'] && $n < 200 ) {
	$a = microtime( true );
	lai_mig_20261224_step( $st, microtime( true ) + 40 );
	$st = maybe_unserialize( maybe_serialize( $st ) ); // как через update_option
	$n++;
	printf( "chunk %d: %.0fs, i=%d/%d fi=%d/%d done=%d/%d\n", $n, microtime( true ) - $a, $st['i'], count( $st['q'] ), $st['fi'], count( $st['todo'] ), $st['done'], $st['total'] );
}
printf( "total %.0fs, %d chunks\n", microtime( true ) - $t0, $n );
update_option( 'lai_mig_20261224', array( 'log' => $st['log'], 'time' => current_time( 'mysql' ), 'v' => lai_mig_20261224_ver() ), false );
foreach ( $st['log'] as $l ) if ( preg_match( '#ERROR|SKIP|skipped|→ EN|menu#', $l ) ) echo $l, "\n";

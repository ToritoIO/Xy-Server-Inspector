<?php
/**
 * Removes what Xy Server Inspector stored: the findings each user hid.
 *
 * @package Server_Inspector
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_metadata( 'user', 0, 'srvi_hidden_findings', '', true );

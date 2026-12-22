<?php
// Standalone unit checks, no WordPress installation required. Run only via CLI.
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH', __DIR__);
require __DIR__.'/../includes/core.php';
function check($test,$label){if(!$test){fwrite(STDERR,"FAIL: $label\n");exit(1);}echo "PASS: $label\n";}
check(sag_denied_ip('192.0.2.1',"192.0.2.10\n192.0.2.1"),'exact IPv4');
check(!sag_denied_ip('192.0.2.2','192.0.2.1'),'unlisted IPv4');
check(sag_denied_ip('2001:db8::1','2001:0db8:0:0:0:0:0:1'),'normalized IPv6');
check(!sag_denied_ip('','192.0.2.1'),'invalid remote address');
$d=sag_defaults();
check(!$d['analytics'] && !$d['session_guard'] && !$d['managed'] && $d['consent_required'],'privacy-conscious defaults');
check($d['mode']==='off' && !$d['google_enabled'],'recovery disabled until configured');

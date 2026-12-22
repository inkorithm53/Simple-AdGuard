<?php
if (!defined('ABSPATH')) exit;

function sag_defaults() {
    return array(
        'enabled'=>1, 'mode'=>'off', 'title'=>'Please consider allowing ads',
        'message'=>'Advertising helps keep our content free. Please allow ads on this website, then refresh the page.',
        'donation'=>'', 'color'=>'#2859a6', 'google_enabled'=>0, 'google_tag'=>'',
        'analytics'=>0, 'retention'=>30, 'session_guard'=>0, 'refresh_limit'=>5,
        'view_limit'=>20, 'bot_guard'=>1, 'admin_exclude'=>1, 'ips'=>'',
        'exclude_ids'=>'', 'exclude_categories'=>'', 'publisher'=>'', 'managed'=>0,
        'consent_required'=>1, 'audit'=>1, 'min_gap'=>32, 'delete_data'=>0
    );
}
function sag_settings() {
    $s=wp_parse_args(get_option('sag_settings', array()), sag_defaults());
    // Preserve settings, but retire compulsory local modals to avoid locking out false positives.
    if ($s['mode']==='restrict') $s['mode']='soft';
    return $s;
}
function sag_table() {
    global $wpdb;
    return $wpdb->prefix . 'sag_daily';
}
function sag_install_site() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = sag_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        day date NOT NULL,
        checked bigint unsigned NOT NULL DEFAULT 0,
        blocked bigint unsigned NOT NULL DEFAULT 0,
        recovered bigint unsigned NOT NULL DEFAULT 0,
        unknown_state bigint unsigned NOT NULL DEFAULT 0,
        risk bigint unsigned NOT NULL DEFAULT 0,
        refresh_risk bigint unsigned NOT NULL DEFAULT 0,
        suppressed bigint unsigned NOT NULL DEFAULT 0,
        PRIMARY KEY  (day)
    ) $charset;");
    add_option('sag_settings', sag_defaults(), '', false);
    if (!wp_next_scheduled('sag_daily_cleanup')) wp_schedule_event(time()+3600, 'daily', 'sag_daily_cleanup');
}
function sag_each_site($callback) {
    if (!is_multisite()) { call_user_func($callback); return; }
    $offset=0;
    do {
        $ids=get_sites(array('fields'=>'ids','number'=>100,'offset'=>$offset,'orderby'=>'id','order'=>'ASC'));
        foreach ($ids as $id) {
            switch_to_blog($id);
            try { call_user_func($callback); } finally { restore_current_blog(); }
        }
        $offset+=100;
    } while (count($ids)===100);
}
function sag_activate($network=false) {
    if ($network && is_multisite()) sag_each_site('sag_install_site'); else sag_install_site();
}
function sag_deactivate($network=false) {
    $clear=function(){ wp_clear_scheduled_hook('sag_daily_cleanup'); };
    if ($network && is_multisite()) sag_each_site($clear); else $clear();
}
function sag_new_site($site) {
    if (!is_multisite()) return;
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    if (!is_plugin_active_for_network(plugin_basename(SAG_FILE))) return;
    switch_to_blog($site->blog_id);
    try { sag_install_site(); } finally { restore_current_blog(); }
}
function sag_cleanup() {
    global $wpdb;
    $s=sag_settings();
    $cutoff=gmdate('Y-m-d',time()-max(1,(int)$s['retention'])*DAY_IN_SECONDS);
    $wpdb->query($wpdb->prepare('DELETE FROM '.sag_table().' WHERE day < %s',$cutoff));
}
function sag_excluded($s) {
    if (is_admin() || is_feed() || is_preview() || is_404() || is_search()) return true;
    $ids=array_filter(array_map('absint',explode(',', $s['exclude_ids'])));
    $cats=array_filter(array_map('absint',explode(',', $s['exclude_categories'])));
    return (is_singular() && in_array(get_queried_object_id(),$ids,true)) ||
        ($cats && ((is_single() && has_category($cats)) || is_category($cats)));
}
function sag_enqueue() {
    $s=sag_settings();
    if (!$s['enabled'] || sag_excluded($s)) return;
    wp_enqueue_style('sag-public',plugins_url('assets/public.css',SAG_FILE),array(),SAG_VERSION);
    wp_enqueue_script('sag-engine',plugins_url('assets/engine.js',SAG_FILE),array(),SAG_VERSION,true);
    wp_enqueue_script('sag-public',plugins_url('assets/public.js',SAG_FILE),array('sag-engine'),SAG_VERSION,true);
    wp_localize_script('sag-public','SAG_CONFIG',array(
        'endpoint'=>admin_url('admin-ajax.php','relative'),
        'mode'=>$s['google_enabled']?'off':$s['mode'], 'title'=>$s['title'],'message'=>$s['message'],
        'donation'=>$s['donation'],'color'=>$s['color'],'analytics'=>(bool)$s['analytics'],
        'sessionGuard'=>(bool)$s['session_guard'],'refreshLimit'=>(int)$s['refresh_limit'],
        'viewLimit'=>(int)$s['view_limit'],'managed'=>(bool)$s['managed'],
        'consentRequired'=>(bool)$s['consent_required'],'adminHint'=>(bool)current_user_can('manage_options'),'auditHint'=>(bool)($s['audit'] && current_user_can('manage_options')),'minGap'=>(int)$s['min_gap']
    ));
}
// Observe failures of existing Google ad loader scripts only. No ad or test network request.
function sag_watch_loader() {
    $s=sag_settings();
    if (!$s['enabled'] || sag_excluded($s) || ($s['mode']==='off' && !$s['analytics'] && !$s['managed'] && !current_user_can('manage_options'))) return;
    echo '<script>window.SAGLoaderFailures=0;window.addEventListener("error",function(e){var t=e.target;if(t&&t.tagName==="SCRIPT"&&/^https:\/\/pagead2\.googlesyndication\.com\/pagead\/js\/adsbygoogle\.js(?:\?|$)/.test(t.src)){window.SAGLoaderFailures++;}},true);</script>';
}
// A normal, non-blocking support note is meaningful to all readers, even without JS.
function sag_support_notice() {
    $s=sag_settings();
    if (!$s['enabled'] || sag_excluded($s) || current_user_can('manage_options') || (!$s['google_enabled'] && $s['mode']==='off')) return;
    echo '<aside class="sag-support" aria-label="Support this website"><p>Advertising helps keep our content free. If you use an ad blocker, please consider allowing ads on this site.';
    if ($s['donation']) echo ' <a href="'.esc_url($s['donation']).'" rel="noopener noreferrer">Support us with a donation</a>.';
    echo '</p></aside>';
}
function sag_google_tag() {
    $s=sag_settings();
    if (!$s['enabled'] || !$s['google_enabled'] || sag_excluded($s) || ($s['admin_exclude'] && current_user_can('manage_options'))) return;
    // Trusted code saved only by users with unfiltered_html through a nonce-protected admin form.
    echo "\n" . $s['google_tag'] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
function sag_shortcode($atts) {
    $s=sag_settings();
    if (!$s['enabled'] || !$s['managed'] || sag_excluded($s) || !preg_match('/^ca-pub-[0-9]{16}$/D',$s['publisher'])) return '';
    $a=shortcode_atts(array('slot'=>'','height'=>'280','mobile_height'=>'250','format'=>'auto'),$atts);
    if (!preg_match('/^[0-9]{1,20}$/D',(string)$a['slot'])) return '';
    $h=max(80,min(1200,absint($a['height'])));
    $m=max(80,min(1200,absint($a['mobile_height'])));
    $f=in_array($a['format'],array('auto','rectangle','horizontal','vertical'),true)?$a['format']:'auto';
    return sprintf('<div class="sag-slot" style="--sag-height:%dpx;--sag-mobile-height:%dpx" data-sag-slot="%s" data-sag-format="%s"></div>',$h,$m,esc_attr($a['slot']),esc_attr($f));
}
function sag_remote_ip() {
    $ip=isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    return filter_var($ip,FILTER_VALIDATE_IP)?$ip:'';
}
function sag_denied_ip($ip,$list) {
    if (!$ip) return false;
    $packed=inet_pton($ip);
    foreach (preg_split('/[\s,]+/',trim($list),-1,PREG_SPLIT_NO_EMPTY) as $entry) {
        if (filter_var($entry,FILTER_VALIDATE_IP) && inet_pton($entry)===$packed) return true;
    }
    return false;
}
function sag_same_origin() {
    // Browser requests cannot forge Sec-Fetch-Site. Reject cross-site submissions.
    $fetch=isset($_SERVER['HTTP_SEC_FETCH_SITE'])?$_SERVER['HTTP_SEC_FETCH_SITE']:'';
    if ($fetch && $fetch!=='same-origin') return false;
    if (empty($_SERVER['HTTP_ORIGIN'])) return $fetch==='same-origin';
    $origin=untrailingslashit((string)$_SERVER['HTTP_ORIGIN']);
    $parts=wp_parse_url(home_url());
    $expected=$parts['scheme'].'://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'');
    return strtolower($origin)===strtolower($expected);
}
function sag_gate() {
    nocache_headers();
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || !sag_same_origin()) wp_send_json_error(array('reason'=>'origin'),403);
    $s=sag_settings();
    if (!$s['enabled']) wp_send_json_success(array('allow'=>false,'audit'=>false));
    $admin=current_user_can('manage_options');
    $ip=sag_remote_ip();
    $ua=substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,512);
    $bot=$s['bot_guard'] && (!$ua || preg_match('/bot\b|crawler|spider|headless|curl\/|wget\/|python-requests/i',$ua));
    $denied=sag_denied_ip($ip,$s['ips']);
    $risk=isset($_POST['risk']) && is_string($_POST['risk']) ? sanitize_key(wp_unslash($_POST['risk'])) : '';
    $risk=$s['session_guard'] && in_array($risk,array('refresh','volume','cooldown'),true)?$risk:'';
    $state=isset($_POST['state']) && is_string($_POST['state']) ? sanitize_key(wp_unslash($_POST['state'])):'unknown';
    if (!in_array($state,array('blocked','clear','unknown'),true)) $state='unknown';
    $recovered=$state==='clear' && isset($_POST['recovered']) && $_POST['recovered']==='1';
    $has_slot=isset($_POST['slot']) && $_POST['slot']==='1';
    $allow=$s['managed'] && $has_slot && !$bot && !$denied && !$risk && $state==='clear' && !($admin && $s['admin_exclude']) && preg_match('/^ca-pub-[0-9]{16}$/D',$s['publisher']);
    // Optional analytics only; anonymous event counts are estimates, not Google click/impression data.
    // Short-lived keyed IP counter limits report flooding; raw IP is never persisted.
    if ($s['analytics'] && !$admin) {
        $can_count=true;
        if ($ip) {
            $key='sag_rl_'.substr(hash_hmac('sha256',$ip.'|'.floor(time()/60),wp_salt('nonce')),0,32);
            $count=(int)get_transient($key);
            $can_count=$count<60;
            if ($can_count) set_transient($key,$count+1,120);
        }
        if ($can_count) {
            global $wpdb;
            $t=sag_table();
            $wpdb->query($wpdb->prepare("INSERT INTO $t (day,checked,blocked,recovered,unknown_state,risk,refresh_risk,suppressed)
              VALUES (%s,1,%d,%d,%d,%d,%d,%d)
              ON DUPLICATE KEY UPDATE checked=checked+1,blocked=blocked+VALUES(blocked),recovered=recovered+VALUES(recovered),
              unknown_state=unknown_state+VALUES(unknown_state),risk=risk+VALUES(risk),refresh_risk=refresh_risk+VALUES(refresh_risk),suppressed=suppressed+VALUES(suppressed)",
              gmdate('Y-m-d'),(int)($state==='blocked'),(int)$recovered,(int)($state==='unknown'),
              (int)(bool)($risk||$bot||$denied),(int)($risk==='refresh'),(int)($has_slot&&!$allow)));
        }
    }
    wp_send_json_success(array('allow'=>(bool)$allow,'publisher'=>$allow?$s['publisher']:'','audit'=>(bool)($admin&&$s['audit']),'admin'=>$admin));
}

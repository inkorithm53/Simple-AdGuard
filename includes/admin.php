<?php
if (!defined('ABSPATH')) exit;
add_action('admin_menu',function(){ add_options_page('Simple AdGuard','Simple AdGuard','manage_options','simple-adguard','sag_admin'); });
add_action('admin_post_sag_save','sag_save');
add_action('admin_post_sag_export','sag_export');
add_action('admin_post_sag_import','sag_import');
add_action('admin_post_sag_csv','sag_csv');
add_action('admin_post_sag_reset','sag_reset');

function sag_auth($action) {
    if (!current_user_can('manage_options')) wp_die('Permission denied.', '', array('response'=>403));
    check_admin_referer($action);
}
function sag_clean_settings($input,$old,$import=false) {
    $d=sag_defaults(); $out=$old;
    foreach (array('enabled','google_enabled','analytics','session_guard','bot_guard','admin_exclude','managed','consent_required','audit','delete_data') as $k) {
        if (!$import || array_key_exists($k,$input)) $out[$k]=!empty($input[$k])?1:0;
    }
    foreach (array('title','message','donation','color','mode','publisher','exclude_ids','exclude_categories','ips','retention','refresh_limit','view_limit','min_gap') as $k) {
        if (!isset($input[$k]) || !is_scalar($input[$k])) continue;
        $v=(string)$input[$k];
        switch($k) {
            case 'title': $out[$k]=sanitize_text_field(substr($v,0,300)); break;
            case 'message': $out[$k]=sanitize_textarea_field(substr($v,0,2000)); break;
            case 'donation': $out[$k]=esc_url_raw($v,array('https','http')); break;
            case 'color': $out[$k]=sanitize_hex_color($v)?:$d[$k]; break;
            case 'mode': $out[$k]=($v==='restrict')?'soft':(in_array($v,array('off','soft','donation'),true)?$v:'off'); break;
            case 'publisher': $out[$k]=preg_match('/^ca-pub-[0-9]{16}$/D',$v)?$v:''; break;
            case 'exclude_ids': case 'exclude_categories':
                $out[$k]=implode(',',array_unique(array_filter(array_map('absint',preg_split('/[\s,]+/',substr($v,0,5000)))))); break;
            case 'ips':
                if (!$import) $out[$k]=implode("\n",array_unique(array_filter(preg_split('/[\s,]+/',substr($v,0,10000)),function($ip){return filter_var($ip,FILTER_VALIDATE_IP)!==false;})));
                break;
            case 'retention': $out[$k]=max(1,min(365,(int)$v)); break;
            case 'refresh_limit': $out[$k]=max(3,min(30,(int)$v)); break;
            case 'view_limit': $out[$k]=max(5,min(100,(int)$v)); break;
            case 'min_gap': $out[$k]=max(8,min(150,(int)$v)); break;
        }
    }
    // Never transfer executable Google code through an import. Site-specific tags are entered deliberately.
    if (!$import && current_user_can('unfiltered_html') && isset($input['google_tag']) && is_string($input['google_tag'])) {
        $out['google_tag']=substr($input['google_tag'],0,50000);
    }
    if (!current_user_can('unfiltered_html') || $import) $out['google_enabled']=$old['google_enabled'];
    if (!$import && isset($input['recovery_method']) && is_string($input['recovery_method'])) {
        $method=$input['recovery_method'];
        if ($method==='google' && current_user_can('unfiltered_html')) {
            $out['google_enabled']=$out['google_tag']?1:0;
            $out['mode']=$out['google_enabled']?'off':'soft';
        } elseif (in_array($method,array('off','soft'),true)) {
            if (current_user_can('unfiltered_html')) $out['google_enabled']=0;
            $out['mode']=$method;
        }
    }
    if (!$out['google_tag']) $out['google_enabled']=0;
    return array_intersect_key($out,$d);
}
function sag_redirect($message) {
    wp_safe_redirect(add_query_arg('sag_notice',$message,admin_url('options-general.php?page=simple-adguard'))); exit;
}
function sag_save() {
    sag_auth('sag_save');
    $raw=isset($_POST['sag'])&&is_array($_POST['sag'])?wp_unslash($_POST['sag']):array();
    update_option('sag_settings',sag_clean_settings($raw,sag_settings()),false);
    sag_cleanup();
    sag_redirect(isset($raw['recovery_method']) && $raw['recovery_method']==='google' && !sag_settings()['google_enabled']?'missing_tag':'saved');
}
function sag_export() {
    sag_auth('sag_export');
    $data=sag_settings(); unset($data['google_tag'],$data['ips'],$data['google_enabled']);
    nocache_headers(); header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="simple-adguard-settings.json"');
    echo wp_json_encode(array('schema'=>1,'settings'=>$data),JSON_PRETTY_PRINT); exit;
}
function sag_import() {
    sag_auth('sag_import');
    $f=$_FILES['settings_file']??null;
    if (!$f || $f['error']!==UPLOAD_ERR_OK || $f['size']>65536 || !is_uploaded_file($f['tmp_name'])) sag_redirect('invalid');
    $data=json_decode(file_get_contents($f['tmp_name']),true);
    if (!is_array($data) || ($data['schema']??null)!==1 || !is_array($data['settings']??null)) sag_redirect('invalid');
    update_option('sag_settings',sag_clean_settings($data['settings'],sag_settings(),true),false);
    sag_cleanup();
    sag_redirect('imported');
}
function sag_rows($days=30) {
    global $wpdb;
    return $wpdb->get_results($wpdb->prepare('SELECT * FROM '.sag_table().' WHERE day >= %s ORDER BY day DESC',gmdate('Y-m-d',time()-($days-1)*DAY_IN_SECONDS)),ARRAY_A)?:array();
}
function sag_csv() {
    sag_auth('sag_csv'); nocache_headers();
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="simple-adguard-analytics.csv"');
    $out=fopen('php://output','w');
    fputcsv($out,array('day','checked','blocked','recovered','unknown_state','risk','refresh_risk','suppressed'));
    foreach (sag_rows(365) as $r) fputcsv($out,array($r['day'],(int)$r['checked'],(int)$r['blocked'],(int)$r['recovered'],(int)$r['unknown_state'],(int)$r['risk'],(int)$r['refresh_risk'],(int)$r['suppressed']));
    fclose($out); exit;
}
function sag_reset() {
    sag_auth('sag_reset');
    global $wpdb;
    $wpdb->query('DELETE FROM '.sag_table());
    sag_redirect('reset');
}
function sag_field($s,$key,$label,$type='text',$description='') {
    $name='sag['.$key.']';
    echo '<tr><th scope="row"><label for="sag-'.esc_attr($key).'">'.esc_html($label).'</label></th><td>';
    if ($type==='checkbox') {
        printf('<input type="checkbox" id="sag-%s" name="%s" value="1" %s>',esc_attr($key),esc_attr($name),checked($s[$key],1,false));
    } elseif ($type==='textarea') {
        printf('<textarea class="large-text code" rows="4" id="sag-%s" name="%s">%s</textarea>',esc_attr($key),esc_attr($name),esc_textarea($s[$key]));
    } elseif ($type==='mode') {
        printf('<select id="sag-%s" name="%s">',esc_attr($key),esc_attr($name));
        foreach(array('off'=>'Off','soft'=>'Dismissible notice','restrict'=>'Content prompt (requires reload)','donation'=>'Notice with donation option') as $v=>$l) printf('<option value="%s" %s>%s</option>',esc_attr($v),selected($s[$key],$v,false),esc_html($l));
        echo '</select>';
    } else {
        printf('<input class="regular-text" type="%s" id="sag-%s" name="%s" value="%s">',esc_attr($type),esc_attr($key),esc_attr($name),esc_attr($s[$key]));
    }
    if ($description) echo '<p class="description">'.esc_html($description).'</p>';
    echo '</td></tr>';
}
function sag_form_start($action,$extra='') {
    printf('<form method="post" action="%s" %s><input type="hidden" name="action" value="%s">',esc_url(admin_url('admin-post.php')),$extra,esc_attr($action));
    wp_nonce_field($action);
}
function sag_admin() {
    if (!current_user_can('manage_options')) return;
    $s=sag_settings(); $rows=sag_rows();
    $total=array_fill_keys(array('checked','blocked','recovered','unknown_state','risk','refresh_risk','suppressed'),0);
    foreach ($rows as $r) foreach ($total as $k=>$v) $total[$k]+=(int)$r[$k];
    $known=$total['checked']-$total['unknown_state'];
    ?>
    <div class="wrap">
    <h1>Simple AdGuard <small>v<?php echo esc_html(SAG_VERSION); ?></small></h1>
    <p>Ad blocker recovery and guardrails for plugin-managed manual placements.</p>
    <?php if (isset($_GET['sag_notice']) && is_string($_GET['sag_notice'])) {
        $notices=array('saved'=>'Settings saved. Clear relevant page and CDN caches.','imported'=>'Settings imported. Review publisher and site-specific settings; clear caches.','invalid'=>'Invalid settings file.','reset'=>'Analytics deleted.','missing_tag'=>'Google recovery requires your official tag. Local support notice enabled instead. Paste your Google tag and select Google recovery again.');
        $key=sanitize_key(wp_unslash($_GET['sag_notice']));
        if(isset($notices[$key])) echo '<div class="notice notice-'.($key==='invalid'?'error':($key==='missing_tag'?'warning':'success')).'"><p>'.esc_html($notices[$key]).'</p></div>';
    } ?>
    <h2>Quick setup</h2>
    <p>For existing AdSense Auto Ads, choose Google recovery and leave managed shortcode ads disabled. No publisher ID or consent integration is needed for recovery-only use.</p>
    <?php sag_form_start('sag_save'); ?>
    <table class="form-table"><?php
    sag_field($s,'enabled','Enable plugin','checkbox');
    $method=$s['google_enabled']?'google':($s['mode']==='off'?'off':'soft');
    ?>
    <tr><th scope="row"><label for="sag-recovery">Recovery method</label></th><td>
      <select id="sag-recovery" name="sag[recovery_method]">
        <option value="soft" <?php selected($method,'soft'); ?>>Local recovery popup</option>
        <?php if(current_user_can('unfiltered_html') || $s['google_enabled']): ?><option value="google" <?php selected($method,'google'); ?>>Google recovery (recommended)</option><?php endif; ?>
        <option value="off" <?php selected($method,'off'); ?>>Off</option>
      </select>
      <p class="description">One recovery method at a time. Local recovery opens a dismissible popup when blocking signals are detected. The footer support note is visible even without JavaScript. No ad blocker bypass.</p>
    </td></tr>
    <?php
    if (current_user_can('unfiltered_html')) {
        sag_field($s,'google_tag','Google recovery + error protection code','textarea','AdSense → Privacy & messaging → Ad blocking recovery → Tagging. Paste both official snippets here when choosing Google recovery, publish the message in AdSense, and remove any duplicate tag elsewhere. Only paste code from your own account.');
    } else echo '<tr><td colspan="2">Google executable tags can only be edited by a trusted administrator with unfiltered_html.</td></tr>';
    if ($s['google_enabled']) echo '<tr><td colspan="2"><strong>Google tag output is enabled.</strong> Verify that the message is published in AdSense and use an incognito window to test. This does not verify the code.</td></tr>';
    sag_field($s,'donation','Donation URL (optional)','url','Shown in the local notice and normal footer support note.');
    sag_field($s,'analytics','Enable aggregate analytics','checkbox','Optional. Turn on only after reviewing privacy and consent requirements.');
    ?></table>
    <details style="margin:16px 0;padding:12px;border:1px solid #dcdcde;background:white"><summary><strong>Advanced settings (leave unchanged unless needed)</strong></summary>
    <h3>Message appearance</h3><table class="form-table"><?php
    sag_field($s,'title','Message heading');
    sag_field($s,'message','Message text','textarea');
    sag_field($s,'color','Accent color','color');
    ?></table><h3>Optional managed manual ads</h3><p>Protection applies only to shortcode ads, not existing Auto Ads. Leave this disabled unless you are replacing manual placements.</p><table class="form-table"><?php
    sag_field($s,'managed','Enable managed shortcode ads','checkbox','Does not control Auto Ads or other plugins. Create a manual responsive display ad unit in AdSense.');
    sag_field($s,'publisher','AdSense publisher ID','text','Format: ca-pub- followed by 16 digits.');
    sag_field($s,'consent_required','Wait for your consent integration','checkbox','Default on. Your CMP must call window.SimpleAdGuard.grantConsent() only when ad loading is permitted; see README.');
    sag_field($s,'session_guard','Session risk guard','checkbox','Uses sessionStorage in this tab for refresh and page-volume heuristics and a five-minute cooldown.');
    sag_field($s,'refresh_limit','Same URL load threshold / 60 seconds','number');
    sag_field($s,'view_limit','Page load threshold / 60 seconds','number');
    sag_field($s,'bot_guard','Basic bot user-agent filtering','checkbox');
    sag_field($s,'admin_exclude','Withhold managed ads for administrators','checkbox');
    sag_field($s,'ips','Excluded IP addresses','textarea','Exact IPv4/IPv6 only. Uses REMOTE_ADDR; proxy headers are deliberately ignored.');
    sag_field($s,'exclude_ids','Excluded post/page IDs','text','Comma-separated IDs.');
    sag_field($s,'exclude_categories','Excluded category IDs','text','Comma-separated category IDs.');
    sag_field($s,'audit','Show placement audit to site administrators','checkbox','Visit front end while signed in. Advisory only, no automatic ad modification.');
    sag_field($s,'min_gap','Audit minimum spacing (px)','number','Heuristic, not an official Google threshold.');
    ?></table><h2>Privacy and data</h2><table class="form-table"><?php
    sag_field($s,'retention','Retention days','number','Cleanup runs daily via WP-Cron; also on settings save.');
    sag_field($s,'delete_data','Delete plugin data on uninstall','checkbox','Per site, including analytics and settings. Deactivation preserves data.');
    ?></table></details><?php submit_button('Save settings'); ?></form>
    <h2>Analytics | last 30 UTC days</h2>
    <p>Opt-in estimates from browser checks. Not AdSense impressions, revenue, clicks, or verified invalid traffic.</p>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;max-width:1000px">
    <?php foreach (array('Checks'=>$total['checked'],'Likely blocked'=>$total['blocked'],'Blocking rate'=>$known>0?round(100*$total['blocked']/$known,1).'%':'N/A','Possible recoveries'=>$total['recovered'],'Unknown'=>$total['unknown_state'],'Risk signals'=>$total['risk'],'Refresh signals'=>$total['refresh_risk'],'Managed pages withheld'=>$total['suppressed']) as $label=>$value) {
        echo '<div style="background:#fff;border:1px solid #dcdcde;padding:16px"><div>'.esc_html($label).'</div><strong style="font-size:24px">'.esc_html((string)$value).'</strong></div>';
    } ?>
    </div>
    <details><summary>Daily breakdown</summary><table class="widefat striped"><thead><tr><?php foreach(array_merge(array('UTC day'),array_keys($total)) as $k) echo '<th>'.esc_html($k).'</th>'; ?></tr></thead><tbody>
    <?php foreach($rows as $r){echo '<tr><td>'.esc_html($r['day']).'</td>';foreach($total as $k=>$v) echo '<td>'.esc_html($r[$k]).'</td>';echo '</tr>';} ?>
    </tbody></table></details>
    <details style="margin:16px 0"><summary>Managed ad shortcode and maintenance</summary><h2>Managed placement shortcode</h2><p><code>[simple_adguard_ad slot="1234567890" height="280" mobile_height="250" format="auto"]</code></p>
    <p>Replace the slot with your real display ad unit ID. Reserve appropriate space and remove duplicate placements. Do not add it to navigation or touch controls.</p>
    <h2>Reports and settings transfer</h2>
    <?php sag_form_start('sag_csv'); submit_button('Export analytics CSV','secondary','submit',false); echo '</form><p></p>';
    sag_form_start('sag_export'); submit_button('Export settings JSON','secondary','submit',false); echo '</form><p></p>';
    sag_form_start('sag_import','enctype="multipart/form-data"'); echo '<input type="file" name="settings_file" accept=".json,application/json" required> ';submit_button('Import settings','secondary','submit',false);echo '</form><p>Import replaces included settings. Google tags and IP exclusions remain site-specific.</p>';
    sag_form_start('sag_reset'); echo '<label><input type="checkbox" required> Confirm permanent deletion of analytics</label> ';submit_button('Delete analytics','secondary','submit',false);echo '</form>'; ?>
    </details><hr><p>Developed by Sourabh Singh · GPL v2 or later · <a href="https://github.com/inkorithm53">GitHub</a> · <a href="https://buymeacoffee.com/inkorithm53">Buy me a coffee</a></p>
    <p><a href="https://support.google.com/adsense/answer/11575177">Google recovery tagging guide</a> | <a href="https://support.google.com/adsense/answer/16737">Google invalid traffic guidance</a></p>
    </div>
    <?php
}
add_action('admin_init',function(){
    if (function_exists('wp_add_privacy_policy_content')) {
        wp_add_privacy_policy_content('Simple AdGuard',
            '<p>When enabled, Simple AdGuard checks whether an advertising-like test element is hidden. Optional analytics store daily aggregate counts, a temporary keyed IP-derived rate limit (up to two minutes), and a tab-local marker for potential recovery. Optional session protection stores recent URL paths and timestamps in sessionStorage for refresh detection; these are not transmitted. The managed-ad permission request evaluates IP exclusions and user-agent signals but does not log individual requests in plugin analytics. Website or host access logs may differ. Google recovery or AdSense, if enabled, communicates with Google under its own terms. Review your settings, retention and consent requirements before publishing this text.</p>');
    }
});

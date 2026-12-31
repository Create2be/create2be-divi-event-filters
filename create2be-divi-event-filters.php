<?php
/**
 * Plugin Name: Create2be – Divi Event Filters
 * Description: Indexe les dates ACF pour les sélecteurs de mois et d’année de Divi. Réglages dans Outils.
 * Version: 1.4.0
 * Author: Create2be
 * Author URI: https://create2.be
 * Requires PHP: 8.0
 * Requires at least: 5.8
 * Tested up to: 7.2
 * Update URI: https://github.com/Create2be/create2be-divi-event-filters
 * License: GPL-2.0-or-later
 */
namespace Create2be\EventFilters;
defined('ABSPATH') || exit;
require_once __DIR__ . '/updates.php';
const OPTION = 'c2b_event_filters_v1';
const KEYS = ['c2b_event_month','c2b_event_year','c2b_event_year_month','c2b_event_day_filter'];

const FEATURES = ['reset'=>'Revenir en page 1 à la réinitialisation des filtres événementiels', 'months'=>'Traduire les mois (.c2b_event_month_filter)', 'years'=>'Trier les années (.c2b_event_year_filter)', 'more'=>'Afficher les événements suivants (.c2b_more sur le module Pagination)'];
add_action('wp_enqueue_scripts',static function(){
    $flags=get_option('c2b_event_display',[]);
    if (!$flags || isset($_GET['et_fb'])) return;
    wp_enqueue_script('c2b-events',plugins_url('events.js',__FILE__),[],'1.4.0',true);
    wp_add_inline_script('c2b-events','window.c2bDisplay='.wp_json_encode($flags).';','before');
});
const JOB = 'c2b_events_rebuild';
const STATE = 'c2b_events_progress';
function schedule_index($force=false) {
    $id=serialize(['day-v2',KEYS,config()]);
    $s=get_option(STATE,[]);
    if ($force || ($s['id']??null)!==$id) {
        $s=['id'=>$id,'cursor'=>0,'ok'=>0,'empty'=>0,'invalid'=>0,'error'=>0,'done'=>false,'retry'=>0];
        update_option(STATE,$s,true);
    }
    if (!$s['done'] && $s['retry']<3 && !wp_next_scheduled(JOB)) {
        wp_schedule_single_event(time()+5,JOB);
    }
}
add_action('init',static function(){schedule_index();});
register_activation_hook(__FILE__,static function(){schedule_index(true);});
register_deactivation_hook(__FILE__,static function(){wp_clear_scheduled_hook(JOB);});
function advance_index(){
    $s=get_option(STATE,[]);
    if (!$s || $s['done'] || $s['retry']>=3) return;
    $result=batch($s['cursor']);
    if (get_option(STATE)!==$s) return;
    if (!$result || $result['error']) {
        $s['retry']++;
    } else {
        foreach (['ok','invalid','empty','error'] as $k) $s[$k]+=$result[$k];
        $s['cursor']=$result['cursor'];
        $s['retry']=0;
        $s['done']=$result['done'];
        if ($s['done']) update_option('c2b_event_last',time());
    }
    update_option(STATE,$s,true);
    schedule_index();
}
add_action(JOB,__NAMESPACE__.'\\advance_index');
add_action('admin_notices',static function(){
    $s=get_option(STATE,[]);
    if(current_user_can('manage_options') && $s && $s['retry']>=3)
        echo '<div class="notice notice-error"><p>Divi Event Filters · Indexation interrompue après trois erreurs. Vérifiez la base puis relancez le traitement dans Outils.</p></div>';
});
function config() {
    return get_option(OPTION, ['product','date_heure_debut']);
}

// Preserve the calendar date exactly as entered in ACF, without UTC conversion.
function parts($raw) {
    if (!is_string($raw)) return [];
    foreach (['Y-m-d H:i:s','Ymd','Y-m-d'] as $format) {
        if (strlen($raw)>19 || str_contains($raw,chr(0))) return [];
        $d = \DateTimeImmutable::createFromFormat('!'.$format,$raw,new \DateTimeZone('UTC'));
        if ($d && $d->format($format)===$raw && (int)$d->format('Y')>0)
            return [$d->format('m'),$d->format('Y'),$d->format('Ym'),$d->format('d/m')];
    }
    return [];
}

function event_day($id) {
    [$type,$field]=config();
    if (!$id || get_post_type($id)!==$type || in_array($field,KEYS,true)) return '';
    return parts(get_post_meta($id,$field,true))[3]??'';
}
add_shortcode('c2b_event_day_filter',static function(){
    return esc_html(event_day(get_the_ID()));
});
// Only single-value reads fall back. Index checks use the stored array.
function day_fallback($value,$id,$key,$single) {
    if ($value!==null || !$single || $key!=='c2b_event_day_filter') return $value;
    if ((get_post_meta($id,$key,false)[0]??'')!=='') return null;
    $day=event_day($id);
    return $day==='' ? null : $day;
}
add_filter('get_post_metadata',__NAMESPACE__.'\\day_fallback',20,4);
function stored($id,$key){
    return get_post_meta($id,$key,false)[0]??'';
}
add_action('wp_ajax_c2b_resume_day',static function(){
    check_ajax_referer('c2b_resume_day');
    if(!current_user_can('manage_options')) wp_send_json_error(null,403);
    advance_index();
    $s=get_option(STATE);
    wp_send_json_success(['stop'=>$s['done']||$s['retry']>=3,'count'=>$s['ok']]);
});
function sync($id) {
    [$type,$field] = config();
    if (get_post_type($id)!==$type || in_array($field,KEYS,true)) return 'skip';
    $raw = get_post_meta($id,$field,true);
    $values = parts($raw);
    foreach (KEYS as $i=>$key) {
        if (!$values) {
            if (metadata_exists('post',$id,$key)) delete_post_meta($id,$key);
            if (metadata_exists('post',$id,$key)) return 'error';
        } else {
            if (stored($id,$key)!==$values[$i]) update_post_meta($id,$key,$values[$i]);
            if (stored($id,$key)!==$values[$i]) return 'error';
        }
    }
    return $values ? 'ok' : ($raw==='' ? 'empty' : 'invalid');
}

foreach (['added','updated','deleted'] as $action) {
    add_action($action.'_post_meta',static function($mid,$id,$key){
        if ($id && !in_array($key,KEYS,true) && $key===config()[1]) sync($id);
    },20,3);
}
add_action('save_post',static function($id,$post){
    if ($post->post_type===config()[0] && $post->post_status!=='auto-draft') sync($id);
},100,2);

// Direct ID selection includes every language, independently of the admin language.
function batch($cursor) {
    global $wpdb;
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_type=%s AND ID>%d
         AND post_status NOT IN ('trash','auto-draft') ORDER BY ID LIMIT 51",config()[0],$cursor));
    if ($wpdb->last_error) return false;
    $result = ['cursor'=>$cursor,'done'=>count($ids)<=50,'ok'=>0,'empty'=>0,'invalid'=>0,'error'=>0];
    foreach (array_slice($ids,0,50) as $id) {
        $state = sync((int)$id);
        if ($state!=='skip') $result[$state]++;
        $result['cursor']=(int)$id;
    }
    return $result;
}
add_action('wp_ajax_c2b_event_batch',static function(){
    check_ajax_referer('c2b_batch_'.md5(serialize(config())));
    if (!current_user_can('manage_options')) wp_send_json_error(null,403);
    $data=batch(absint($_POST['cursor']??0));
    if (!$data) wp_send_json_error(null,500);
    if ($data['done']) update_option('c2b_event_last',time());
    wp_send_json_success($data);
});
add_action('admin_menu',static function(){
    add_management_page('Create2be – Divi Event Filters','Create2be – Event Filters','manage_options','c2b-events',__NAMESPACE__.'\\screen');
});
function screen() {
    if (!current_user_can('manage_options')) return;
    $types=get_post_types(['public'=>true],'objects');
    unset($types['attachment']);
    if(isset($_POST['c2b_restart'])){ check_admin_referer('c2b_restart'); schedule_index(true); }
    if (isset($_POST['c2b_save'])) {
        check_admin_referer('c2b_settings');
        $type=sanitize_key($_POST['type']??'');
        $field=trim(wp_unslash((string)($_POST['field']??'')));
        if (!isset($types[$type]) || !preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,127}$/D',$field) || in_array($field,KEYS,true))
            wp_die('Type ou nom de champ incorrect.');
        if (config()!==[$type,$field]) delete_option('c2b_event_last');
        update_option('c2b_event_display',array_values(array_intersect(array_keys(FEATURES),array_keys((array)($_POST['display']??[])))));
        update_option(OPTION,[$type,$field],true);
        schedule_index();
        echo '<div class="notice notice-success"><p>Réglages enregistrés. Un changement de source déclenche une nouvelle indexation.</p></div>';
    }
    [$type,$field]=config();
    ?>
    <div class="wrap"><h1>Create2be – Divi Event Filters</h1>
    <form method="post">
    <?php wp_nonce_field('c2b_settings'); ?>
    <p><label>Type de publication <select name="type" required>
    <option value="">Choisir…</option>
    <?php foreach ($types as $slug=>$obj) printf('<option value="%s" %s>%s</option>',esc_attr($slug),selected($type,$slug,false),esc_html($obj->label.' ('.$slug.')')); ?>
    </select></label></p>
    <p><label>Nom du champ date ACF <input name="field" required value="<?php echo esc_attr($field); ?>"></label></p>
    <h2>Affichage Divi</h2>
    <?php foreach(FEATURES as $flag=>$label) { ?>
    <p><label><input type="checkbox" name="display[<?php echo esc_attr($flag); ?>]" <?php checked(in_array($flag,get_option('c2b_event_display',[]),true)); ?>> <?php echo esc_html($label); ?></label></p>
    <?php } ?>
    <p>Gardez la pagination numérique active avec un lien suivant. Une seule boucle par section. Retirez le script équivalent de Divi.</p>
    <?php submit_button('Enregistrer les réglages','secondary','c2b_save'); ?>
    </form>
    <h2>Indexation automatique</h2>
    <p>Pour afficher le jour et le mois dans Divi, utilisez <code>c2b_event_day_filter</code> (JJ/MM). Pour la ligne suivante, utilisez <code>c2b_event_year</code>.</p>
    <?php $s=get_option(STATE,[]);
    if($s){
        $status=$s['done']?'Terminé':($s['retry']>=3?'Interrompu':'En cours ou en attente de WP-Cron');
        echo '<p>'.esc_html($status.' · Dates indexées : '.$s['ok'].' · Sans date : '.$s['empty'].' · Invalides : '.$s['invalid']).'</p>';
    } ?>
    <h2>Contrôle du champ c2b_event_day_filter</h2>
    <?php
    global $wpdb;
    $coverage=$wpdb->get_row($wpdb->prepare(
        "SELECT COUNT(DISTINCT p.ID) AS total, COUNT(DISTINCT d.post_id) AS filled
         FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} a ON a.post_id=p.ID AND a.meta_key=%s AND a.meta_value<>''
         LEFT JOIN {$wpdb->postmeta} d ON d.post_id=p.ID AND d.meta_key='c2b_event_day_filter' AND d.meta_value<>''
         WHERE p.post_type=%s AND p.post_status='publish'", $field,$type));
    if($coverage) echo '<p>'.esc_html($coverage->filled.' / '.$coverage->total.' publications datées avec JJ/MM enregistré en base (toutes langues).').'</p>';
    else echo '<p>Contrôle SQL indisponible.</p>';
    ?>
    <p>Sur la fiche produit, le code court <code>[c2b_event_day_filter]</code> calcule la date directement depuis le champ source.</p>
    <?php if ($s && !$s['done'] && $s['retry']<3): ?>
    <p role="status" id="c2b-auto">Rattrapage automatique en cours…</p>
    <script>
    (async()=>{
        const status=document.getElementById('c2b-auto');
        const manual=document.getElementById('c2b-run');
        manual.disabled=true;
        try {
            for(let i=0;i<500;i++){
                const body=new URLSearchParams({action:'c2b_resume_day',_ajax_nonce:<?php echo wp_json_encode(wp_create_nonce('c2b_resume_day')); ?>});
                const r=await (await fetch(ajaxurl,{method:'POST',body})).json();
                if(!r.success) throw Error();
                if(r.data.stop){location.replace(location.href);return;}
                status.textContent='Rattrapage en cours · '+r.data.count+' dates indexées';
            }
            throw Error();
        } catch {status.textContent='Rattrapage suspendu. Actualisez la page ou utilisez le traitement manuel.';}
        finally {manual.disabled=false;}
    })();
    </script>
    <?php endif; ?>
    <p>Le traitement continue en arrière-plan. Actualisez cette page pour consulter les compteurs.</p>
    <form method="post"><?php wp_nonce_field('c2b_restart'); submit_button('Relancer en arrière-plan','secondary','c2b_restart'); ?></form>
    <h3>Traitement manuel de secours</h3>
    <?php if ($last=get_option('c2b_event_last')) echo '<p>Dernier traitement terminé le '.esc_html(wp_date('d/m/Y H:i',$last)).'</p>'; ?>
    <p>Réglages enregistrés : <strong><?php echo esc_html($type.' / '.$field); ?></strong>. Toutes langues et catégories, brouillons inclus, hors corbeille et brouillons automatiques.</p>
    <p>Une date vide ou invalide efface les quatre valeurs dérivées. La date source reste intacte. En mode manuel, gardez cette page ouverte.</p>
    <button class="button button-primary" id="c2b-run" <?php disabled(!isset($types[$type])); ?>>Réindexer par lots de 50</button>
    <p role="status" id="c2b-report"></p>
    <h2>Divi · Post Filter</h2>
    <p>Mois : <code>c2b_event_month</code> (texte, 01 à 12). Année : <code>c2b_event_year</code> (nombre). Période : <code>c2b_event_year_month</code> (AAAAMM).</p></div>
    <script>
    (() => {
        const button=document.getElementById('c2b-run'), report=document.getElementById('c2b-report');
        button.onclick=async()=>{
            button.disabled=true;
            let cursor=0, totals={ok:0,empty:0,invalid:0,error:0};
            report.textContent='En cours…';
            try {
                for (;;) {
                    const body=new URLSearchParams({action:'c2b_event_batch',cursor,_ajax_nonce:<?php echo wp_json_encode(wp_create_nonce('c2b_batch_'.md5(serialize(config())))); ?>});
                    const response=await fetch(ajaxurl,{method:'POST',body});
                    const {success,data}=await response.json();
                    if (!success || (!data.done && data.cursor<=cursor)) throw Error();
                    for (const key in totals) totals[key]+=data[key];
                    cursor=data.cursor;
                    report.textContent=(data.done?'Terminé. ':'En cours… ')+'Dates indexées : '+totals.ok+' · Sans date : '+totals.empty+' · Invalides : '+totals.invalid+' · Erreurs d’écriture : '+totals.error;
                    if (data.done) break;
                }
            } catch {report.textContent+=' Traitement interrompu. Rechargez la page et relancez le traitement.'}
            finally {button.disabled=false}
        };
    })();
    </script>
    <?php
}

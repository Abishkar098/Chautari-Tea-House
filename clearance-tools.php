<?php
/* Plugin Name: Clearance Tools
 Version: 1.0
 Requires PHP: 7.4
 License: GPL-2.0-or-later */
if (!defined('ABSPATH')) exit;

const CT_FIELDS = ['phone'=>'Telephone','whatsapp'=>'WhatsApp (with country code)','email'=>'Email','hours'=>'Opening hours','legal'=>'Legal name','carrier'=>'Waste carrier number'];
const CT_SERVICES = ['Garage Cleaning','Garage Clearance','Waste Removal','House & Property Clearance','Domestic Cleaning'];
/* Number that receives quote details on WhatsApp (977 is Nepal's country code). */
const CT_QUOTE_WHATSAPP = '9779821878239';
function ct($k){ $o = get_option('ct_business', []); return $o[$k] ?? ''; }

register_activation_hook(__FILE__, function(){
  $services = [
    'Waste Removal'=>'Garden cuttings, old furniture and unwanted items, loaded and taken away.',
    'House & Property Clearance'=>'Whole homes, single rooms, lofts and sheds, cleared with care.',
    'Garage Clearance'=>'Boxes, broken tools and old furniture out, your space back.',
    'Garage Cleaning'=>'Swept, tidied and ready to use as a garage again.',
    'Domestic Cleaning'=>'Regular or one-off cleaning for your home.'];
  $pages = ['Services'=>'[ct_services]','Home'=>'','Blog'=>'','Contact Us'=>'<h2>Helpful things to tell us</h2><ul><li>Your village or town</li><li>Which service you need</li><li>How much there is, or how many rooms</li><li>Photos, if you can</li><li>Access or parking issues</li><li>When you would like it done</li></ul>[ct_quote]',
    'About Us'=>'<p>We help households and landlords in Oakham, Uppingham and across Rutland with waste removal, house and garage clearance and cleaning.</p><p>Hard work, honesty and treating people with respect shape the way we run our business. Whether it is a single item or a whole property, big job or small, we want it to feel simple and free of stress.</p><p>Behind every clear-out there is a person or a family, and often a story. A house being emptied after a loss, or a move that has come round too fast, deserves patience as well as muscle.</p><h2>What you can expect</h2><h3>Hard work, done properly</h3><p>We aim to do the job right, safely and efficiently.</p><h3>Straight talking on price</h3><p>You get your quote before we start, with no hidden fees.</p><h3>On time</h3><p>We aim to arrive when we say we will, and to tell you early if anything changes.</p><h3>Care and respect</h3><p>We treat your home and belongings as we would want our own to be treated.</p>',
    'Areas We Cover'=>'Oakham, Uppingham, Rutland, Cottesmore, Empingham, Market Overton and nearby places.',
    'Privacy Policy'=>'Draft: we use the details you send only to reply to and carry out your request. Request records are deleted after 12 months. Check this text before launch.',
    'Cookies'=>'Draft: this site uses only the cookies needed to make it work. Check this text before launch.'];
  foreach ($services as $t=>$x) $pages[$t] = $x.' Send us a few details and photos for a quote.';
  foreach ($pages as $t=>$body) {
    $old = get_page_by_path(sanitize_title($t));
    if ($old && ($old->post_content!=='' || $old->post_status!=='publish')) { $id=$old->ID; }
    else $id = wp_insert_post(['ID'=>$old ? $old->ID : 0,'post_type'=>'page','post_status'=>'publish','post_title'=>$t,'post_name'=>sanitize_title($t),'post_content'=>$body,'post_excerpt'=>$services[$t] ?? '']);
    if ($t==='Home') { update_option('show_on_front','page'); update_option('page_on_front',$id); }
    if ($t==='Blog') update_option('page_for_posts',$id);
  }
  if (!get_option('permalink_structure')) update_option('permalink_structure','/%postname%/');
  delete_option('rewrite_rules');
});
add_action('init', function(){ add_post_type_support('page','excerpt'); });
add_action('wp_footer', function(){ echo '<div class="ct-bar" style="position:fixed;right:.5rem;bottom:.5rem;z-index:3">'; do_action('ct_buttons'); echo '</div>'; });

add_action('admin_init', function(){ register_setting('ct','ct_business',['sanitize_callback'=>function($v){ return array_map('sanitize_text_field',(array)$v); }]); });
add_action('admin_menu', function(){ add_options_page('Business details','Business details','manage_options','ct',function(){
  echo '<div class="wrap"><h1>Business details</h1><form method="post" action="options.php">'; settings_fields('ct');
  foreach (CT_FIELDS as $k=>$l) printf('<p><label>%s<br><input class="regular-text" name="ct_business[%s]" value="%s"></label></p>', esc_html($l), $k, esc_attr(ct($k)));
  submit_button(); echo '</form></div>';
}); });

add_action('ct_buttons', function(){
  if (ct('phone')) printf(' <a class="btn" href="tel:%s">Call us</a>', esc_attr(preg_replace('/[^0-9+]/','',ct('phone'))));
  if (ct('whatsapp')) printf(' <a class="btn" href="https://wa.me/%s">WhatsApp</a>', esc_attr(preg_replace('/\D/','',ct('whatsapp'))));
});
add_action('ct_contact', function(){
  foreach (array_keys(CT_FIELDS) as $k) if ($k!=='whatsapp' && ct($k)) echo '<br>'.esc_html(($k==='carrier'?'Waste carrier: ':'').ct($k));
  echo '<br>'; do_action('ct_buttons');
});

add_action('init', function(){
  register_post_type('ct_request',['label'=>'Quote requests','public'=>false,'show_ui'=>true,'supports'=>['title','editor'],
    'capability_type'=>'page','capabilities'=>['create_posts'=>'do_not_allow'],'map_meta_cap'=>true]);
  if (!wp_next_scheduled('ct_purge')) wp_schedule_event(time(),'daily','ct_purge');
});
add_action('ct_purge', function(){
  foreach (get_posts(['post_type'=>'ct_request','post_status'=>'any','numberposts'=>100,'date_query'=>[['before'=>'12 months ago']]]) as $p) wp_delete_post($p->ID,true);
});

/* Re-save each photo as a new JPEG, which drops location data. */
function ct_photos(){
  $out=[]; $f=$_FILES['photos'] ?? null; if (!$f) return $out;
  foreach (array_slice((array)$f['tmp_name'],0,8) as $i=>$tmp) {
    if ($f['error'][$i]!==UPLOAD_ERR_OK || $f['size'][$i]>10*MB_IN_BYTES) continue;
    $s=@getimagesize($tmp);
    if (!$s || $s[0]*$s[1]>40e6 || !in_array($s['mime'],['image/jpeg','image/png','image/webp'],true)) continue;
    $src=@imagecreatefromstring(file_get_contents($tmp)); if (!$src) continue;
    $r=min(1,1600/max($s[0],$s[1])); $w=max(1,(int)($s[0]*$r)); $h=max(1,(int)($s[1]*$r));
    $im=imagecreatetruecolor($w,$h); imagefill($im,0,0,imagecolorallocate($im,255,255,255));
    imagecopyresampled($im,$src,0,0,0,0,$w,$h,$s[0],$s[1]);
    $o = ($s['mime']==='image/jpeg' && function_exists('exif_read_data')) ? (@exif_read_data($tmp)['Orientation'] ?? 1) : 1;
    $deg=[3=>180,6=>-90,8=>90][$o] ?? 0; if ($deg) $im=imagerotate($im,$deg,0);
    $path=get_temp_dir().'quote-'.wp_generate_password(10,false).'.jpg';
    if (imagejpeg($im,$path,85)) $out[]=$path;
  }
  return $out;
}

function ct_submit(){
  if (!isset($_POST['ct_nonce']) || !wp_verify_nonce($_POST['ct_nonce'],'ct_quote')) return '';
  if (!empty($_POST['website'])) return '';
  $key='ct_'.md5($_SERVER['REMOTE_ADDR']); $n=(int)get_transient($key);
  if ($n>=5) return 'Too many requests. Please try again in an hour.';
  $d=[]; foreach (['name','phone','email','town','postcode','time','service','quantity','date','description'] as $k) {
    $d[$k]=sanitize_textarea_field(wp_unslash($_POST[$k] ?? ''));
    if ($d[$k]==='' && !in_array($k,['date','description','time','town'],true)) return 'Please fill in your '.$k.'.';
  }
  if (!is_email($d['email'])) return 'Please enter a valid email address.';
  set_transient($key,$n+1,HOUR_IN_SECONDS);
  $body=''; foreach ($d as $k=>$v) $body.=ucfirst($k).": $v\n";
  $id=wp_insert_post(['post_type'=>'ct_request','post_status'=>'private','post_title'=>$d['name'].' - '.$d['service'],'post_content'=>$body]);
  if (!$id) return 'Your request could not be saved. Please call us.';
  $files=ct_photos();
  $sent=wp_mail(ct('email') ?: get_option('admin_email'),'New quote request',$body,['Reply-To: '.$d['email']],$files);
  array_map('wp_delete_file',$files);
  if (!$sent) wp_update_post(['ID'=>$id,'post_title'=>'[Not emailed] '.get_the_title($id)]);
  $GLOBALS['ct_wa_text']="New quote request\n".$body;
  return 'Thank you. We have your request and will be in touch.';
}

add_shortcode('ct_quote', function(){
  $msg=ct_submit(); ob_start();
  $done = strpos($msg,'Thank you')===0;
  $old = function($k) use ($done){ return $done ? '' : sanitize_textarea_field(wp_unslash($_POST[$k] ?? '')); };
  if ($msg) echo '<p role="status"><strong>'.esc_html($msg).'</strong></p>';
  $wa = CT_QUOTE_WHATSAPP;
  if ($done && $wa && !empty($GLOBALS['ct_wa_text'])) echo '<p><a class="btn" target="_blank" rel="noopener" href="'.esc_url('https://wa.me/'.$wa.'?text='.rawurlencode($GLOBALS['ct_wa_text'])).'">Also send these details on WhatsApp</a><br>WhatsApp will open with your details filled in. Press send there.</p>';
  echo '<form method="post" enctype="multipart/form-data" class="quote">'; wp_nonce_field('ct_quote','ct_nonce');
  echo '<input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">';
  foreach (['name'=>['Name','text'],'phone'=>['Telephone','tel'],'email'=>['Email','email'],'town'=>['Village or town','text'],'postcode'=>['Postcode','text']] as $k=>$v) printf('<label>%s<input type="%s" name="%s" value="%s"%s></label>', $v[0], $v[1], $k, esc_attr($old($k)), $k==='town' ? '' : ' required');
  foreach (['service'=>['Service',CT_SERVICES],'quantity'=>['Approximate quantity',['A few items','A garage or room','Several rooms','Not sure']],'time'=>['Time of day',['Morning','Afternoon']]] as $k=>$v) {
    echo "<label>$v[0]<select name=\"$k\" required>"; foreach ($v[1] as $o) echo '<option'.($old($k)===$o ? ' selected' : '').'>'.esc_html($o).'</option>'; echo '</select></label>'; }
  echo '<label>Preferred date<input type="date" name="date" min="'.esc_attr(wp_date('Y-m-d')).'" value="'.esc_attr($old('date')).'"></label><label>Description<textarea name="description" rows="4">'.esc_textarea($old('description')).'</textarea></label>';
  echo '<label>Photos (up to 8, 10 MB each)<input type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"></label><button>Request a quote</button><p>We use these details to contact you about your request.</p></form>';
  return ob_get_clean();
});

/* Before-and-after gallery: each comparison holds two photos, before first. */
add_action('init', function(){
  register_post_type('ct_pair',['label'=>'Before & After','public'=>false,'show_ui'=>true,'show_in_rest'=>true,'supports'=>['title','editor'],'menu_icon'=>'dashicons-images-alt2']);
});
add_action('ct_gallery', function(){
  $out='';
  foreach (get_posts(['post_type'=>'ct_pair','numberposts'=>6]) as $p) {
    preg_match_all('/<img[^>]+src=["\']([^"\']+)/i',$p->post_content,$m);
    if (count($m[1])<2) continue;
    $t=esc_attr($p->post_title);
    $out.='<figure style="margin:0 0 1.5rem;max-width:40rem"><div style="position:relative;aspect-ratio:4/3">'
      .'<img src="'.esc_url($m[1][1]).'" alt="After: '.$t.'" style="position:absolute;width:100%;height:100%;object-fit:cover">'
      .'<img src="'.esc_url($m[1][0]).'" alt="Before: '.$t.'" style="position:absolute;width:100%;height:100%;object-fit:cover;clip-path:inset(0 50% 0 0)"></div>'
      .'<input type="range" value="50" aria-label="Slide to compare before and after" style="padding:0" oninput="this.previousElementSibling.lastElementChild.style.clipPath=\'inset(0 \'+(100-this.value)+\'% 0 0)\'">'
      .'<figcaption>'.esc_html($p->post_title).' (before on the left, after on the right)</figcaption></figure>';
  }
  if ($out) echo '<h2>Before and after</h2>'.$out;
});

/* Google map loads only when the visitor asks for it. */
add_filter('the_content', function($c){
  if (!is_page(['areas-we-cover','contact-us']) || !in_the_loop()) return $c;
  return $c.'<p><button type="button" onclick="var f=document.createElement(\'iframe\');f.src=\'https://maps.google.com/maps?q=Oakham,Rutland&amp;z=11&amp;output=embed\';f.title=\'Map of Oakham and Rutland\';f.style.cssText=\'width:100%;height:22rem;border:0\';this.replaceWith(f)">Show map (loads Google Maps)</button></p>';
});

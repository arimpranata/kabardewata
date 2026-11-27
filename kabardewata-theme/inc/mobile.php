<?php
/**
 * Navigasi mobile: bilah tab di bawah layar (zona jempol) dan laci kanal
 * yang dibuka dari bilah itu dan ditutup dengan menggeser ke kiri.
 *
 * Laci memakai <dialog> + scroll snap, jadi gerakan geser ditangani
 * langsung oleh peramban (momentum, kecepatan) tanpa pustaka.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Alamat halaman Podcast, bila ada.
 */
function kd_podcast_page_url() {
	$p = get_page_by_path( 'podcasts' );
	return $p ? get_permalink( $p ) : '';
}

/**
 * Cetak bilah tab, laci kanal, dan skripnya.
 */
function kd_mobile_nav() {
	if ( function_exists( 'kd_is_builder_view' ) && kd_is_builder_view() ) {
		return;
	}
	$viral = kd_viral_cat();
	$pod   = kd_podcast_page_url();
	$tabs  = array(
		array( 'a', home_url( '/' ), 'home', __( 'Beranda', 'kabardewata' ), is_front_page() ),
	);
	if ( $viral ) {
		$tabs[] = array( 'a', get_category_link( $viral ), 'flame', __( 'Viral', 'kabardewata' ), is_category( $viral->term_id ) );
	}
	$tabs[] = array( 'drawer', '', 'grid', __( 'Kanal', 'kabardewata' ), false );
	if ( $pod ) {
		$tabs[] = array( 'a', $pod, 'podcast', __( 'Podcast', 'kabardewata' ), is_page( 'podcasts' ) );
	}
	$tabs[] = array( 'search', '', 'search', __( 'Cari', 'kabardewata' ), is_search() );
	?>
<nav class="tabbar" aria-label="<?php esc_attr_e( 'Navigasi cepat', 'kabardewata' ); ?>">
	<?php
	foreach ( $tabs as $t ) {
		$inner = kd_icon( $t[2] ) . '<span>' . esc_html( $t[3] ) . '</span>';
		if ( 'a' === $t[0] ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( $t[1] ), $t[4] ? ' aria-current="page"' : '', $inner ); // phpcs:ignore WordPress.Security.EscapeOutput
		} else {
			printf(
				'<button type="button" data-kd-drawer="%s" aria-controls="kd-drawer" aria-expanded="false"%s>%s</button>',
				esc_attr( $t[0] ),
				$t[4] ? ' aria-current="page"' : '',
				$inner // phpcs:ignore WordPress.Security.EscapeOutput
			);
		}
	}
	?>
</nav>
<dialog class="drawer" id="kd-drawer" aria-label="<?php esc_attr_e( 'Menu kanal', 'kabardewata' ); ?>">
	<div class="drawer-scroller">
		<div class="drawer-sheet">
			<div class="drawer-top">
				<b><?php esc_html_e( 'Jelajahi', 'kabardewata' ); ?></b>
				<button type="button" class="drawer-x" id="kd-drawer-close" aria-label="<?php esc_attr_e( 'Tutup menu', 'kabardewata' ); ?>" autofocus><?php echo kd_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
			<?php get_search_form(); ?>
			<p class="drawer-h"><?php esc_html_e( 'Kanal berita', 'kabardewata' ); ?></p>
			<nav class="drawer-nav" aria-label="<?php esc_attr_e( 'Semua kanal', 'kabardewata' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'depth'          => 2,
						'fallback_cb'    => 'kd_menu_fallback',
					)
				);
				?>
			</nav>
			<?php if ( has_nav_menu( 'footer_menu' ) ) : ?>
				<p class="drawer-h"><?php bloginfo( 'name' ); ?></p>
				<?php
				wp_nav_menu(
					array(
						'theme_location'  => 'footer_menu',
						'container'       => 'nav',
						'container_class' => 'drawer-nav drawer-nav-sm',
						'depth'           => 1,
						'fallback_cb'     => false,
					)
				);
				?>
			<?php endif; ?>
			<p class="drawer-hint" aria-hidden="true"><?php esc_html_e( '← Geser untuk menutup', 'kabardewata' ); ?></p>
		</div>
	</div>
</dialog>
<script>
(function(){
var d=document.getElementById('kd-drawer');if(!d||!d.showModal)return;
var sc=d.querySelector('.drawer-scroller'),sh=d.querySelector('.drawer-sheet'),x=document.getElementById('kd-drawer-close'),trig=null,open=false;
function sync(v){document.querySelectorAll('[data-kd-drawer]').forEach(function(b){b.setAttribute('aria-expanded',v&&b===trig?'true':'false')})}
function show(b,search){trig=b;d.showModal();
 if(!CSS.supports('scroll-initial-target','nearest')){sc.scrollTo({left:sc.offsetWidth,behavior:'instant'})}
 requestAnimationFrame(function(){requestAnimationFrame(function(){sc.scrollTo({left:0,behavior:'auto'});if(search){var i=sh.querySelector('input[type=search]');if(i)i.focus({preventScroll:true})}})});}
function hide(){sc.scrollTo({left:sc.scrollWidth,behavior:'auto'})}
document.querySelectorAll('[data-kd-drawer]').forEach(function(b){b.addEventListener('click',function(){show(b,b.getAttribute('data-kd-drawer')==='search')})});
x.addEventListener('click',hide);
d.addEventListener('click',function(e){if(!sh.contains(e.target))hide()});
d.addEventListener('cancel',function(e){if(e.cancelable){e.preventDefault();hide()}});
if(!CSS.supports('animation-timeline: scroll()')||matchMedia('(prefers-reduced-motion: reduce)').matches){sc.addEventListener('scroll',function(){d.style.setProperty('--dr',Math.max(0,1-sc.scrollLeft/sh.offsetWidth))},{passive:true})}
var t=1/window.innerWidth;
new IntersectionObserver(function(es){var e=es[es.length-1];if(!d.open)return;if(e.intersectionRatio<t){d.close();open=false;sync(false)}else if(e.intersectionRatio===1&&!open){open=true;sync(true)}},{root:d,threshold:[t,1]}).observe(sh);
})();
(function(){
// Header menyingkir saat menggulir ke bawah, kembali saat menggulir ke atas (mobile).
var h=document.querySelector('.hdr'),mq=window.matchMedia('(max-width: 959px)'),y=window.scrollY,tk=false;if(!h)return;
window.addEventListener('scroll',function(){if(tk)return;tk=true;requestAnimationFrame(function(){var n=window.scrollY;if(mq.matches&&!h.querySelector('details[open]')){h.classList.toggle('hdr-up',n>y&&n>160)}else{h.classList.remove('hdr-up')}y=n;tk=false})},{passive:true});
})();
</script>
	<?php
}

/**
 * Ikon memuat saat pindah halaman: muncul bila halaman berikutnya belum
 * tampil setelah 0,12 detik, sehingga klik yang cepat tidak berkedip.
 * Tidak aktif untuk tautan luar, tab baru, unduhan, dan tautan #.
 */
function kd_page_loader() {
	if ( is_admin() || ( function_exists( 'kd_is_builder_view' ) && kd_is_builder_view() ) ) {
		return;
	}
	?>
<div class="kd-load" aria-hidden="true"><i class="kd-load-bar"></i><span class="kd-load-ring"><img src="<?php echo esc_url( get_theme_file_uri( 'assets/loader.png' ) ); ?>" width="44" height="44" alt=""></span></div>
<p class="kd-load-msg" role="status"></p>
<script>
(function(){
var h=document.documentElement,m=document.querySelector('.kd-load-msg'),t=null,s=null;
function on(){clearTimeout(t);clearTimeout(s);t=setTimeout(function(){h.classList.add('kd-loading');if(m)m.textContent=<?php echo wp_json_encode( __( 'Memuat halaman…', 'kabardewata' ) ); ?>},120);s=setTimeout(off,15000)}
function off(){clearTimeout(t);clearTimeout(s);h.classList.remove('kd-loading');if(m)m.textContent=''}
document.addEventListener('click',function(e){
 if(e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
 var a=e.target.closest&&e.target.closest('a[href]');if(!a)return;
 var raw=a.getAttribute('href')||'';if(raw.charAt(0)==='#'||/^(mailto|tel|javascript|whatsapp):/i.test(raw))return;
 if((a.target&&a.target!=='_self')||a.hasAttribute('download'))return;
 var u;try{u=new URL(a.href,location.href)}catch(x){return}
 if(u.origin!==location.origin)return;
 if(u.pathname===location.pathname&&u.search===location.search)return;
 if(/\.(zip|pdf|jpe?g|png|gif|webp|mp3|mp4|xml|csv)$/i.test(u.pathname))return;
 on();
});
document.addEventListener('submit',function(e){if(!e.defaultPrevented&&e.target.matches('form.search'))on()});
window.addEventListener('pageshow',off);
window.addEventListener('pagehide',function(){clearTimeout(s)});
})();
</script>
	<?php
}
add_action( 'wp_footer', 'kd_page_loader', 5 );

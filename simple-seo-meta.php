<?php
/**
 * Plugin Name:       Simple SEO Meta
 * Plugin URI:        https://github.com/serezacernadev-png/wp-simple-seo-meta
 * Description:       Управление SEO-метатегами (title, meta description, Open Graph, Twitter Card) для записей и страниц. Лёгкая альтернатива тяжёлым SEO-плагинам, когда нужно только базовое.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Сергей
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       simple-seo-meta
 *
 * @package Simple_SEO_Meta
 */

// Запрет прямого доступа к файлу.
defined( 'ABSPATH' ) || exit;

/**
 * Основной класс плагина: мета-бокс в редакторе + вывод метатегов в <head>.
 */
class Simple_SEO_Meta {

	const META_TITLE    = '_ssm_title';
	const META_DESC     = '_ssm_description';
	const META_OG_IMAGE = '_ssm_og_image';
	const NONCE         = 'ssm_meta_nonce';

	// ponytail: поддерживаем только post и page. Кастомные типы записей — добавить в $post_types при необходимости.
	private $post_types = array( 'post', 'page' );

	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post', array( $this, 'save' ) );
		add_filter( 'document_title_parts', array( $this, 'filter_title' ), 20 );
		add_action( 'wp_head', array( $this, 'output_meta' ), 1 );
	}

	/**
	 * Добавляем мета-бокс в редактор записей и страниц.
	 */
	public function add_meta_box() {
		foreach ( $this->post_types as $type ) {
			add_meta_box( 'ssm_meta', 'SEO-метатеги', array( $this, 'render' ), $type, 'normal', 'high' );
		}
	}

	/**
	 * Рисуем поля мета-бокса.
	 *
	 * @param WP_Post $post Текущая запись.
	 */
	public function render( $post ) {
		wp_nonce_field( self::NONCE, self::NONCE );

		$title = get_post_meta( $post->ID, self::META_TITLE, true );
		$desc  = get_post_meta( $post->ID, self::META_DESC, true );
		$img   = get_post_meta( $post->ID, self::META_OG_IMAGE, true );
		?>
		<p>
			<label for="ssm_title"><strong>SEO Title</strong></label><br>
			<input type="text" id="ssm_title" name="ssm_title" value="<?php echo esc_attr( $title ); ?>" style="width:100%" maxlength="70">
			<span class="description">Заголовок для поисковиков. Оптимально до 60 символов. Если пусто — берётся обычный заголовок.</span>
		</p>
		<p>
			<label for="ssm_description"><strong>Meta Description</strong></label><br>
			<textarea id="ssm_description" name="ssm_description" rows="3" style="width:100%" maxlength="200"><?php echo esc_textarea( $desc ); ?></textarea>
			<span class="description">Описание в сниппете поиска. Оптимально до 160 символов. Если пусто — берётся отрывок записи.</span>
		</p>
		<p>
			<label for="ssm_og_image"><strong>Open Graph картинка (URL)</strong></label><br>
			<input type="url" id="ssm_og_image" name="ssm_og_image" value="<?php echo esc_url( $img ); ?>" style="width:100%">
			<span class="description">Картинка для превью при репосте в соцсети. Если пусто — берётся изображение записи.</span>
		</p>
		<?php
	}

	/**
	 * Сохраняем поля с проверками безопасности.
	 *
	 * @param int $post_id ID записи.
	 */
	public function save( $post_id ) {
		// Проверка nonce — защита от подделки запроса.
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ self::NONCE ] ), self::NONCE ) ) {
			return;
		}
		// Не трогаем автосохранение.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		// Проверка прав пользователя.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = array(
			self::META_TITLE    => isset( $_POST['ssm_title'] ) ? sanitize_text_field( wp_unslash( $_POST['ssm_title'] ) ) : '',
			self::META_DESC     => isset( $_POST['ssm_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ssm_description'] ) ) : '',
			self::META_OG_IMAGE => isset( $_POST['ssm_og_image'] ) ? esc_url_raw( wp_unslash( $_POST['ssm_og_image'] ) ) : '',
		);

		foreach ( $fields as $key => $value ) {
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	/**
	 * Подменяем <title> страницы, если задан кастомный SEO Title.
	 *
	 * @param array $parts Части заголовка.
	 * @return array
	 */
	public function filter_title( $parts ) {
		if ( is_singular( $this->post_types ) ) {
			$title = get_post_meta( get_queried_object_id(), self::META_TITLE, true );
			if ( $title ) {
				$parts['title'] = $title;
			}
		}
		return $parts;
	}

	/**
	 * Выводим метатеги в <head> одиночных страниц.
	 */
	public function output_meta() {
		if ( ! is_singular( $this->post_types ) ) {
			return;
		}
		$id = get_queried_object_id();

		// Description: кастомное значение, иначе отрывок записи.
		$desc = get_post_meta( $id, self::META_DESC, true );
		if ( ! $desc ) {
			$desc = wp_strip_all_tags( get_the_excerpt( $id ) );
		}
		$desc = mb_substr( trim( $desc ), 0, 160 );

		// Title: кастомное значение, иначе обычный заголовок.
		$title = get_post_meta( $id, self::META_TITLE, true );
		if ( ! $title ) {
			$title = get_the_title( $id );
		}

		// Картинка: кастомная, иначе миниатюра записи.
		$image = get_post_meta( $id, self::META_OG_IMAGE, true );
		if ( ! $image && has_post_thumbnail( $id ) ) {
			$image = get_the_post_thumbnail_url( $id, 'full' );
		}

		$url = get_permalink( $id );

		echo "\n<!-- Simple SEO Meta -->\n";
		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		printf( '<meta property="og:type" content="article">' . "\n" );
		printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $desc ) {
			printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		printf( '<meta property="og:url" content="%s">' . "\n", esc_url( $url ) );
		if ( $image ) {
			printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
		}
		printf( '<meta name="twitter:card" content="%s">' . "\n", $image ? 'summary_large_image' : 'summary' );
		printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $title ) );
		if ( $desc ) {
			printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( $desc ) );
		}
		if ( $image ) {
			printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $image ) );
		}
		echo "<!-- /Simple SEO Meta -->\n";
	}
}

new Simple_SEO_Meta();

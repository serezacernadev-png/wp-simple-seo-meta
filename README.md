# Simple SEO Meta

Лёгкий плагин WordPress для управления SEO-метатегами каждой записи и страницы: `title`, `meta description`, Open Graph и Twitter Card. Без лишнего веса — когда нужны только базовые метатеги, а не комбайн вроде Yoast.

## Возможности

- **SEO Title** — подмена `<title>` страницы через фильтр `document_title_parts`.
- **Meta Description** — вывод `<meta name="description">`.
- **Open Graph** — `og:title`, `og:description`, `og:image`, `og:url`, `og:type` для красивого превью при репосте.
- **Twitter Card** — `twitter:card`, `twitter:title`, `twitter:description`, `twitter:image`.
- **Умные фолбэки** — если поле пустое, значения берутся автоматически: заголовок записи, её отрывок и миниатюра.
- **Удобный мета-бокс** прямо в редакторе записи, с подсказками по длине.

## Установка

1. Скопировать папку `wp-simple-seo-meta` в `wp-content/plugins/`.
2. Активировать «Simple SEO Meta» в админке → **Плагины**.
3. Открыть любую запись или страницу — под редактором появится блок **SEO-метатеги**.

## Как проверить работу

1. Заполнить SEO Title и Meta Description у любой страницы, сохранить.
2. Открыть страницу на сайте → **Просмотр исходного кода** (Ctrl+U).
3. Внутри `<head>` найти блок между `<!-- Simple SEO Meta -->` и `<!-- /Simple SEO Meta -->` — там будут все метатеги.

## Безопасность

Плагин следует стандартам WordPress:

- запрет прямого доступа к файлу (`ABSPATH`);
- проверка **nonce** и прав пользователя (`current_user_can`) при сохранении;
- **санитизация** входных данных (`sanitize_text_field`, `esc_url_raw`);
- **экранирование** при выводе (`esc_attr`, `esc_url`).

## Технически

- Один класс, хуки: `add_meta_boxes`, `save_post`, `document_title_parts`, `wp_head`.
- Данные хранятся в `post_meta`.
- Требования: WordPress 5.8+, PHP 7.4+.

## Лицензия

GPL-2.0-or-later.

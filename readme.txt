
=== Auto Translate Posts for Multilingual ===
Contributors: sergeyvladimirovich
Tags: translation, multilingual, auto translate, posts, russian to english
Requires at least: 6.0
Tested up to: 6.8.2
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically creates translated posts in English when publishing content in Russian language.

== Description ==

WordPress plugin that automatically detects Russian-language content and creates English translations upon publication. Supports multiple translation services, copies metadata, taxonomies, and featured images.

= Key Features =

* Automatic post translation on publish
* Support for DeepL, Google Translate, and Yandex Translate API
* Metadata, categories, and tags preservation
* Featured image copying
* Language suffix added to URLs (e.g., -en)
* Configurable for different post types
* Full compatibility with WordPress 6.82+ and PHP 8.0+
* Secure code with proper escaping and data sanitization

= Translation Services Support =

* **DeepL API** - High-quality translations (recommended)
* **Google Translate API** - Generous free tier available
* **Yandex Translate API** - Optimized for CIS regions

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to Settings → Auto Translate
4. Configure your API key and translation service
5. Save settings

== API Setup Instructions ==

= DeepL API =

1. Visit [DeepL Pro](https://www.deepl.com/pro)
2. Register and choose a suitable plan
3. Obtain API key from your account
4. Pricing: from €5.99/month (500,000 characters)
5. [DeepL API Documentation](https://www.deepl.com/docs-api)

= Google Cloud Translation API =

1. Create account at [Google Cloud Platform](https://cloud.google.com)
2. Enable [Translation API](https://console.cloud.google.com/marketplace/product/google/translate.googleapis.com)
3. Create API key in Credentials section
4. Setup billing (first 500,000 characters free monthly)
5. [Google Translate API Documentation](https://cloud.google.com/translate/docs)

= Yandex Translate API =

1. Register at [Yandex Cloud](https://cloud.yandex.ru)
2. Activate [Translate API](https://cloud.yandex.ru/services/translate)
3. Get API key in IAM section
4. Free limit: 1,000,000 characters monthly
5. [Yandex Translate API Documentation](https://cloud.yandex.ru/docs/translate/)

== Frequently Asked Questions ==

= Which translation service is best? =

DeepL provides highest quality translations, Google Translate offers generous free tier, Yandex Translate works well in CIS countries.

= Does the plugin work with custom post types? =

Yes, you can select any public post types in plugin settings.

= How to add support for other languages? =

Current version supports only Russian to English translation. For multilingual support consider specialized plugins like WPML or Polylang.

= What if translation doesn't work? =

1. Verify API key correctness
2. Ensure sufficient funds (for paid services)
3. Check WordPress error log for diagnostics

== Changelog ==

= 1.0.0 =
* Initial plugin release
* DeepL, Google Translate, Yandex Translate support
* Automatic Russian language detection
* Metadata and taxonomies copying
* Security enhancements
* WordPress 6.8 compatibility

== Upgrade Notice ==

= 1.0.0 =
Initial release. Requires PHP 8.0+ and WordPress 6.0+.

== Important Information ==

= Usage Costs =

Using translation API services may incur costs. Review pricing before use:

* [DeepL Pricing](https://www.deepl.com/pro#pricing)
* [Google Translate Pricing](https://cloud.google.com/translate/pricing)
* [Yandex Translate Pricing](https://cloud.yandex.ru/docs/translate/pricing)

= Privacy Policy =

Plugin sends post content to external services for translation. Ensure this complies with your privacy policy and API terms of service.

== Support ==

For support and troubleshooting:

1. Verify API service settings
2. Ensure WordPress and PHP version compatibility
3. Check server error logs

== License ==

This plugin is licensed under GPL v2 or later.

== Additional Links ==

* [WordPress Plugin Development Handbook](https://developer.wordpress.org/plugins/)
* [DeepL API Documentation](https://www.deepl.com/docs-api)
* [Google Cloud Translation API](https://cloud.google.com/translate/docs)
* [Yandex Cloud Translate API](https://cloud.yandex.ru/docs/translate/)


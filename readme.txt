=== Business Email Field for WPForms ===
Contributors: nikunj8866
Tags: wpforms, email validation, business email, lead generation, disposable email
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Require a business or work email in WPForms. Blocks Gmail, Yahoo, Outlook and 37,000+ free and disposable email domains.

== Description ==

Business Email Field for WPForms adds a **Business Email Only** option to the WPForms Email field, so visitors must enter a work or company email address. Turn it on, and the field blocks Gmail, Yahoo, Outlook, Mailinator and other free, personal and temporary (disposable) email addresses.

Use it on B2B lead forms, demo requests, quote requests and trial sign-ups, where a free email address tells you nothing about the company behind the lead.

It is still the standard WPForms Email field, so notifications, smart tags, confirmation, entries and marketing integrations keep working as before.

= Features =

* A **Business Email Only** toggle on every Email field, in WPForms Lite and WPForms Pro.
* Over 37,000 free, personal and temporary email domains blocked out of the box. No list to type in.
* An **Always Allow** list per field, for the personal domains you do want to accept.
* An error message you can set for the whole site in **WPForms > Settings > Validation**, or per field.
* Works with email confirmation, AJAX submissions and WPForms' own Allowlist / Denylist.
* Developer hooks to allow or block domains for the whole site, one form or one field.
* No settings page of its own, no database tables, no front-end CSS or JavaScript and no external requests.

= Business Email Pro =

This plugin is complete and free. [Business Email Pro](https://nikunj8866.github.io/business-email/) is an optional paid add-on that adds:

* Typo suggestions: "Did you mean jo@gmail.com?" for mistyped domains such as gmial.com or acme.con.
* A real-domain check that rejects domains that can't receive email.
* Soft mode: accept personal addresses and label each lead "Business email" or "Personal email" in the notification email.
* Site-wide allow and block lists, and a blocked-domain list that updates every week.

= What it does not do =

The plugin checks the domain of an email address against a list. It does not check that the address exists, that the mailbox can receive mail, or that the person works for the company. A domain that is not on the list is not guaranteed to be a business domain.

Domain matching is exact: a rule for `example.com` does not cover `mail.example.com`. Internationalized domain names are checked in their Punycode form (`xn--...`).

The check runs on the server when the form is submitted, not while the visitor types.

= Privacy =

The plugin does not store, log or send submitted email addresses anywhere. It makes no external HTTP requests.

= Credits =

The predefined blocked-domain list combines:

* [free-email-domains](https://github.com/Kikobeats/free-email-domains) by Microlink, MIT License.
* [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains), CC0 1.0.
* Additional email alias and regional provider domains maintained by this plugin.

The full MIT License notice is included in the plugin's `blocked-domains.php` data file.

WPForms is a trademark of its owners. This plugin is not affiliated with or endorsed by WPForms.

== Installation ==

1. Install and activate [WPForms Lite](https://wordpress.org/plugins/wpforms-lite/) or WPForms Pro, version 1.9.1 or later.
2. Install and activate this plugin from **Plugins > Add New**, or upload the `business-email-field-for-wpforms` folder to `/wp-content/plugins/`.
3. Edit a form, click an **Email** field and turn on **Business Email Only** in its **General** options.
4. Save the form.

== Frequently Asked Questions ==

= How do I allow Gmail (or another blocked domain) on one field? =

Click the Email field, open **Advanced** and add the domain to **Business Email: Always Allow**, one domain per line.

= How do I change the error message? =

For every form: **WPForms > Settings > Validation > Business Email**.

For one field: click the Email field, open **Advanced** and fill in **Business Email: Error Message**.

= Does it replace WPForms' Allowlist / Denylist? =

No, they work together. WPForms checks its own Allowlist / Denylist first; this plugin then checks the address against the blocked-domain list. Use WPForms' Denylist to block extra domains on one field.

= Can I use different rules on different forms? =

Yes. Use the form and field filters described under **Developer hooks**. A field rule beats a form rule, and a form rule beats a global rule.

= Does it work with WPForms Pro? =

Yes. It works with WPForms Lite and WPForms Pro. Because the two have different plugin slugs, WordPress cannot install WPForms for you: install one of them first. If WPForms is missing or older than 1.9.1, the plugin does nothing and shows a notice to administrators.

= What happens to my forms if I deactivate the plugin? =

The Email fields go back to accepting any valid address. Your settings stay in the forms and work again if you reactivate the plugin.

== Screenshots ==

1. A Gmail address is rejected with a clear message when the form is submitted.
2. The Business Email Only toggle in the Email field's General options.
3. The Always Allow list and per-field error message in the Email field's Advanced options.
4. The Business Email message in WPForms > Settings > Validation.

== Developer hooks ==

= Domain lists =

Each list filter receives an array of domains and must return an array. Returned domains are lowercased and checked; invalid entries are ignored. If a filter returns something that is not an array, the unfiltered list is used. Lists are built once per request, during validation only, and only for Email fields with Business Email Only turned on.

* `befwpf_blocked_domains( array $domains )` - global blocked domains. Starts with the predefined list.
* `befwpf_allowed_domains( array $domains )` - global allowed domains. Starts empty.
* `befwpf_form_blocked_domains( array $domains, int $form_id )` - blocked domains for one form. Starts empty.
* `befwpf_form_allowed_domains( array $domains, int $form_id )` - allowed domains for one form. Starts empty.
* `befwpf_field_blocked_domains( array $domains, int $form_id, int $field_id )` - blocked domains for one field. Starts empty.
* `befwpf_field_allowed_domains( array $domains, int $form_id, int $field_id )` - allowed domains for one field. Starts with the field's **Always Allow** list.

Rules are checked field first, then form, then global. In each scope, an allowed domain wins over a blocked domain. The first match decides.

Allow Gmail on every form:

`
add_filter( 'befwpf_allowed_domains', function ( $domains ) {
	$domains[] = 'gmail.com';
	return $domains;
} );
`

Allow Gmail on form 123 only:

`
add_filter( 'befwpf_form_allowed_domains', function ( $domains, $form_id ) {
	if ( 123 === (int) $form_id ) {
		$domains[] = 'gmail.com';
	}
	return $domains;
}, 10, 2 );
`

= Final validation =

`befwpf_validate_business_email( bool $is_valid, string $email, string $domain, int $form_id, int $field_id )`

Runs after the domain rules, only for non-empty, well-formed addresses. Return `true` to accept or `false` to reject. The result is cast to a boolean.

= Messages =

Each message filter receives `( string $message, string $email, string $domain, int $form_id, int $field_id )` and runs once, only when that error is shown. HTML tags are stripped. An empty or non-string return value falls back to the unfiltered message.

* `befwpf_blocked_domain_message` - a domain rule blocked the domain. `$message` is the field's message, or the Settings > Validation message. Default: "Please use your business email address. Personal email providers are not accepted."
* `befwpf_validation_message` - `befwpf_validate_business_email` rejected a domain that no rule blocked. Same starting message.
* `befwpf_invalid_email_message` - WPForms accepted the address but its domain cannot be checked, for example a domain without a top-level domain. `$domain` is empty. Starts with WPForms' own email message.

= Action =

`befwpf_after_validate_business_email( string $domain, string $result, int $form_id, int $field_id )`

Fires once after each checked field, for logging or integrations. It does not fire for empty values or for fields WPForms already rejected, and never receives the email address. `$result` is one of `valid`, `invalid`, `blocked` or `rejected`. `$domain` is empty for `invalid`.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.

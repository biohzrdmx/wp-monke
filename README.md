# wp-monke

Yet another Mailchimp integration, but this time for developers

## Usage

Just copy/upload `monke.php` to `wp-content/mu-plugins` and you're set.

Now open your `wp-config.php` file and add the following constants:


```php
define( 'MAILCHIMP_API_KEY', 'xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx-usXX' );
define( 'MAILCHIMP_DATACENTER', 'usXX' );
define( 'MAILCHIMP_AUDIENCE', '1234567890' );
```

A new **Mailchimp** menu will appear under **Settings**, click it to access the plugin; from there you can check the status of the connection.

It should display a green "Connected" indicator, otherwise the credentials are either not properly set or they're invalid.

Next you should see your audience data: name, number of contacts and subscription link.

Finally you will find an example snippet, which goes like this:

```php
$email = 'chiefwiggum@example.com';
$fields = [
    'FNAME' => 'Clancy',
    'LNAME' => 'Wiggum',
    'PHONE' => '213-555-0123'
];
$tags = ['newsletter', 'landing'];
$result = $wp_mailchimp->subscribe($email, $fields, $tags);
```

And that is the _for developers_ part of this plugin: there aren't any forms already built for you, you must create them and wire them with the plugin, ideally using WordPress' `admin-ajax.php`.

This gives you maximum flexibility as you can handle the response, errors, etc.: I wrote this plugin because I don't like to use form plugins and I wanted a simple, lightweight Mailchimp integration, so here it is.

## Issues

If you have any problem with the plugin please don't hesitate and open an issue and include as much data as possible about your environment: WordPress version, WPGraphQL version, server type/version, OS, etc.

## Licensing

MIT licensed

Copyright &copy; 2026 biohzrdmx.

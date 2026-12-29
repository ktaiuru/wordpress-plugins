<?php
/**
 * Known outside services. Each key is a domain; it matches that domain and any subdomain.
 * Values: service, company, country where the company is based, purpose.
 * "Based in" is the company's home country, which decides which country's laws can reach the data.
 * The servers themselves may be elsewhere.
 *
 * Note for reviewers: these are domain names used only as lookup keys, to name the
 * service behind a request the plugin has detected. Nothing is loaded from them;
 * the plugin does not integrate with any AI provider or other service listed here, and
 * enqueues only its own bundled assets/wherdago.css and assets/wherdago.js.
 *
 * @package where-data-goes
 */

defined( 'ABSPATH' ) || exit;

return array(
	// Google.
	'fonts.googleapis.com'               => array( 'Google Fonts', 'Google LLC', 'United States', 'Fonts' ),
	'fonts.gstatic.com'                  => array( 'Google Fonts', 'Google LLC', 'United States', 'Fonts' ),
	'googletagmanager.com'               => array( 'Google Tag Manager', 'Google LLC', 'United States', 'Analytics and tracking' ),
	'google-analytics.com'               => array( 'Google Analytics', 'Google LLC', 'United States', 'Analytics and tracking' ),
	'analytics.google.com'               => array( 'Google Analytics', 'Google LLC', 'United States', 'Analytics and tracking' ),
	'doubleclick.net'                    => array( 'Google advertising', 'Google LLC', 'United States', 'Advertising and tracking' ),
	'googlesyndication.com'              => array( 'Google AdSense', 'Google LLC', 'United States', 'Advertising and tracking' ),
	'googleadservices.com'               => array( 'Google Ads', 'Google LLC', 'United States', 'Advertising and tracking' ),
	'ajax.googleapis.com'                => array( 'Google Hosted Libraries', 'Google LLC', 'United States', 'Code library (CDN)' ),
	'maps.googleapis.com'                => array( 'Google Maps', 'Google LLC', 'United States', 'Maps' ),
	'maps.gstatic.com'                   => array( 'Google Maps', 'Google LLC', 'United States', 'Maps' ),
	'generativelanguage.googleapis.com'  => array( 'Google Gemini API', 'Google LLC', 'United States', 'AI service' ),
	'googleapis.com'                     => array( 'Google APIs', 'Google LLC', 'United States', 'Google service' ),
	'gstatic.com'                        => array( 'Google static content', 'Google LLC', 'United States', 'Google service' ),
	'google.com'                         => array( 'Google', 'Google LLC', 'United States', 'Google service (often reCAPTCHA)' ),
	'recaptcha.net'                      => array( 'Google reCAPTCHA', 'Google LLC', 'United States', 'Spam protection' ),
	'youtube.com'                        => array( 'YouTube', 'Google LLC', 'United States', 'Video' ),
	'youtube-nocookie.com'               => array( 'YouTube (privacy-enhanced mode)', 'Google LLC', 'United States', 'Video' ),
	'ytimg.com'                          => array( 'YouTube images', 'Google LLC', 'United States', 'Video' ),
	'googlevideo.com'                    => array( 'YouTube video', 'Google LLC', 'United States', 'Video' ),
	'googleusercontent.com'              => array( 'Google user content', 'Google LLC', 'United States', 'Google service' ),
	'smtp.gmail.com'                     => array( 'Gmail', 'Google LLC', 'United States', 'Email' ),
	'gmail.com'                          => array( 'Gmail', 'Google LLC', 'United States', 'Email' ),

	// Microsoft.
	'clarity.ms'                         => array( 'Microsoft Clarity', 'Microsoft Corporation', 'United States', 'Analytics and session recording' ),
	'bat.bing.com'                       => array( 'Microsoft Advertising', 'Microsoft Corporation', 'United States', 'Advertising and tracking' ),
	'licdn.com'                          => array( 'LinkedIn', 'Microsoft Corporation (LinkedIn)', 'United States', 'Advertising and tracking' ),
	'linkedin.com'                       => array( 'LinkedIn', 'Microsoft Corporation (LinkedIn)', 'United States', 'Social media' ),
	'smtp.office365.com'                 => array( 'Microsoft 365 email', 'Microsoft Corporation', 'United States', 'Email' ),
	'outlook.office365.com'              => array( 'Microsoft 365 email', 'Microsoft Corporation', 'United States', 'Email' ),
	'smtp-mail.outlook.com'              => array( 'Outlook.com email', 'Microsoft Corporation', 'United States', 'Email' ),
	'openai.azure.com'                   => array( 'Azure OpenAI', 'Microsoft Corporation', 'United States', 'AI service' ),

	// Meta, X and other social media.
	'facebook.net'                       => array( 'Facebook / Meta Pixel', 'Meta Platforms, Inc.', 'United States', 'Advertising and tracking' ),
	'facebook.com'                       => array( 'Facebook', 'Meta Platforms, Inc.', 'United States', 'Social media' ),
	'fbcdn.net'                          => array( 'Facebook content', 'Meta Platforms, Inc.', 'United States', 'Social media' ),
	'instagram.com'                      => array( 'Instagram', 'Meta Platforms, Inc.', 'United States', 'Social media' ),
	'cdninstagram.com'                   => array( 'Instagram content', 'Meta Platforms, Inc.', 'United States', 'Social media' ),
	'twitter.com'                        => array( 'X (Twitter)', 'X Corp.', 'United States', 'Social media' ),
	'twimg.com'                          => array( 'X (Twitter) content', 'X Corp.', 'United States', 'Social media' ),
	'x.com'                              => array( 'X (Twitter)', 'X Corp.', 'United States', 'Social media' ),
	'tiktok.com'                         => array( 'TikTok', 'TikTok Pte. Ltd. (ByteDance)', 'Singapore', 'Social media and tracking' ),
	'pinterest.com'                      => array( 'Pinterest', 'Pinterest, Inc.', 'United States', 'Social media' ),
	'vimeo.com'                          => array( 'Vimeo', 'Vimeo, Inc.', 'United States', 'Video' ),
	'vimeocdn.com'                       => array( 'Vimeo', 'Vimeo, Inc.', 'United States', 'Video' ),
	'soundcloud.com'                     => array( 'SoundCloud', 'SoundCloud Global Limited', 'Germany', 'Audio' ),
	'spotify.com'                        => array( 'Spotify', 'Spotify AB', 'Sweden', 'Audio' ),

	// WordPress and Automattic.
	'api.wordpress.org'                  => array( 'WordPress.org updates', 'WordPress.org', 'United States', 'Updates and plugin information' ),
	'downloads.wordpress.org'            => array( 'WordPress.org downloads', 'WordPress.org', 'United States', 'Updates' ),
	's.w.org'                            => array( 'WordPress.org (emoji and images)', 'WordPress.org', 'United States', 'Images' ),
	'wordpress.org'                      => array( 'WordPress.org', 'WordPress.org', 'United States', 'Updates and plugin information' ),
	'wordpress.com'                      => array( 'WordPress.com', 'Automattic Inc.', 'United States', 'Jetpack and WordPress.com services' ),
	'wp.com'                             => array( 'Jetpack / WordPress.com', 'Automattic Inc.', 'United States', 'Statistics, images and site services' ),
	'gravatar.com'                       => array( 'Gravatar', 'Automattic Inc.', 'United States', 'Profile pictures' ),
	'akismet.com'                        => array( 'Akismet', 'Automattic Inc.', 'United States', 'Spam protection' ),
	'jetpack.com'                        => array( 'Jetpack', 'Automattic Inc.', 'United States', 'Site services' ),

	// Content delivery networks and code libraries.
	'cloudflare.com'                     => array( 'Cloudflare', 'Cloudflare, Inc.', 'United States', 'Content delivery and security' ),
	'cloudflareinsights.com'             => array( 'Cloudflare Web Analytics', 'Cloudflare, Inc.', 'United States', 'Analytics' ),
	'cdnjs.cloudflare.com'               => array( 'cdnjs', 'Cloudflare, Inc.', 'United States', 'Code library (CDN)' ),
	'challenges.cloudflare.com'          => array( 'Cloudflare Turnstile', 'Cloudflare, Inc.', 'United States', 'Spam protection' ),
	'jsdelivr.net'                       => array( 'jsDelivr', 'Prospect One', 'Poland', 'Code library (CDN)' ),
	'unpkg.com'                          => array( 'unpkg', 'unpkg (community project)', 'United States', 'Code library (CDN)' ),
	'code.jquery.com'                    => array( 'jQuery CDN', 'OpenJS Foundation', 'United States', 'Code library (CDN)' ),
	'fontawesome.com'                    => array( 'Font Awesome', 'Fonticons, Inc.', 'United States', 'Icons' ),
	'typekit.net'                        => array( 'Adobe Fonts', 'Adobe Inc.', 'United States', 'Fonts' ),
	'bunny.net'                          => array( 'Bunny CDN / Fonts', 'BunnyWay d.o.o.', 'Slovenia', 'Content delivery and fonts' ),
	'b-cdn.net'                          => array( 'Bunny CDN', 'BunnyWay d.o.o.', 'Slovenia', 'Content delivery' ),
	'fastly.net'                         => array( 'Fastly', 'Fastly, Inc.', 'United States', 'Content delivery' ),
	'cloudfront.net'                     => array( 'Amazon CloudFront', 'Amazon Web Services, Inc.', 'United States', 'Content delivery' ),
	'amazonaws.com'                      => array( 'Amazon Web Services', 'Amazon Web Services, Inc.', 'United States', 'Cloud service' ),

	// Analytics and marketing.
	'hotjar.com'                         => array( 'Hotjar', 'Hotjar Ltd', 'Malta', 'Analytics and session recording' ),
	'plausible.io'                       => array( 'Plausible Analytics', 'Plausible Insights OÜ', 'Estonia', 'Analytics' ),
	'usefathom.com'                      => array( 'Fathom Analytics', 'Conva Ventures Inc.', 'Canada', 'Analytics' ),
	'matomo.cloud'                       => array( 'Matomo Cloud', 'InnoCraft Ltd', 'New Zealand', 'Analytics' ),
	'hs-scripts.com'                     => array( 'HubSpot', 'HubSpot, Inc.', 'United States', 'Marketing and tracking' ),
	'hubspot.com'                        => array( 'HubSpot', 'HubSpot, Inc.', 'United States', 'Marketing and tracking' ),
	'list-manage.com'                    => array( 'Mailchimp', 'Intuit Inc. (Mailchimp)', 'United States', 'Newsletter' ),
	'chimpstatic.com'                    => array( 'Mailchimp', 'Intuit Inc. (Mailchimp)', 'United States', 'Newsletter' ),
	'mailchimp.com'                      => array( 'Mailchimp', 'Intuit Inc. (Mailchimp)', 'United States', 'Newsletter' ),
	'mailerlite.com'                     => array( 'MailerLite', 'MailerLite UAB', 'Lithuania', 'Newsletter' ),
	'mlcdn.com'                          => array( 'MailerLite', 'MailerLite UAB', 'Lithuania', 'Newsletter' ),
	'brevo.com'                          => array( 'Brevo', 'Sendinblue SAS (Brevo)', 'France', 'Newsletter and email' ),
	'sendinblue.com'                     => array( 'Brevo', 'Sendinblue SAS (Brevo)', 'France', 'Newsletter and email' ),
	'campaignmonitor.com'                => array( 'Campaign Monitor', 'Marigold', 'United States', 'Newsletter' ),
	'createsend.com'                     => array( 'Campaign Monitor', 'Marigold', 'United States', 'Newsletter' ),
	'convertkit.com'                     => array( 'Kit (ConvertKit)', 'ConvertKit LLC', 'United States', 'Newsletter' ),
	'onesignal.com'                      => array( 'OneSignal', 'OneSignal, Inc.', 'United States', 'Push notifications' ),

	// Email sending.
	'sendgrid.net'                       => array( 'SendGrid', 'Twilio Inc.', 'United States', 'Email' ),
	'mailgun.org'                        => array( 'Mailgun', 'Mailgun Technologies, Inc. (Sinch)', 'United States', 'Email' ),
	'mailgun.net'                        => array( 'Mailgun', 'Mailgun Technologies, Inc. (Sinch)', 'United States', 'Email' ),
	'postmarkapp.com'                    => array( 'Postmark', 'ActiveCampaign, LLC', 'United States', 'Email' ),
	'mandrillapp.com'                    => array( 'Mandrill', 'Intuit Inc. (Mailchimp)', 'United States', 'Email' ),
	'smtp2go.com'                        => array( 'SMTP2GO', 'SMTP2GO Ltd', 'New Zealand', 'Email' ),
	'zoho.com'                           => array( 'Zoho', 'Zoho Corporation', 'India', 'Email and business software' ),

	// Payments, forms, chat, spam protection.
	'stripe.com'                         => array( 'Stripe', 'Stripe, Inc.', 'United States', 'Payments' ),
	'paypal.com'                         => array( 'PayPal', 'PayPal Holdings, Inc.', 'United States', 'Payments' ),
	'paypalobjects.com'                  => array( 'PayPal', 'PayPal Holdings, Inc.', 'United States', 'Payments' ),
	'square.com'                         => array( 'Square', 'Block, Inc.', 'United States', 'Payments' ),
	'hcaptcha.com'                       => array( 'hCaptcha', 'Intuition Machines, Inc.', 'United States', 'Spam protection' ),
	'tawk.to'                            => array( 'tawk.to', 'tawk.to inc.', 'United States', 'Live chat' ),
	'intercom.io'                        => array( 'Intercom', 'Intercom, Inc.', 'United States', 'Live chat' ),
	'crisp.chat'                         => array( 'Crisp', 'Crisp IM SAS', 'France', 'Live chat' ),
	'calendly.com'                       => array( 'Calendly', 'Calendly LLC', 'United States', 'Bookings' ),
	'typeform.com'                       => array( 'Typeform', 'Typeform SL', 'Spain', 'Forms' ),
	'jotform.com'                        => array( 'Jotform', 'Jotform Inc.', 'United States', 'Forms' ),
	'zoom.us'                            => array( 'Zoom', 'Zoom Communications, Inc.', 'United States', 'Video meetings' ),

	// AI services.
	'api.openai.com'                     => array( 'OpenAI API', 'OpenAI', 'United States', 'AI service' ),
	'openai.com'                         => array( 'OpenAI', 'OpenAI', 'United States', 'AI service' ),
	'api.anthropic.com'                  => array( 'Anthropic API (Claude)', 'Anthropic PBC', 'United States', 'AI service' ),
	'api.mistral.ai'                     => array( 'Mistral AI API', 'Mistral AI', 'France', 'AI service' ),
	'api.cohere.com'                     => array( 'Cohere API', 'Cohere Inc.', 'Canada', 'AI service' ),

	// Maps.
	'mapbox.com'                         => array( 'Mapbox', 'Mapbox, Inc.', 'United States', 'Maps' ),
	'openstreetmap.org'                  => array( 'OpenStreetMap', 'OpenStreetMap Foundation', 'United Kingdom', 'Maps' ),
);

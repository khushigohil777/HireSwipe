<?php
// Copy this file to config/local.php and add your own provider credentials.
// Never upload real secrets to a public repository or include them in a public assignment ZIP.
// Google OAuth: create OAuth 2.0 Web application credentials.
// Redirect URI: http://localhost/HireSwipe/oauth-callback.php
putenv('HIRESWIPE_GOOGLE_CLIENT_ID=YOUR_GOOGLE_CLIENT_ID');
putenv('HIRESWIPE_GOOGLE_CLIENT_SECRET=YOUR_GOOGLE_CLIENT_SECRET');
// Facebook Login: create an app and enable the Facebook Login product.
putenv('HIRESWIPE_FACEBOOK_APP_ID=YOUR_FACEBOOK_APP_ID');
putenv('HIRESWIPE_FACEBOOK_APP_SECRET=YOUR_FACEBOOK_APP_SECRET');
// Twilio Verify/SMS: use an approved sender and credentials for your account.
putenv('HIRESWIPE_TWILIO_SID=YOUR_TWILIO_ACCOUNT_SID');
putenv('HIRESWIPE_TWILIO_TOKEN=YOUR_TWILIO_AUTH_TOKEN');
putenv('HIRESWIPE_TWILIO_FROM=YOUR_TWILIO_PHONE_NUMBER');
// Google Maps JavaScript API key (Maps JavaScript API + Geocoding API enabled).
putenv('HIRESWIPE_GOOGLE_MAPS_KEY=YOUR_GOOGLE_MAPS_API_KEY');

# Google Maps setup

1. Open https://console.cloud.google.com, create a project and enable billing.
2. APIs & Services > Library: enable **Maps JavaScript API**.
3. APIs & Services > Credentials > Create credentials > API key.
4. Restrict the key. It is visible in the browser, so this is required.
   - Application restrictions: Websites. Add `http://localhost/*` for development and your real domain, for example `https://parkwise.example.com/*`.
   - API restrictions: Maps JavaScript API only.
   - Use separate keys for development and production, and set a daily quota and budget alert.
5. Google Maps Platform > Map management: create a map ID (JavaScript, Vector or Raster). `DEMO_MAP_ID` works for development.
6. Copy `config/config.local.example.php` to `config/config.local.php` (git-ignored) and fill in:

       'google_maps_key' => 'YOUR_KEY',
       'google_maps_map_id' => 'YOUR_MAP_ID',

Browsers share the visitor's location only on `https://` or `localhost`.
Without a key, or when Google rejects it or cannot be reached, pages show a notice with the location list and Directions links.

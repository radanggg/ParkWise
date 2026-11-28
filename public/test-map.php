
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ParkWise - Interactive Map Test</title>

    <!-- LEAFLET CSS -->
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <!-- MAPTILER SDK CSS -->
    <link
        rel="stylesheet"
        href="https://cdn.maptiler.com/maptiler-sdk-js/v3.9.0/maptiler-sdk.css"
    >

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
        }

        h2 {
            margin: 0;
            padding: 20px;
            color: #0a4988;
            background: white;
        }

        #map {
            width: 100%;
            height: 600px;
            background: #e5e7eb;
        }

        #map-status {
            padding: 12px 20px;
            background: white;
            color: #333;
            font-size: 14px;
        }

        #location-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
            padding: 0 20px 14px;
            background: white;
            font-size: 14px;
        }

        #locate-button {
            min-height: 44px;
            padding: 0 18px;
            border: 0;
            border-radius: 8px;
            background: #0a4988;
            color: white;
            font: inherit;
            font-weight: bold;
            cursor: pointer;
        }

        #locate-button:disabled {
            opacity: .6;
            cursor: wait;
        }

        .customer-dot {
            border: 3px solid white;
            border-radius: 50%;
            background: #1d5fd1;
            box-shadow: 0 0 6px rgba(0, 0, 0, .5);
        }
    </style>

    <!-- LEAFLET JAVASCRIPT -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- MAPTILER SDK -->
    <script src="https://cdn.maptiler.com/maptiler-sdk-js/v3.9.0/maptiler-sdk.umd.min.js"></script>

    <!-- MAPTILER LEAFLET PLUGIN -->
    <script src="https://cdn.maptiler.com/leaflet-maptilersdk/v4.1.1/leaflet-maptilersdk.umd.min.js"></script>

</head>

<body>

    <h2>ParkWise Interactive Map</h2>

    <div id="map-status">
        Initializing map...
    </div>

    <div id="location-bar">
        <button type="button" id="locate-button">Use my location</button>
        <span id="location-status" role="status"></span>
    </div>

    <div id="map"></div>

    <script>
        const apiKey = 'g7r0wtuP5jzEZrfNk77M';
        const statusElement = document.getElementById('map-status');

        function showError(message) {
            console.error(message);
            statusElement.textContent = message;
            statusElement.style.color = 'red';
        }

        if (typeof L === 'undefined') {
            showError('ERROR: Leaflet failed to load.');
            throw new Error('Leaflet is unavailable.');
        }

        if (typeof maptilersdk === 'undefined') {
            showError('ERROR: MapTiler SDK failed to load.');
            throw new Error('MapTiler SDK is unavailable.');
        }

        const map = L.map('map', {
            center: [12.8797, 121.7740],
            zoom: 6,
            zoomControl: true
        });

        const plugin =
            L.maptiler ||
            window.leafletmaptilersdk;

        if (!plugin) {
            showError(
                'ERROR: MapTiler Leaflet plugin failed to load. ' +
                'Check your internet connection and browser console.'
            );

            throw new Error('MapTiler Leaflet plugin unavailable.');
        }

        const createMapLayer =
            plugin.maptilerLayer;

        if (typeof createMapLayer !== 'function') {
            showError('ERROR: MapTiler layer function is unavailable.');

            throw new Error('maptilerLayer function unavailable.');
        }

        const mapLayer = createMapLayer({
            apiKey: apiKey,
            style: plugin.MapStyle.STREETS,
            language: plugin.Language.ENGLISH
        });

        mapLayer.addTo(map);

        const parkingMarker = L.marker([
            7.0731,
            125.6128
        ]).addTo(map);

        parkingMarker.bindPopup(`
            <div style="min-width:180px;">
                <strong>ParkWise Sample Parking</strong>
                <hr>
                Available: 25 spaces<br>
                Rate: ₱30/hour
            </div>
        `);

        map.on('click', function(event) {

            const latitude = event.latlng.lat;
            const longitude = event.latlng.lng;

            L.popup()
                .setLatLng(event.latlng)
                .setContent(`
                    <strong>Selected Location</strong><br>
                    Latitude: ${latitude.toFixed(6)}<br>
                    Longitude: ${longitude.toFixed(6)}
                `)
                .openOn(map);

        });

        // ---- Customer location (from the device) ----

        const locateButton = document.getElementById('locate-button');
        const locationStatus = document.getElementById('location-status');
        let customerMarker = null;
        let accuracyCircle = null;

        function showLocationMessage(message, isError) {
            locationStatus.textContent = message;
            locationStatus.style.color = isError ? '#b42323' : '#333';
        }

        function showCustomerLocation(position) {
            const point = [position.coords.latitude, position.coords.longitude];
            const accuracy = Math.round(position.coords.accuracy);

            if (!customerMarker) {
                accuracyCircle = L.circle(point, {
                    radius: accuracy,
                    color: '#1d5fd1',
                    weight: 1,
                    fillOpacity: 0.12,
                    interactive: false
                }).addTo(map);

                customerMarker = L.marker(point, {
                    icon: L.divIcon({ className: 'customer-dot', iconSize: [20, 20] }),
                    title: 'Your location',
                    zIndexOffset: 1000
                }).addTo(map).bindPopup('You are here');
            }

            customerMarker.setLatLng(point);
            accuracyCircle.setLatLng(point).setRadius(accuracy);
            map.fitBounds(accuracyCircle.getBounds(), { maxZoom: 16 });

            locateButton.disabled = false;
            showLocationMessage(
                'Location found, accurate to about ' +
                (accuracy < 1000 ? accuracy + ' m.' : (accuracy / 1000).toFixed(1) + ' km.')
            );
        }

        function showLocationError(error) {
            locateButton.disabled = false;
            showLocationMessage({
                1: 'Location permission is blocked. Allow location for this site in your browser, then try again.',
                2: 'Your device could not determine its location. Turn on location services, then try again.',
                3: 'Finding your location took too long. Please try again.'
            }[error.code] || 'Your location could not be determined.', true);
        }

        function locateCustomer() {
            if (!window.isSecureContext) {
                showLocationMessage('Location needs a secure address (https:// or localhost).', true);
                return;
            }

            if (!navigator.geolocation) {
                showLocationMessage('This browser does not support location.', true);
                return;
            }

            locateButton.disabled = true;
            showLocationMessage('Finding your location...');

            navigator.geolocation.getCurrentPosition(showCustomerLocation, function(error) {
                if (error.code !== 3) {
                    showLocationError(error);
                    return;
                }

                // GPS was too slow: accept a quicker, less precise position.
                navigator.geolocation.getCurrentPosition(showCustomerLocation, showLocationError, {
                    enableHighAccuracy: false,
                    timeout: 10000,
                    maximumAge: 60000
                });
            }, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            });
        }

        locateButton.addEventListener('click', locateCustomer);
        locateCustomer();

        mapLayer.on('ready', function() {

            console.log('MapTiler map loaded successfully!');

            statusElement.textContent =
                'ParkWise map loaded successfully.';

            statusElement.style.color = 'green';

        });

        mapLayer.on('error', function(error) {

            console.error('MapTiler rendering error:', error);

            showError(
                'MapTiler encountered an error. ' +
                'Check your API key and browser console.'
            );

        });

    </script>

</body>
</html>

<?php
$ch = curl_init();
$heatPoints = [];
$sattelite = ["VIIRS_NOAA21_NRT", "VIIRS_NOAA20_NRT", "VIIRS_SNPP_NRT", "MODIS_NRT"];
foreach ($sattelite as $s) {
  curl_setopt($ch, CURLOPT_URL, "https://firms.modaps.eosdis.nasa.gov/api/area/csv/0a71a8a396ac9125b8ca165bb121b102/$s/39.0,38.0,51.3,45.0/5");
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CAINFO, 'C:/Program Files/Ampps/php82/extras/ssl/cacert.pem');

  $response = curl_exec($ch);

  if (curl_errno($ch)) {
    echo 'Error: ' . curl_error($ch);
  } else {
    $lines = explode("\n", trim($response));
    $header = str_getcsv(array_shift($lines));
    $hotspots = [];

    foreach ($lines as $line) {
      if (trim($line) === '')
        continue;
      $cols = str_getcsv($line);
      if (count($cols) !== count($header))
        continue;
      $row = array_combine($header, $cols);
      if (!isset($row['latitude'], $row['longitude'], $row['frp']))
        continue;

      $hotspots[] = [
        'lat' => (float) $row['latitude'],
        'lng' => (float) $row['longitude'],
        'frp' => (float) $row['frp'],
        'confidence' => $row['confidence'],
      ];
    }

    foreach ($hotspots as $h) {
      $weight = max(0.55, min(1.0, $h['frp'] / 15));
      $heatPoints[] = [$h['lat'], $h['lng'], $weight];
    }
  }
}

curl_close($ch);
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
  <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
  <script src="https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.1.4/leaflet-maplibre-gl.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/leaflet.heat@1.0.1/dist/leaflet-heat-global.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-velocity@2.1.4/dist/leaflet-velocity.min.css">
  <script src="https://cdn.jsdelivr.net/npm/leaflet-velocity@2.1.4/dist/leaflet-velocity.min.js"></script>

  <style>
    html, body {
      margin: 0;
      padding: 0;
      overflow: hidden;
      background-color: #0b0d10;
    }

    #map {
      width: 100vw;
      height: 100dvh;
    }

    #weather-tab {
      position: fixed;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      padding: 0 28px;
      box-sizing: border-box;
      top: -20%;
      left: 0px;
      z-index: 1000;
      width: 100%;
      height: 20%;
      background-color: rgba(10, 12, 16, 0.72);
      backdrop-filter: blur(16px) saturate(180%);
      -webkit-backdrop-filter: blur(16px) saturate(180%);
      border-bottom: 1px solid rgba(255, 255, 255, 0.12);
      color: white;
      font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      transition: top 0.3s ease;
    }

    #weather-tab.open {
      top: 0px;
    }

    .weather-controls {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      padding: 100px;
    }

    .weather-select {
      background-color: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.16);
      border-radius: 12px;
      color: white;
      font-size: 26px;
      padding: 10px 14px;
      outline: none;
      cursor: pointer;
    }

    .weather-select option {
      background-color: #111318;
      color: white;
    }

    #weather-info {
      display: flex;
      align-items: center;
      gap: 24px;
      flex-wrap: wrap;
    }

    .weather-temp {
      font-size: 32px;
      font-weight: 700;
    }

    .weather-meta {
      display: flex;
      gap: 16px;
      font-size: 15px;
      opacity: 0.9;
    }

    #aqi-info {
      display: flex;
      align-items: center;
      gap: 14px;
      padding-left: 20px;
      border-left: 1px solid rgba(255, 255, 255, 0.2);
    }

    .aqi-badge {
      font-size: 22px;
      font-weight: 700;
      padding: 6px 12px;
      border-radius: 10px;
      background-color: rgba(255, 255, 255, 0.08);
    }

    #weather-btn {
      transform: scale(1);
      background-color: rgba(10, 12, 16, 0.65);
      border: 1px solid rgba(255, 255, 255, 0.16);
      font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      z-index: 1000;
      border-radius: 15px;
      font-size: 22px;
      padding: 12px 24px;
      color: white;
      letter-spacing: 0.1em;
      backdrop-filter: blur(16px) saturate(180%);
      -webkit-backdrop-filter: blur(16px) saturate(180%);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.35);
      cursor: pointer;
      transition: transform 0.18s ease, background-color 0.18s ease;
    }

    #weather-btn:active {
      transform: scale(0.96);
    }

    #weather-btn:hover {
      background-color: rgba(255, 255, 255, 0.14);
      transform: scale(1.02);
    }

    #wind-btn {
      transform: scale(1);
      background-color: rgba(10, 12, 16, 0.65);
      border: 1px solid rgba(255, 255, 255, 0.16);
      font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      z-index: 1000;
      border-radius: 15px;
      font-size: 22px;
      padding: 12px 24px;
      color: white;
      letter-spacing: 0.1em;
      backdrop-filter: blur(16px) saturate(180%);
      -webkit-backdrop-filter: blur(16px) saturate(180%);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.35);
      cursor: pointer;
      transition: transform 0.18s ease, background-color 0.18s ease;
    }

    #wind-btn:active {
      transform: scale(0.96);
    }

    #wind-btn:hover {
      background-color: rgba(255, 255, 255, 0.14);
      transform: scale(1.02);
    }

    #header {
      position: fixed;
      top: 10px;
      right: 10px;
      z-index: 1000;
      display: flex;
      gap: 10px;
      transition: top 0.3s ease;
    }

    #header.open {
      top: calc(20% + 10px);
    }

    @media (max-width: 768px) {
      #weather-tab {
        top: 0;
        height: auto;
        max-height: 65dvh;
        overflow-y: auto;
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 16px;
        transform: translateY(-100%);
        transition: transform 0.3s ease;
      }

      #weather-tab.open {
        transform: translateY(0);
      }

      .weather-controls {
        padding: 0;
      }

      .weather-select {
        font-size: 16px;
        padding: 8px 12px;
      }

      #weather-info {
        gap: 12px;
      }

      .weather-temp {
        font-size: 26px;
      }

      #aqi-info {
        padding-left: 0;
        padding-top: 10px;
        border-left: none;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        width: 100%;
      }

      #weather-btn,
      #wind-btn {
        font-size: 16px;
        padding: 10px 16px;
      }
    }
  </style>
</head>

<body>
  <div id="map"></div>
  <div id="header">
    <div id="weather-tab">
      <div class="weather-controls">
        <select id="city-select" class="weather-select"></select>
      </div>
      <div id="weather-info">Select a city to load weather</div>
      <div id="aqi-info">Air Quality: —</div>
    </div>
    <button id="weather-btn">weather</button>
    <button id="wind-btn">wind</button>
  </div>

  <script>
    var map = L.map('map', {
      attributionControl: false,
      center: [42, 43.6],
      zoom: 7,
      minZoom: 8,
      maxBounds: [
        [38.0, 37.0],
        [45.0, 51.3]
      ],
      maxBoundsViscosity: 0.6,
      zoomSnap: 1,
      zoomAnimation: 0,
      wheelPxPerZoomLevel: 180
    });

    L.maplibreGL({
      style: 'https://tiles.openfreemap.org/styles/fiord'
    }).addTo(map);

    var points = <?php echo json_encode($heatPoints); ?>;

    var heat = L.heatLayer(points, {
      radius: 50,
      blur: 39,
      minOpacity: 0.45,
      max: 1.0,
      maxZoom: 12,
      gradient: {
        0.2: '#240046',
        0.45: '#9d0208',
        0.7: '#f48c06',
        0.9: '#ffba08',
        1.0: '#ffffff'
      }
    }).addTo(map);


    let velocityLayer = null;
    let windison = false;
    const windbutton = document.getElementById('wind-btn');
    const weatherbutton = document.getElementById('weather-btn');
    const weatherTab = document.getElementById('weather-tab');
    const header = document.getElementById('header');
    const citySelect = document.getElementById('city-select');
    const weatherInfo = document.getElementById('weather-info');
    const aqiInfo = document.getElementById('aqi-info');

    const CITIES = {
      tbilisi: { name: 'Tbilisi', lat: 41.7151, lng: 44.8271 },
      batumi: { name: 'Batumi', lat: 41.6168, lng: 41.6367 },
      kutaisi: { name: 'Kutaisi', lat: 42.2679, lng: 42.6946 },
      baku: { name: 'Baku', lat: 40.4093, lng: 49.8671 },
      yerevan: { name: 'Yerevan', lat: 40.1792, lng: 44.4991 },
      trabzon: { name: 'Trabzon', lat: 41.0027, lng: 39.7168 }
    };

    const WMO_CODES = {
      0: 'Clear sky',
      1: 'Mainly clear',
      2: 'Partly cloudy',
      3: 'Overcast',
      45: 'Fog',
      48: 'Rime fog',
      51: 'Light drizzle',
      53: 'Drizzle',
      55: 'Dense drizzle',
      61: 'Light rain',
      63: 'Rain',
      65: 'Heavy rain',
      71: 'Light snow',
      73: 'Snow',
      75: 'Heavy snow',
      80: 'Rain showers',
      95: 'Thunderstorm'
    };

    async function fetchOpenMeteo(endpoint, label, city) {
      const url = `https://api.open-meteo.com/v1/${endpoint}?latitude=${city.lat}&longitude=${city.lng}&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code`;
      const res = await fetch(url);
      if (!res.ok) throw new Error(`${label} request failed`);
      const data = await res.json();
      const c = data.current;
      return {
        source: label,
        temp: Number(c.temperature_2m),
        humidity: Number(c.relative_humidity_2m),
        wind: Number(c.wind_speed_10m),
        condition: WMO_CODES[c.weather_code] || `Code ${c.weather_code}`
      };
    }

    const WEATHER_APIS = [
      {
        label: 'Open-Meteo',
        fetchWeather: (city) => fetchOpenMeteo('forecast', 'Open-Meteo', city)
      },
      {
        label: 'NOAA GFS',
        fetchWeather: (city) => fetchOpenMeteo('gfs', 'NOAA GFS', city)
      },
      {
        label: 'ECMWF',
        fetchWeather: (city) => fetchOpenMeteo('ecmwf', 'ECMWF', city)
      },
      {
        label: 'wttr.in',
        async fetchWeather(city) {
          const url = `https://wttr.in/${encodeURIComponent(city.name)}?format=j1`;
          const res = await fetch(url);
          if (!res.ok) throw new Error('wttr.in request failed');
          const data = await res.json();
          const c = data.current_condition[0];
          return {
            source: 'wttr.in',
            temp: Number(c.temp_C),
            humidity: Number(c.humidity),
            wind: Number(c.windspeedKmph),
            condition: c.weatherDesc?.[0]?.value || 'N/A'
          };
        }
      }
    ];

    function average(nums) {
      const valid = nums.filter(n => Number.isFinite(n));
      if (!valid.length) return null;
      return valid.reduce((sum, n) => sum + n, 0) / valid.length;
    }

    Object.entries(CITIES).forEach(([key, city]) => {
      const opt = document.createElement('option');
      opt.value = key;
      opt.textContent = city.name;
      citySelect.appendChild(opt);
    });

    let cityMarker = null;

    function getAqiLabel(aqi) {
      if (aqi <= 50) return { text: 'Good', color: '#4ade80' };
      if (aqi <= 100) return { text: 'Moderate', color: '#facc15' };
      if (aqi <= 150) return { text: 'Sensitive', color: '#fb923c' };
      if (aqi <= 200) return { text: 'Unhealthy', color: '#f87171' };
      return { text: 'Very Unhealthy', color: '#c084fc' };
    }

    async function loadAirQuality(city) {
      aqiInfo.textContent = 'Loading AQI...';
      try {
        const url = `https://air-quality-api.open-meteo.com/v1/air-quality?latitude=${city.lat}&longitude=${city.lng}&current=us_aqi,pm2_5,pm10`;
        const res = await fetch(url);
        if (!res.ok) throw new Error('AQI request failed');
        const data = await res.json();
        const c = data.current;
        const aqi = Math.round(c.us_aqi);
        const status = getAqiLabel(aqi);
        aqiInfo.innerHTML = `
          <div class="aqi-badge" style="color: ${status.color}">AQI ${aqi}</div>
          <div>
            <div><strong>Air Quality</strong> · ${status.text}</div>
            <div class="weather-meta">
              <span>PM2.5: ${c.pm2_5} µg/m³</span>
              <span>PM10: ${c.pm10} µg/m³</span>
            </div>
          </div>
        `;
      } catch (err) {
        aqiInfo.textContent = 'AQI unavailable';
      }
    }

    async function loadWeather() {
      const city = CITIES[citySelect.value];
      if (!city) return;
      if (cityMarker) {
        cityMarker.setLatLng([city.lat, city.lng]);
      } else {
        cityMarker = L.marker([city.lat, city.lng]).addTo(map);
      }
      map.flyTo([city.lat, city.lng], 12);
      loadAirQuality(city);
      weatherInfo.textContent = `Loading ${city.name} across ${WEATHER_APIS.length} APIs...`;
      const results = await Promise.allSettled(WEATHER_APIS.map(api => api.fetchWeather(city)));
      const ok = results.filter(r => r.status === 'fulfilled').map(r => r.value);

      if (!ok.length) {
        weatherInfo.textContent = `Failed to load weather for ${city.name}`;
        return;
      }

      const avgTemp = average(ok.map(w => w.temp));
      const avgHumidity = average(ok.map(w => w.humidity));
      const avgWind = average(ok.map(w => w.wind));
      const sources = ok.map(w => w.source).join(', ');

      weatherInfo.innerHTML = `
        <div class="weather-temp">${Math.round(avgTemp)}°C</div>
        <div>
          <div><strong>${city.name}</strong> · ${ok[0].condition}</div>
          <div class="weather-meta">
            <span>Humidity: ${Math.round(avgHumidity)}%</span>
            <span>Wind: ${avgWind.toFixed(1)} km/h</span>
            <span>Average of ${ok.length}/${WEATHER_APIS.length} (${sources})</span>
          </div>
        </div>
      `;
      syncMobileHeaderOffset();
    }

    function syncMobileHeaderOffset() {
      if (window.innerWidth <= 768) {
        header.style.top = weatherTab.classList.contains('open')
          ? `${weatherTab.offsetHeight + 10}px`
          : '10px';
      } else {
        header.style.top = '';
      }
    }

    citySelect.addEventListener('change', loadWeather);
    window.addEventListener('resize', syncMobileHeaderOffset);

    weatherbutton.addEventListener('click', () => {
      const isOpen = weatherTab.classList.toggle('open');
      header.classList.toggle('open');
      syncMobileHeaderOffset();
      if (isOpen) loadWeather();
    });

    fetch("https://raw.githubusercontent.com/onaci/leaflet-velocity/master/demo/wind-global.json")
      .then(res => res.json())
      .then(data => {
        velocityLayer = L.velocityLayer({
          displayValues: true,
          displayOptions: {
            velocityType: "Global Wind",
            position: "bottomleft",
            emptyString: "No wind data"
          },
          data: data,
          maxVelocity: 15
        });
      });

    windbutton.addEventListener('click', () => {
      if (!velocityLayer) return;
      if (windison) {
        velocityLayer.removeFrom(map);
      } else {
        velocityLayer.addTo(map);
      }
      windison = !windison;
    });

  </script>
</body>

</html>
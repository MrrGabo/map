# Caucasus Fire

Interactive map of the Caucasus region displaying live satellite fire hotspots, wind patterns, city weather, and air quality.

**Live:** https://sardarovgabrielllllll-lang.github.io/map/

## What it does
- **Fire Heatmap** — Fetches recent satellite thermal anomalies and renders them as a heatmap.
- **Wind Overlay** — Toggleable animated global wind velocity layer.
- **Weather Median** — Queries multiple weather APIs in parallel for the selected city and computes the median temperature, humidity, and wind speed.
- **Air Quality** — Displays US AQI, PM2.5, and PM10 alongside the city's weather and moves a marker to the selected city.

## Built with
- **Map & Layers:** Leaflet, MapLibre GL (`OpenFreeMap`), `leaflet.heat`, `leaflet-velocity`
- **Data & APIs:** NASA FIRMS (VIIRS & MODIS), Open-Meteo (Forecast, NOAA GFS, ECMWF, Air Quality), wttr.in

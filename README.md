# Caucasus Fire

Interactive map of the Caucasus region displaying live satellite fire hotspots, wind patterns, city weather, and air quality.

**Live:** [https://sardarovgabrielllllll-lang.github.io/map/](https://mrrgabo.github.io/map/)

## Why I built it
As a pet project, I got tired of checking 3–4 different weather websites just to get a normal forecast, and lately in Tbilisi I needed to keep an eye on the air quality too. I merged everything into one place so I can check averaged weather, air quality, and wind speed together—plus a fire detection layer built while experimenting with NASA's free FIRMS API and map tiling.

## What it does
- **Fire Heatmap** — Fetches recent satellite thermal anomalies and renders them as a heatmap.
- **Wind Overlay** — Toggleable animated global wind velocity layer.
- **Weather Average** — Queries multiple weather APIs in parallel for the selected city and computes the average temperature, humidity, and wind speed.
- **Air Quality** — Displays US AQI, PM2.5, and PM10 alongside the city's weather and moves a marker to the selected city.

## Built with
- **Map & Layers:** Leaflet, MapLibre GL (`OpenFreeMap`), `leaflet.heat`, `leaflet-velocity`
- **Data & APIs:** NASA FIRMS (VIIRS & MODIS), Open-Meteo (Forecast, NOAA GFS, ECMWF, Air Quality), wttr.in

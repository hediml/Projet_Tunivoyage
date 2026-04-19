(() => {
    const mapRoots = document.querySelectorAll('[data-location-map]');

    mapRoots.forEach((root) => {
        if (typeof window.L === 'undefined') {
            return;
        }

        const inputId = root.dataset.locationInput;
        const reverseEndpoint = root.dataset.locationReverseEndpoint;
        const statusId = root.dataset.locationStatus;
        const locateButtonId = root.dataset.locationLocateButton;
        const input = inputId ? document.getElementById(inputId) : null;
        const status = statusId ? document.getElementById(statusId) : null;
        const locateButton = locateButtonId ? document.getElementById(locateButtonId) : null;

        if (!input || !reverseEndpoint) {
            return;
        }

        const setStatus = (message, tone = '') => {
            if (!status) {
                return;
            }

            status.textContent = message;
            status.dataset.tone = tone;
        };

        const map = window.L.map(root, {
            scrollWheelZoom: true,
        }).setView([34.0, 9.0], 6);

        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        let marker = null;
        let accuracyCircle = null;

        const setMarker = (lat, lon, popupText = '') => {
            const latlng = [lat, lon];

            if (!marker) {
                marker = window.L.marker(latlng).addTo(map);
            } else {
                marker.setLatLng(latlng);
            }

            if (popupText) {
                marker.bindPopup(popupText).openPopup();
            }
        };

        const clearAccuracy = () => {
            if (accuracyCircle) {
                map.removeLayer(accuracyCircle);
                accuracyCircle = null;
            }
        };

        const reverseLookup = async (lat, lon, options = {}) => {
            const url = new URL(reverseEndpoint, window.location.origin);
            url.searchParams.set('lat', String(lat));
            url.searchParams.set('lon', String(lon));

            setStatus(options.pendingMessage || 'Recherche de l\'adresse...', '');

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Adresse introuvable');
            }

            const payload = await response.json();

            const label = payload.label || `${lat.toFixed(6)}, ${lon.toFixed(6)}`;
            input.value = label;
            setMarker(lat, lon, label);

            if (options.setView !== false) {
                map.setView([lat, lon], options.zoom || 16);
            }

            setStatus(options.successMessage || 'Adresse selectionnee depuis la carte.', 'success');
        };

        map.on('click', async (event) => {
            clearAccuracy();

            try {
                await reverseLookup(event.latlng.lat, event.latlng.lng, {
                    pendingMessage: 'Recherche de l\'adresse du point clique...',
                    successMessage: 'Position choisie sur la carte.',
                    zoom: 16,
                });
            } catch (error) {
                setStatus('Impossible de recuperer l\'adresse pour ce point.', 'error');
            }
        });

        input.addEventListener('location:selected', (event) => {
            const details = event.detail || {};
            const lat = Number(details.lat);
            const lon = Number(details.lon);

            if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
                return;
            }

            clearAccuracy();
            setMarker(lat, lon, details.label || details.value || input.value);
            map.setView([lat, lon], 15);
            setStatus('Suggestion placee sur la carte.', 'success');
        });

        if (locateButton) {
            locateButton.addEventListener('click', () => {
                setStatus('Recherche de votre position actuelle...', '');
                map.locate({
                    setView: true,
                    maxZoom: 16,
                    enableHighAccuracy: true,
                });
            });
        }

        map.on('locationfound', async (event) => {
            clearAccuracy();
            setMarker(event.latlng.lat, event.latlng.lng, 'Votre position');
            accuracyCircle = window.L.circle(event.latlng, {
                radius: event.accuracy,
                color: '#7aeaff',
                weight: 1,
                fillColor: '#7aeaff',
                fillOpacity: 0.12,
            }).addTo(map);

            try {
                await reverseLookup(event.latlng.lat, event.latlng.lng, {
                    pendingMessage: 'Conversion de votre position en adresse...',
                    successMessage: 'Votre localisation actuelle a ete selectionnee.',
                    setView: false,
                });
            } catch (error) {
                input.value = `${event.latlng.lat.toFixed(6)}, ${event.latlng.lng.toFixed(6)}`;
                setStatus('Position detectee, mais l\'adresse n\'a pas pu etre resolue.', 'warning');
            }
        });

        map.on('locationerror', () => {
            setStatus('Localisation navigateur indisponible. Activez la permission et utilisez HTTPS si necessaire.', 'error');
        });
    });
})();

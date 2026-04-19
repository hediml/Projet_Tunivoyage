(() => {
    const inputs = document.querySelectorAll('[data-location-autocomplete]');

    inputs.forEach((input) => {
        const endpoint = input.dataset.locationEndpoint;
        const resultsId = input.getAttribute('aria-controls');
        const results = resultsId ? document.getElementById(resultsId) : null;

        if (!endpoint || !results) {
            return;
        }

        let abortController = null;
        let debounceTimer = null;

        const clearResults = () => {
            results.innerHTML = '';
            results.hidden = true;
        };

        const renderResults = (items) => {
            results.innerHTML = '';

            if (!Array.isArray(items) || items.length === 0) {
                clearResults();
                return;
            }

            items.forEach((item) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'location-suggestion';
                button.textContent = item.label || item.name || '';

                button.addEventListener('click', () => {
                    input.value = item.value || item.label || '';
                    clearResults();
                    input.dispatchEvent(new CustomEvent('location:selected', {
                        bubbles: true,
                        detail: item,
                    }));
                    input.focus();
                });

                results.appendChild(button);
            });

            results.hidden = false;
        };

        const fetchSuggestions = async (query) => {
            if (abortController) {
                abortController.abort();
            }

            abortController = new AbortController();

            const url = new URL(endpoint, window.location.origin);
            url.searchParams.set('q', query);

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                },
                signal: abortController.signal,
            });

            if (!response.ok) {
                throw new Error('Suggestion de localisation indisponible');
            }

            const payload = await response.json();
            renderResults(payload.results || []);
        };

        input.addEventListener('input', () => {
            const query = input.value.trim();

            window.clearTimeout(debounceTimer);

            if (query.length < 3) {
                clearResults();
                return;
            }

            debounceTimer = window.setTimeout(async () => {
                try {
                    await fetchSuggestions(query);
                } catch (error) {
                    clearResults();
                }
            }, 250);
        });

        input.addEventListener('blur', () => {
            window.setTimeout(clearResults, 150);
        });
    });
})();

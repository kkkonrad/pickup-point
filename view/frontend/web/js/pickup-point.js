/**
 * Wybór punktu odbioru na mapie furgonetka.pl. Wspólny, samodzielny skrypt (bez RequireJS/KO)
 * dla dwóch checkoutów, wykrywanych automatycznie:
 *
 *  - standardowy checkout Magento (KnockoutJS) – radio metod w #checkout-shipping-method-load,
 *  - Kkkonrad_Fastcheckout (Hyvä) – karty metod z radiem name="shipping_method"; obecne wersje
 *    renderują natywny formularz #co-shipping-form, starsze (Magewire) pola data-wire-field.
 *
 * Panel z przyciskiem jest wstrzykiwany bezpośrednio przy wybranej metodzie dostawy: w standardowym
 * checkoucie jako dodatkowy wiersz tabeli tuż pod zaznaczoną metodą, w Fastcheckoutcie wewnątrz
 * karty metody. Zapis punktu idzie przez REST
 * (te same endpointy dla obu checkoutów); na standardowym checkoucie plugin PreservePickupPoint
 * chroni punkt przed skasowaniem przy zapisie informacji o dostawie.
 */
(function () {
    'use strict';

    var dataEl = document.getElementById('kkkonrad-pickup-fc-data');
    var templateEl = document.getElementById('kkkonrad-pickup-fc-template');

    if (!dataEl || !templateEl) {
        return;
    }

    var config;

    try {
        config = JSON.parse(dataEl.getAttribute('data-config') || '{}');
    } catch (e) {
        return;
    }

    if (!config.enabled || !config.methods || typeof config.methods !== 'object') {
        return;
    }

    // --- Adaptery dla poszczególnych checkoutów ---------------------------------------------

    var fastcheckoutAdapter = {
        match: function () {
            return !!(document.getElementById('co-checkout-form') || document.querySelector('[data-wire-field]'));
        },
        selectedMethodCode: function () {
            var el = document.querySelector('#fastcheckout-checkout input[name="shipping_method"]:checked')
                || document.querySelector('input[name="shipping_method"]:checked');

            return el ? el.value : (window.fastcheckoutInitialShippingMethod || '');
        },
        isShippingRadio: function (target) {
            return !!(target && target.name === 'shipping_method');
        },
        selectedRadio: function () {
            return document.querySelector('#fastcheckout-checkout input[name="shipping_method"]:checked')
                || document.querySelector('input[name="shipping_method"]:checked');
        },
        mount: function (element) {
            var radio = adapter.selectedRadio();
            var label = radio ? radio.closest('label') : null;
            var card = label ? label.parentNode : null;

            if (!card) {
                return false;
            }

            if (element.parentNode !== card) {
                card.appendChild(element);
            }

            return true;
        },
        observeTarget: function () {
            return document.querySelector('.fc-left-wrapper') || document.getElementById('fastcheckout-checkout');
        },
        // Obecny Fastcheckout renderuje natywny formularz #co-shipping-form; pola data-wire-field
        // zostają dla starszych wersji opartych na Magewire.
        readAddress: function () {
            var form = document.getElementById('co-shipping-form') || document;

            return {
                city: fieldValue('[name="city"]', form) || fieldValue('[data-wire-field="city"]'),
                street: fieldValue('[name="street[0]"]', form) || fieldValue('[data-wire-field="street1"]'),
                postcode: fieldValue('[name="postcode"]', form) || fieldValue('[data-wire-field="postcode"]')
            };
        },
        // Obecny Fastcheckout składa zamówienie przyciskiem (type="button") poza jakimkolwiek <form>,
        // więc samo zdarzenie submit nie wystarcza. Faza capture na document wyprzedza jego handlery.
        bindSubmitGate: function (gate) {
            document.addEventListener('click', function (event) {
                var btn = event.target && event.target.closest
                    ? event.target.closest('[data-fastcheckout-place-order], [data-fastcheckout-place-order-mobile],'
                        + ' [data-fastcheckout-place-order-ssr], [data-fastcheckout-next-step-mobile]')
                    : null;

                if (btn) {
                    gate(event);
                }
            }, true);
            document.addEventListener('submit', function (event) {
                var id = event.target && event.target.id;

                if (id === 'co-checkout-form' || id === 'co-shipping-method-form') {
                    gate(event);
                }
            }, true);
        }
    };

    var standardAdapter = {
        match: function () {
            return true;
        },
        selectedMethodCode: function () {
            var el = adapter.selectedRadio();

            return el ? el.value : '';
        },
        isShippingRadio: function (target) {
            return !!(target
                && target.type === 'radio'
                && target.closest('#checkout-shipping-method-load, .table-checkout-shipping-method'));
        },
        selectedRadio: function () {
            return document.querySelector('#checkout-shipping-method-load input[type="radio"]:checked')
                || document.querySelector('.table-checkout-shipping-method input[type="radio"]:checked');
        },
        // Panel trafia do dodatkowego wiersza tabeli, tuż pod wybraną metodą dostawy.
        mount: function (element) {
            var radio = adapter.selectedRadio();
            var row = radio ? radio.closest('tr') : null;

            if (!row || !row.parentNode) {
                return false;
            }

            var host = rowHost();
            var cell = host.firstElementChild;

            cell.colSpan = row.children.length || 4;

            if (host.parentNode !== row.parentNode || host.previousElementSibling !== row) {
                row.parentNode.insertBefore(host, row.nextSibling);
            }

            if (element.parentNode !== cell) {
                cell.appendChild(element);
            }

            return true;
        },
        unmount: function () {
            var host = rowHost();

            if (host.parentNode) {
                host.parentNode.removeChild(host);
            }
        },
        observeTarget: function () {
            // Stabilny kontener obecny od startu – łapie asynchroniczne renderowanie metod przez KO.
            return document.getElementById('checkout')
                || document.querySelector('.opc-wrapper')
                || document.body;
        },
        readAddress: function () {
            var form = document.getElementById('co-shipping-form') || document;

            return {
                city: fieldValue('[name="city"]', form),
                street: fieldValue('[name="street[0]"]', form),
                postcode: fieldValue('[name="postcode"]', form)
            };
        },
        bindSubmitGate: function (gate) {
            document.addEventListener('click', function (event) {
                var btn = event.target ? event.target.closest('[data-role="opc-continue"], button.continue') : null;

                if (btn) {
                    gate(event);
                }
            }, true);
        }
    };

    function fieldValue(selector, root) {
        var el = (root || document).querySelector(selector);

        return el && el.value ? String(el.value).trim() : '';
    }

    var pickupRow = null;

    function rowHost() {
        if (!pickupRow) {
            pickupRow = document.createElement('tr');
            pickupRow.className = 'row kkkonrad-pickup-point-row';
            pickupRow.appendChild(document.createElement('td'));
        }

        return pickupRow;
    }

    var adapter = fastcheckoutAdapter.match() ? fastcheckoutAdapter : standardAdapter;

    // --- Stan i zapis -----------------------------------------------------------------------

    var STORAGE_KEY = 'kkkonrad-pickup-' + (config.guestCartId || 'mine');

    var state = {code: '', type: '', name: ''};
    var panel = null;
    var mapScriptLoading = null;
    var observer = null;

    restoreState();

    function getMethodConfig(code) {
        return code && config.methods[code] ? config.methods[code] : null;
    }

    function isPickupSelected() {
        return getMethodConfig(adapter.selectedMethodCode()) !== null;
    }

    function restoreState() {
        try {
            var raw = window.localStorage.getItem(STORAGE_KEY);

            if (raw) {
                var point = JSON.parse(raw);

                state.code = point.code || '';
                state.type = point.type || '';
                state.name = point.name || '';
            }
        } catch (e) {} // eslint-disable-line no-empty
    }

    function persistState() {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (e) {} // eslint-disable-line no-empty
    }

    // --- Panel ------------------------------------------------------------------------------

    function setText(el, value) {
        if (el && el.textContent !== value) {
            el.textContent = value;
        }
    }

    function setHidden(el, hidden) {
        if (el && el.hidden !== hidden) {
            el.hidden = hidden;
        }
    }

    function ensurePanel() {
        if (!panel) {
            panel = templateEl.content.firstElementChild.cloneNode(true);
            panel.querySelector('[data-kkkonrad-pickup-open]').addEventListener('click', openMap);
        }

        return panel;
    }

    function detachPanel() {
        if (panel && panel.parentNode) {
            panel.parentNode.removeChild(panel);
        }

        if (adapter.unmount) {
            adapter.unmount();
        }
    }

    function updatePanelUi() {
        if (!panel) {
            return;
        }

        var summary = panel.querySelector('[data-kkkonrad-pickup-summary]');
        var nameEl = panel.querySelector('[data-kkkonrad-pickup-name]');
        var button = panel.querySelector('[data-kkkonrad-pickup-open]');
        var error = panel.querySelector('[data-kkkonrad-pickup-error]');

        if (state.code) {
            setText(nameEl, state.name || state.code);
            setHidden(summary, false);
            setText(button, button.getAttribute('data-label-change'));
            setHidden(error, true);
        } else {
            setHidden(summary, true);
            setText(button, button.getAttribute('data-label-select'));
        }
    }

    function render() {
        stopObserver();

        try {
            if (isPickupSelected() && adapter.mount(ensurePanel())) {
                updatePanelUi();
            } else {
                detachPanel();
            }
        } finally {
            startObserver();
        }
    }

    function showError() {
        if (panel) {
            setHidden(panel.querySelector('[data-kkkonrad-pickup-error]'), false);
            panel.scrollIntoView({behavior: 'smooth', block: 'center'});
        }
    }

    // --- Mapa -------------------------------------------------------------------------------

    function openMap() {
        var methodConfig = getMethodConfig(adapter.selectedMethodCode());

        if (!methodConfig) {
            return;
        }

        if (!methodConfig.apiKey) {
            window.alert('Mapa punktów nie jest skonfigurowana. Skontaktuj się ze sklepem.');

            return;
        }

        loadMapScript().then(function () {
            showMap(methodConfig);
        }).catch(function () {
            window.alert('Nie udało się załadować mapy punktów. Spróbuj ponownie.');
        });
    }

    function loadMapScript() {
        if (window.Furgonetka && window.Furgonetka.Map) {
            return Promise.resolve();
        }

        if (mapScriptLoading) {
            return mapScriptLoading;
        }

        mapScriptLoading = new Promise(function (resolve, reject) {
            var script = document.createElement('script');

            script.src = config.mapScriptUrl;
            script.async = true;
            script.onload = function () {
                var waited = 0;
                var interval = window.setInterval(function () {
                    if (window.Furgonetka && window.Furgonetka.Map) {
                        window.clearInterval(interval);
                        resolve();
                    } else if ((waited += 100) > 10000) {
                        window.clearInterval(interval);
                        reject();
                    }
                }, 100);
            };
            script.onerror = function () {
                mapScriptLoading = null;
                reject();
            };

            document.head.appendChild(script);
        });

        return mapScriptLoading;
    }

    function showMap(methodConfig) {
        var params = {
            apiKey: methodConfig.apiKey,
            callback: function (result) {
                if (result && result.point) {
                    onPointSelected(result.point);
                }
            }
        };

        applyAddressParams(params);

        if (methodConfig.courierServices && methodConfig.courierServices.length) {
            params.courierServices = methodConfig.courierServices;
        }

        if (methodConfig.availableServiceTypes && methodConfig.availableServiceTypes.length) {
            params.availableServiceTypes = methodConfig.availableServiceTypes;
        }

        if (methodConfig.pointTypesFilter && methodConfig.pointTypesFilter.length) {
            params.pointTypesFilter = methodConfig.pointTypesFilter;
        }

        new window.Furgonetka.Map(params).show();
    }

    function applyAddressParams(params) {
        var address = adapter.readAddress();

        if (address.city) {
            params.city = address.city;
        }

        if (address.street) {
            params.street = address.street;
        }

        if (address.postcode) {
            params.postcode = address.postcode;
        }
    }

    function formatPointName(point) {
        var parts = [];

        if (point.name) {
            parts.push(point.name);
        }

        if (point.address) {
            parts.push(point.address);
        } else if (point.description) {
            parts.push(point.description);
        }

        return parts.length ? parts.join(', ') : (point.code || '');
    }

    function onPointSelected(point) {
        state.code = point.code || '';
        state.type = point.type || '';
        state.name = formatPointName(point);
        persistState();
        updatePanelUi();
        savePoint(point);
    }

    function savePoint(point) {
        var url = config.isLoggedIn
            ? config.mineUrl
            : config.guestUrlTemplate.replace(':cartId', config.guestCartId);

        window.fetch(url, {
            method: 'PUT',
            credentials: 'include',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                code: state.code,
                type: state.type,
                name: state.name,
                data: JSON.stringify(point)
            })
        }).catch(function () {
            window.alert('Nie udało się zapisać punktu odbioru. Spróbuj ponownie.');
        });
    }

    // --- Blokada przejścia dalej bez punktu -------------------------------------------------

    function submitGate(event) {
        if (isPickupSelected() && !state.code) {
            event.preventDefault();
            event.stopImmediatePropagation();
            render();
            showError();
        }
    }

    // --- Odświeżanie panelu -----------------------------------------------------------------

    var renderScheduled = false;

    function scheduleRender() {
        if (renderScheduled) {
            return;
        }

        renderScheduled = true;
        window.requestAnimationFrame(function () {
            renderScheduled = false;
            render();
        });
    }

    function startObserver() {
        if (!observer) {
            return;
        }

        var target = adapter.observeTarget();

        if (target) {
            observer.observe(target, {childList: true, subtree: true});
        }
    }

    function stopObserver() {
        if (observer) {
            observer.disconnect();
        }
    }

    function init() {
        document.addEventListener('change', function (event) {
            if (adapter.isShippingRadio(event.target)) {
                scheduleRender();
            }
        });

        adapter.bindSubmitGate(submitGate);

        observer = new MutationObserver(scheduleRender);

        // Dodatkowy sygnał w Fastcheckoutcie (Magewire/Livewire), gdy dostępny.
        if (window.Livewire && typeof window.Livewire.hook === 'function') {
            try {
                window.Livewire.hook('message.processed', scheduleRender);
            } catch (e) {} // eslint-disable-line no-empty
        }

        render();

        // Standardowy checkout KO renderuje metody asynchronicznie, a zapamiętany wybór ustawia
        // jako właściwość `checked` (niewidoczną dla MutationObserver). Kilka ponowień na starcie
        // gwarantuje pokazanie panelu dla zapamiętanej metody bez interakcji użytkownika.
        [200, 500, 1000, 2000, 3500].forEach(function (delay) {
            window.setTimeout(scheduleRender, delay);
        });
        window.addEventListener('load', scheduleRender);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

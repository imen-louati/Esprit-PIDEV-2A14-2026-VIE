(function () {
    var mapEl = document.getElementById('map');
    if (!mapEl || typeof L === 'undefined') {
        return;
    }

    var urls = {
        products: mapEl.getAttribute('data-url-products'),
        points: mapEl.getAttribute('data-url-points'),
        nearest: mapEl.getAttribute('data-url-nearest'),
        best: mapEl.getAttribute('data-url-best'),
        order: mapEl.getAttribute('data-url-order')
    };
    var csrf = mapEl.getAttribute('data-csrf');
    var select = document.getElementById('produit');
    var message = document.getElementById('carte-msg');
    var nearestBtn = document.getElementById('btn-proche');
    var bestBtn = document.getElementById('btn-best');
    var profileSelect = document.getElementById('profil');
    var rankingBox = document.getElementById('classement');
    var rankingList = document.getElementById('classement-liste');

    var map = L.map(mapEl).setView([36.8065, 10.1815], 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);

    var layer = L.layerGroup().addTo(map);
    var markers = {};
    var position = null;
    var scores = {};
    var bestId = null;

    function say(text, isError) {
        message.textContent = text || '';
        message.classList.toggle('is-error', !!isError);
    }

    // Lit une réponse JSON ; une redirection vers la page de connexion (session expirée) renvoie du HTML.
    function request(url, options) {
        return fetch(url, Object.assign({ credentials: 'same-origin', headers: { Accept: 'application/json' } }, options || {}))
            .then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, data: data };
                }, function () {
                    throw new Error('Réponse inattendue du serveur. Rechargez la page (session expirée ?).');
                });
            });
    }

    function line(parent, text, tag) {
        var el = document.createElement(tag || 'div');
        el.textContent = text;
        parent.appendChild(el);
        return el;
    }

    function popup(point, idAlim) {
        var box = document.createElement('div');
        box.className = 'carte-popup';
        line(box, point.nom, 'strong');
        if (point.adresse) {
            line(box, point.adresse);
        }
        line(box, point.ville);
        if (point.distance_km !== undefined && point.distance_km !== null) {
            line(box, '≈ ' + Number(point.distance_km).toFixed(1) + ' km');
        }
        if (idAlim > 0) {
            line(box, 'Prix : ' + Number(point.prix).toFixed(3) + ' TND — Stock : ' + point.stock);
            if (scores[point.id_pv] !== undefined) {
                line(box, 'Score : ' + scores[point.id_pv] + ' / 100' + (point.id_pv === bestId ? ' — meilleur choix' : ''), 'strong');
            }
            if (Number(point.stock) > 0) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-sm btn-primary';
                btn.textContent = 'Commander';
                btn.addEventListener('click', function () {
                    order(idAlim, point.id_pv, btn);
                });
                box.appendChild(btn);
            } else {
                line(box, 'Rupture de stock', 'em');
            }
        }
        return box;
    }

    function load() {
        var idAlim = Number(select.value);
        var params = new URLSearchParams();
        if (idAlim) {
            params.set('id_alim', idAlim);
        }
        if (position) {
            params.set('lat', position.lat);
            params.set('lng', position.lng);
        }
        return request(urls.points + '&' + params.toString()).then(function (res) {
            if (!res.ok) {
                throw new Error(res.data.error || 'Chargement impossible.');
            }
            var points = res.data;
            layer.clearLayers();
            markers = {};
            points.forEach(function (point) {
                var icon = new L.Icon.Default(point.id_pv === bestId ? { className: 'is-best' } : {});
                markers[point.id_pv] = L.marker([point.latitude, point.longitude], { icon: icon })
                    .bindPopup(popup(point, idAlim))
                    .addTo(layer);
            });
            if (position) {
                L.circleMarker([position.lat, position.lng], { radius: 8, color: '#2C92E5' })
                    .addTo(layer).bindPopup('Vous êtes ici');
            } else if (points.length) {
                map.fitBounds(points.map(function (p) { return [p.latitude, p.longitude]; }), { padding: [40, 40], maxZoom: 15 });
            }
            if (!points.length) {
                say(idAlim ? 'Aucun point de vente ne propose ce produit.' : 'Aucun point de vente géolocalisé.');
            }
            return points;
        });
    }

    function loadProducts() {
        return request(urls.products).then(function (res) {
            if (!res.ok) {
                throw new Error(res.data.error || 'Chargement des produits impossible.');
            }
            res.data.forEach(function (item) {
                select.add(new Option(item.regime + ' (#' + item.id_alim + ')', item.id_alim));
            });
        });
    }

    function order(idAlim, idPv, button) {
        button.disabled = true;
        var body = new URLSearchParams({ csrf_token: csrf, id_alim: idAlim, id_pv: idPv });
        request(urls.order, { method: 'POST', body: body }).then(function (res) {
            if (res.ok && res.data.success) {
                say('Commande n°' + res.data.id_commande + ' validée. Stock restant : ' + res.data.stock_restant + '.');
            } else {
                say(res.data.error || 'Commande impossible.', true);
            }
            return load();
        }).then(function () {
            if (markers[idPv]) {
                markers[idPv].openPopup();
            }
        }).catch(function (err) {
            say(err.message, true);
            button.disabled = false;
        });
    }

    function resetBest() {
        scores = {};
        bestId = null;
        rankingBox.hidden = true;
        rankingList.textContent = '';
    }

    function showRanking(ranking) {
        rankingList.textContent = '';
        ranking.forEach(function (item) {
            var li = document.createElement('li');
            li.className = 'classement-item' + (item.id_pv === bestId ? ' is-best' : '');

            var head = document.createElement('div');
            head.className = 'classement-head';
            var title = document.createElement('div');
            line(title, '#' + item.rang + ' ' + item.nom, 'strong');
            line(title, item.ville + ' · ' + Number(item.prix).toFixed(3) + ' TND · ' + Number(item.distance_km).toFixed(1) + ' km · stock ' + item.stock, 'small');
            head.appendChild(title);
            line(head, item.score + ' / 100', 'span').className = 'badge ' + (item.id_pv === bestId ? 'b-green' : 'b-gray');
            li.appendChild(head);

            var bar = document.createElement('div');
            bar.className = 'classement-bar';
            var fill = document.createElement('i');
            fill.style.width = item.score + '%';
            bar.appendChild(fill);
            li.appendChild(bar);

            line(li, 'Prix ' + item.detail.prix + ' % · Proximité ' + item.detail.distance + ' % · Stock ' + item.detail.stock + ' %', 'small');

            var see = document.createElement('button');
            see.type = 'button';
            see.className = 'btn btn-sm btn-soft';
            see.textContent = 'Voir sur la carte';
            see.addEventListener('click', function () {
                if (markers[item.id_pv]) {
                    map.setView(markers[item.id_pv].getLatLng(), Math.max(map.getZoom(), 13));
                    markers[item.id_pv].openPopup();
                }
            });
            li.appendChild(see);
            rankingList.appendChild(li);
        });
        rankingBox.hidden = ranking.length === 0;
    }

    select.addEventListener('change', function () {
        position = null;
        resetBest();
        say('');
        load().catch(function (err) { say(err.message, true); });
    });

    nearestBtn.addEventListener('click', function () {
        if (!navigator.geolocation) {
            say('Géolocalisation non supportée par ce navigateur.', true);
            return;
        }
        resetBest();
        say('Recherche de votre position…');
        navigator.geolocation.getCurrentPosition(function (pos) {
            position = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            var idAlim = Number(select.value);
            var params = new URLSearchParams({ lat: position.lat, lng: position.lng });
            if (idAlim) {
                params.set('id_alim', idAlim);
                params.set('en_stock', 1);
            }
            request(urls.nearest + '&' + params.toString()).then(function (res) {
                return load().then(function () { return res; });
            }).then(function (res) {
                var p = res.data;
                if (!res.ok || !p || p.error) {
                    say((res.data && res.data.error) || 'Aucun point de vente trouvé.', true);
                    return;
                }
                say('Le plus proche : ' + p.nom + ' (' + Number(p.distance_km).toFixed(1) + ' km)');
                map.fitBounds([[position.lat, position.lng], [p.latitude, p.longitude]], { padding: [60, 60] });
                if (markers[p.id_pv]) {
                    markers[p.id_pv].openPopup();
                }
            }).catch(function (err) { say(err.message, true); });
        }, function () {
            say('Position refusée ou indisponible.', true);
        });
    });

    bestBtn.addEventListener('click', function () {
        var idAlim = Number(select.value);
        if (!idAlim) {
            say('Choisissez d\'abord un produit pour obtenir un classement.', true);
            return;
        }
        if (!navigator.geolocation) {
            say('Géolocalisation non supportée par ce navigateur.', true);
            return;
        }
        say('Recherche de votre position…');
        navigator.geolocation.getCurrentPosition(function (pos) {
            position = { lat: pos.coords.latitude, lng: pos.coords.longitude };
            var params = new URLSearchParams({ id_alim: idAlim, lat: position.lat, lng: position.lng, profil: profileSelect.value });
            request(urls.best + '&' + params.toString()).then(function (res) {
                if (!res.ok) {
                    throw new Error(res.data.error || 'Calcul impossible.');
                }
                resetBest();
                var best = res.data.best;
                if (!best) {
                    return load().then(function () {
                        say('Aucun point de vente ne propose ce produit en stock.', true);
                    });
                }
                res.data.ranking.forEach(function (item) { scores[item.id_pv] = item.score; });
                bestId = best.id_pv;
                return load().then(function () {
                    showRanking(res.data.ranking);
                    say('Meilleur choix : ' + best.nom + ' — score ' + best.score + ' / 100 (' + res.data.candidats + ' point' + (res.data.candidats > 1 ? 's' : '') + ' en stock comparé' + (res.data.candidats > 1 ? 's' : '') + ')');
                    map.fitBounds([[position.lat, position.lng], [best.latitude, best.longitude]], { padding: [60, 60] });
                    if (markers[best.id_pv]) {
                        markers[best.id_pv].openPopup();
                    }
                });
            }).catch(function (err) { say(err.message, true); });
        }, function () {
            say('Position refusée ou indisponible.', true);
        });
    });

    loadProducts().then(load).catch(function (err) { say(err.message, true); });
})();

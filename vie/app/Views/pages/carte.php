<div class="page-head">
    <div>
        <h1>Points de vente</h1>
        <p>Trouvez où acheter votre alimentation et commandez directement depuis la carte</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-ghost" href="index.php?page=commandes">Mes commandes</a>
    </div>
</div>

<section class="card">
    <div class="carte-bar">
        <div class="field">
            <label for="produit">Produit</label>
            <select id="produit">
                <option value="0">Tous les points de vente</option>
            </select>
        </div>
        <button class="btn btn-blue" id="btn-proche" type="button"><svg class="ic"><use href="#i-map"/></svg>Le plus proche de moi</button>
        <span id="carte-msg" class="carte-msg" role="status" aria-live="polite"></span>
    </div>
    <div id="map" class="carte-map"
         data-url-products="index.php?page=carte-products"
         data-url-points="index.php?page=carte-points"
         data-url-nearest="index.php?page=carte-nearest"
         data-url-order="index.php?page=carte-order"
         data-csrf="<?php echo e($csrfToken); ?>"></div>
    <noscript><div class="empty-inline">JavaScript est nécessaire pour afficher la carte.</div></noscript>
    <p class="hint">Choisissez un produit pour voir son prix et son stock, puis cliquez sur un repère pour commander.</p>
</section>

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
        <button class="btn btn-ghost" id="btn-proche" type="button"><svg class="ic"><use href="#i-map"/></svg>Le plus proche</button>
        <div class="field">
            <label for="profil">Priorité</label>
            <select id="profil">
                <?php foreach ($profiles as $key => $profile): ?>
                    <option value="<?php echo e($key); ?>"><?php echo e($profile['label']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-blue" id="btn-best" type="button"><svg class="ic"><use href="#i-check"/></svg>Meilleur choix</button>
        <span id="carte-msg" class="carte-msg" role="status" aria-live="polite"></span>
    </div>
    <div id="map" class="carte-map"
         data-url-products="index.php?page=carte-products"
         data-url-points="index.php?page=carte-points"
         data-url-nearest="index.php?page=carte-nearest"
         data-url-best="index.php?page=carte-best"
         data-url-order="index.php?page=carte-order"
         data-csrf="<?php echo e($csrfToken); ?>"></div>
    <div id="classement" class="classement" hidden>
        <h2>Classement pour ce produit</h2>
        <p class="hint">Score sur 100 : prix, proximité et stock, pondérés selon votre priorité. Il compare les points de vente en stock entre eux.</p>
        <ol id="classement-liste"></ol>
    </div>
    <noscript><div class="empty-inline">JavaScript est nécessaire pour afficher la carte.</div></noscript>
    <p class="hint">Choisissez un produit pour voir son prix et son stock, puis cliquez sur un repère pour commander, ou laissez « Meilleur choix » vous recommander un point de vente.</p>
</section>

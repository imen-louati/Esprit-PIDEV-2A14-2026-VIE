<?php

namespace App\Controllers;

use App\Models\ShopModel;

/** Historique des commandes : toutes pour l'admin, les siennes pour le patient. */
class CommandeController extends Controller
{
    protected string $page = 'commandes';
    protected string $title = 'Commandes | VIE';
    protected array $allowedRoles = ['admin', 'patient'];

    public function index(): void
    {
        $shop = new ShopModel($this->db);
        $isAdmin = $this->user->getRole() === 'admin';
        $rows = $isAdmin ? $shop->commandes() : $shop->commandesDuPatient($this->user->getId());

        $total = 0.0;
        foreach ($rows as $row) {
            if ($row['statut'] === 'validee') {
                $total += (float) $row['prix_unitaire'] * (int) $row['quantite'];
            }
        }

        $this->render('commandes', ['rows' => $rows, 'isAdmin' => $isAdmin, 'total' => $total]);
    }
}

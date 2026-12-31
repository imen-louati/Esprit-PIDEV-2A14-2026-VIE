<?php
namespace App\Controllers;

use App\Core\Flash;
use App\Models\ArticleModel;

class ArticleAdminController extends Controller
{
    protected string $page = 'articles-admin';
    protected string $title = 'Gestion des articles | VIE';
    protected array $allowedRoles = ['admin'];

    public function index(): void
    {
        $m = new ArticleModel($this->db);
        $categories = $m->categories();
        $editCat = null;
        foreach ($categories as $c) {
            if ((int) $c['id_cat'] === (int) $this->get('cat')) {
                $editCat = $c;
            }
        }
        $this->render('articles-admin', [
            'categories' => $categories,
            'articles' => $m->search('', 0, 'recent'),
            'edit' => $m->find((int) $this->get('id')),
            'editCat' => $editCat,
        ]);
    }

    public function save(): void
    {
        $this->requirePost();
        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('articles-admin');
        }
        $m = new ArticleModel($this->db);
        $type = $this->post('type');
        $id = (int) $this->post('id');
        try {
            if ($this->post('do') === 'delete') {
                $m->delete($type, $id);
            } elseif ($type === 'cat') {
                $nom = $this->post('nom');
                if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
                    throw new \InvalidArgumentException('Le nom doit contenir 2 à 100 caractères.');
                }
                $m->saveCategory($id, $nom);
            } else {
                $d = ['id_cat' => (int) $this->post('id_cat'), 'titre' => $this->post('titre'), 'contenu' => $this->post('contenu')];
                if ($d['id_cat'] < 1 || mb_strlen($d['titre']) < 5 || mb_strlen($d['titre']) > 200 || mb_strlen($d['contenu']) < 20 || mb_strlen($d['contenu']) > 15000) {
                    throw new \InvalidArgumentException('Choisissez une catégorie, un titre (5 à 200) et un contenu (20 à 15000 caractères).');
                }
                $m->saveArticle($id, $d, $this->user->getId());
            }
            Flash::set('success', 'Modification enregistrée.');
        } catch (\InvalidArgumentException $e) {
            Flash::set('error', $e->getMessage());
        } catch (\PDOException $e) {
            Flash::set('error', 'Opération impossible : nom déjà utilisé ou catégorie contenant des articles.');
        }
        $this->redirect('articles-admin');
    }
}

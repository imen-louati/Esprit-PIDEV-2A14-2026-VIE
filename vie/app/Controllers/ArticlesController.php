<?php
namespace App\Controllers;

use App\Core\Flash;
use App\Models\ArticleModel;

class ArticlesController extends Controller
{
    protected string $page = 'articles';
    protected string $title = 'Articles | VIE';
    protected array $allowedRoles = ['patient', 'proche', 'medecin', 'admin'];

    public function index(): void
    {
        $m = new ArticleModel($this->db);
        $f = ['q' => mb_substr($this->get('q'), 0, 100), 'cat' => (int) $this->get('cat'), 'tri' => $this->get('tri')];
        $this->render('articles', [
            'f' => $f,
            'categories' => $m->categories(),
            'articles' => $m->search($f['q'], $f['cat'], $f['tri']),
            'reco' => $m->recommend($this->user->getCancerType()),
        ]);
    }

    public function show(): void
    {
        $m = new ArticleModel($this->db);
        $a = $m->find((int) $this->get('id'));
        if ($a === null) {
            Flash::set('error', 'Article introuvable.');
            $this->redirect('articles');
        }
        $m->view((int) $a['id_art']);
        $this->render('article-show', [
            'a' => $a,
            'reco' => $m->recommend($this->user->getCancerType(), (int) $a['id_cat'], (int) $a['id_art']),
        ]);
    }
}

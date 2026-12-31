<?php

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\BlogSummaryService;
use App\Core\BlogValidator;
use App\Core\DiscussionSummaryService;
use App\Core\Flash;
use App\Core\Security;
use App\Core\SimilarityService;
use App\Core\TextToSpeechService;
use App\Core\TextTools;
use App\Core\TranslationService;
use App\Models\AlertModel;
use App\Models\BlogModel;
use App\Models\BlogSummaryModel;
use App\Models\CommentModel;
use App\Models\ReactionModel;
use App\Models\TranslationModel;

/**
 * Front-Office : blog communautaire.
 * Lecture des blogs publiés ouverte à tous ; écriture réservée aux patients, proches et médecins.
 * Un blog écrit par un utilisateur est « en attente » jusqu'à la décision de l'administrateur.
 */
class BlogController extends FrontController
{
    protected string $page = 'blog';
    protected string $title = 'Blog communautaire | VIE';

    private const PER_PAGE = 6;
    private const AUTHOR_ROLES = ['patient', 'proche', 'medecin'];

    private BlogModel $blogs;
    private ReactionModel $reactions;
    private CommentModel $comments;
    private TranslationModel $translations;
    private TranslationService $translator;
    private TextToSpeechService $speech;
    private SimilarityService $similarity;
    private DiscussionSummaryService $summaries;
    private BlogSummaryService $blogSummarizer;
    private BlogSummaryModel $blogSummaries;
    private array $ia;

    public function __construct()
    {
        parent::__construct();
        $this->blogs = new BlogModel();
        $this->reactions = new ReactionModel();
        $this->comments = new CommentModel();
        $this->translations = new TranslationModel();
        $this->ia = (require __DIR__ . '/../../config.php')['ia'];
        $this->translator = new TranslationService($this->ia['translation']);
        $this->speech = new TextToSpeechService($this->ia['tts']);
        $this->similarity = new SimilarityService();
        $this->summaries = new DiscussionSummaryService();
        $this->blogSummarizer = new BlogSummaryService($this->ia['blog_summary']);
        $this->blogSummaries = new BlogSummaryModel();
    }

    // READ : liste (jointure blog + users + reaction)
    public function index(): void
    {
        $q = $this->get('q');
        $mine = $this->get('mine') === '1' && $this->user !== null;
        $pageNumber = max(1, (int) $this->get('p'));

        $filters = ['q' => $q];
        if ($mine) {
            // « Mes blogs » : tous les blogs de l'utilisateur, quel que soit leur statut (en attente, publié, refusé)
            $filters['auteur'] = $this->user->getId();
        } else {
            $filters['statut'] = 'publie';
        }

        $total = $this->blogs->count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $pageNumber = min($pageNumber, $pages);
        $rows = $this->blogs->search($filters, self::PER_PAGE, ($pageNumber - 1) * self::PER_PAGE);

        $this->renderPublic('index', [
            'rows' => $rows,
            'q' => $q,
            'mine' => $mine,
            'total' => $total,
            'pageNumber' => $pageNumber,
            'pages' => $pages,
            'canWrite' => $this->canWrite(),
        ]);
    }

    // READ : détail d'un blog + réactions + commentaires
    public function show(): void
    {
        $blog = $this->blogs->find((int) $this->get('id'));
        if ($blog === null || !$this->canView($blog)) {
            Flash::set('error', 'Blog introuvable.');
            $this->redirect('blog');
        }

        $id = (int) $blog['id_blog'];
        $userId = $this->user !== null ? $this->user->getId() : 0;
        $isOwner = $userId !== 0 && $userId === (int) $blog['id_auteur'];
        $isPublished = $blog['statut'] === 'publie';

        $myReaction = null;
        if ($this->user !== null) {
            $existing = $this->reactions->findByBlogAndAuthor($id, $userId);
            $myReaction = $existing['type'] ?? null;
        }

        // Métiers IA : version affichée (original ou traduction) et publications similaires
        $requestedLang = $this->get('lang');
        $version = $this->displayVersion($blog, $requestedLang, true);
        $similar = $isPublished ? $this->similarity->findSimilar(
            ['titre' => $blog['titre'], 'contenu' => $blog['contenu']],
            $this->blogs->findCandidates($id, (int) $this->ia['similarity_candidates']),
            (int) $this->ia['similarity_min'],
            3
        ) : [];

        // Métier IA : résumé du blog (IA ou extraction), à la demande de l'utilisateur connecté
        $canSummarize = $this->user !== null && mb_strlen($version['contenu']) >= $this->blogSummarizer->minChars();
        $blogSummary = null;
        if ($this->get('resume') === '1') {
            if (!$canSummarize) {
                Flash::set('warning', $this->user === null
                    ? 'Connectez-vous pour résumer cette publication.'
                    : 'Ce blog est assez court pour être lu en entier : le résumé est réservé aux textes plus longs.');
            } else {
                $blogSummary = $this->blogSummaryFor($blog, $version);
            }
        }

        // Métier IA : résumé intelligent de la discussion (calcul local)
        $counts = $this->reactions->countsByType($id);
        $comments = $isPublished ? $this->comments->findByBlog($id) : [];
        $summary = $isPublished
            ? $this->summaries->summarize($comments, $counts, ReactionModel::TYPES, (int) $this->ia['summary_min_comments'], (int) $this->ia['summary_points'])
            : null;

        $this->title = $blog['titre'] . ' | VIE';
        $this->renderPublic('show', [
            'summary' => $summary,
            'canSummarize' => $canSummarize,
            'blogSummary' => $blogSummary,
            'blogSummaryAi' => $this->blogSummarizer->hasAi(),
            'version' => $version,
            'requestedLang' => $requestedLang,
            'languages' => TranslationService::LANGUAGES,
            'ttsCloud' => $this->speech->isConfigured(),
            'similar' => $similar,
            'ia' => $this->ia,
            'blog' => $blog,
            'counts' => $counts,
            'reactors' => $this->reactions->findByBlog($id, 20),
            'comments' => $comments,
            'myReaction' => $myReaction,
            'isOwner' => $isOwner,
            'isPublished' => $isPublished,
            'userId' => $userId,
            'isAdmin' => $this->user !== null && $this->user->getRole() === 'admin',
            'canReact' => $this->user !== null && !$isOwner && $isPublished,
            'canComment' => $this->user !== null && $isPublished,
        ]);
    }

    // CREATE : le blog est envoyé « en attente » de la validation de l'administrateur
    public function create(): void
    {
        $this->requireRole(self::AUTHOR_ROLES, 'Seuls les patients, les proches et les médecins peuvent écrire un blog.');

        $form = ['titre' => '', 'contenu' => ''];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = BlogValidator::validate($form);

                // Règle métier : limite de publications par jour (anti-spam)
                if ($errors === [] && $this->blogs->countTodayByAuthor($this->user->getId()) >= BlogModel::MAX_PAR_JOUR) {
                    $errors['_form'] = 'Limite atteinte : ' . BlogModel::MAX_PAR_JOUR . ' blogs maximum par jour. Revenez demain.';
                }

                if ($errors === []) {
                    $id = $this->blogs->create($form['titre'], $form['contenu'], $this->user->getId());
                    Flash::set('success', 'Votre blog a bien été envoyé. Il sera visible par la communauté après validation par l\'administrateur.');
                    $this->checkSupport('blog', $id, AlertModel::blogText($form['titre'], $form['contenu']));
                    $this->redirect('blog-show', ['id' => $id]);
                }
            }
        }

        $this->title = 'Écrire un blog | VIE';
        $this->renderPublic('form', ['mode' => 'create', 'form' => $form, 'errors' => $errors, 'blog' => null]);
    }

    // UPDATE : seul l'auteur modifie son blog ; il repasse « en attente » pour être revalidé
    public function edit(): void
    {
        $this->requireLogin();
        $blog = $this->ownedBlog((int) $this->get('id'));

        $form = ['titre' => $blog['titre'], 'contenu' => $blog['contenu']];
        $errors = [];

        if (Security::isPost()) {
            $form = $this->readForm();
            if (!$this->csrfValid()) {
                $errors['_form'] = 'Jeton de sécurité invalide. Rechargez la page.';
            } else {
                $errors = BlogValidator::validate($form);
                if ($errors === []) {
                    $this->blogs->updateByAuthor((int) $blog['id_blog'], $form['titre'], $form['contenu']);
                    Flash::set('success', 'Modifications enregistrées. Votre blog est de nouveau en attente de validation par l\'administrateur.');
                    if ($form['titre'] !== $blog['titre'] || $form['contenu'] !== $blog['contenu']) {
                        $this->checkSupport('blog', (int) $blog['id_blog'], AlertModel::blogText($form['titre'], $form['contenu']));
                    }
                    $this->redirect('blog-show', ['id' => (int) $blog['id_blog']]);
                }
            }
        }

        $this->title = 'Modifier le blog | VIE';
        $this->renderPublic('form', ['mode' => 'edit', 'form' => $form, 'errors' => $errors, 'blog' => $blog]);
    }

    // DELETE : seul l'auteur supprime son blog (ses réactions et commentaires disparaissent avec lui)
    public function delete(): void
    {
        $this->requirePost();
        $this->requireLogin();

        if (!$this->csrfValid()) {
            Flash::set('error', 'Jeton de sécurité invalide.');
            $this->redirect('blog');
        }

        $blog = $this->ownedBlog((int) $this->post('id'));
        $this->blogs->delete((int) $blog['id_blog']);
        Flash::set('success', 'Votre blog a été supprimé.');
        $this->redirect('blog', ['mine' => 1]);
    }

    // MÉTIER IA : lecture vocale (Google Text-to-Speech) du blog, dans la langue affichée. Renvoie un fichier MP3.
    public function audio(): void
    {
        $this->requireLogin();
        $blog = $this->blogs->find((int) $this->get('id'));
        if ($blog === null || !$this->canView($blog)) {
            $this->audioError(404, 'Blog introuvable.');
        }

        // On libère le verrou de session : la synthèse peut durer plusieurs secondes
        session_write_close();

        try {
            $version = $this->displayVersion($blog, $this->get('lang'), false);
            if ($version['erreur'] !== null) {
                $this->audioError(503, $version['erreur']);
            }
            $title = rtrim($version['titre'], " \t\n.!?؟") . '.';
            $text = $title . "\n\n" . $version['contenu'];
            $file = $this->speech->audioFile((int) $blog['id_blog'], $version['langue'], $text);
        } catch (ApiException $e) {
            $this->audioError(503, $e->getMessage());
        }

        $this->sendFile($file, 'audio/mpeg');
    }

    // ---------- Aides ----------

    /**
     * Texte à afficher : l'original ou sa traduction (cache en base, sinon appel DeepL / Google).
     * Ne lève jamais d'exception : en cas d'échec, on retourne l'original et un message dans 'erreur'.
     *
     * @return array{titre:string,contenu:string,langue:string,original:string,traduit:bool,source:?string,fournisseur:?string,erreur:?string}
     */
    private function displayVersion(array $blog, string $lang, bool $withFlash): array
    {
        $original = TextTools::detectLanguage($blog['titre'] . "\n" . $blog['contenu']);
        $version = [
            'titre' => (string) $blog['titre'],
            'contenu' => (string) $blog['contenu'],
            'langue' => $original,
            'original' => $original,
            'traduit' => false,
            'source' => null,
            'fournisseur' => null,
            'erreur' => null,
        ];

        if ($lang === '' || $lang === $original || !isset(TranslationService::LANGUAGES[$lang])) {
            return $version;
        }
        if ($this->user === null) {
            $version['erreur'] = 'Connectez-vous pour traduire les publications.';
            return $version;
        }

        $hash = hash('sha256', $blog['titre'] . "\n" . $blog['contenu']);
        $id = (int) $blog['id_blog'];
        $cached = $this->translations->findValid($id, $lang, $hash);

        if ($cached === null) {
            try {
                $result = $this->translator->translate([$blog['titre'], $blog['contenu']], $lang);
                $cached = [
                    'langue_source' => $result['source'] !== '' ? $result['source'] : $original,
                    'titre' => $result['textes'][0],
                    'contenu' => $result['textes'][1],
                    'fournisseur' => $result['fournisseur'],
                ];
                $this->translations->save($id, $lang, $cached['langue_source'], $cached['titre'], $cached['contenu'], $hash, $cached['fournisseur']);
            } catch (ApiException $e) {
                $version['erreur'] = $e->getMessage();
                if ($withFlash) {
                    Flash::set('warning', $e->getMessage());
                }
                return $version;
            }
        }

        // Le fournisseur peut détecter une autre langue source que notre détecteur local : on garde la sienne.
        if ($cached['langue_source'] === $lang) {
            $version['langue'] = $lang;
            $version['original'] = $lang;
            return $version;
        }
        return [
            'titre' => $cached['titre'],
            'contenu' => $cached['contenu'],
            'langue' => $lang,
            'traduit' => true,
            'source' => $cached['langue_source'],
            'fournisseur' => $cached['fournisseur'],
        ] + $version;
    }

    /**
     * Résumé du texte affiché (original ou traduit), dans sa langue. Mis en cache par blog et par langue ;
     * un résumé par extraction est refait dès qu'une clé d'IA devient disponible.
     *
     * @return array{resume:string,points:string[],fournisseur:string}
     */
    private function blogSummaryFor(array $blog, array $version): array
    {
        $id = (int) $blog['id_blog'];
        $lang = $version['langue'];
        $hash = hash('sha256', $version['titre'] . "\n" . $version['contenu']);

        $cached = $this->blogSummaries->findValid($id, $lang, $hash);
        if ($cached !== null && !($cached['fournisseur'] === 'local' && $this->blogSummarizer->hasAi())) {
            return $cached;
        }

        $result = $this->blogSummarizer->summarize($version['titre'], $version['contenu'], $lang);
        $this->blogSummaries->save($id, $lang, $result['resume'], $result['points'], $result['fournisseur'], $hash);
        return $result;
    }

    private function audioError(int $status, string $message): void
    {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        exit;
    }

    /** Envoie un fichier avec prise en charge d'une plage d'octets (Range), nécessaire pour avancer dans l'audio. */
    private function sendFile(string $file, string $mime): void
    {
        $size = (int) filesize($file);
        $start = 0;
        $end = $size - 1;
        $status = 200;

        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : $end;
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            $status = 206;
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }

        http_response_code($status);
        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . ($end - $start + 1));
        header('Cache-Control: private, max-age=3600');
        header_remove('Pragma');

        $fh = fopen($file, 'rb');
        fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh)) {
            $chunk = fread($fh, min(8192, $left));
            if ($chunk === false) {
                break;
            }
            echo $chunk;
            $left -= strlen($chunk);
        }
        fclose($fh);
        exit;
    }


    private function canWrite(): bool
    {
        return $this->user !== null && in_array($this->user->getRole(), self::AUTHOR_ROLES, true);
    }

    /** Un blog non publié n'est visible que par son auteur et par l'administrateur. */
    private function canView(array $blog): bool
    {
        if ($blog['statut'] === 'publie') {
            return true;
        }
        if ($this->user === null) {
            return false;
        }
        return $this->user->getRole() === 'admin' || $this->user->getId() === (int) $blog['id_auteur'];
    }

    /** Retourne le blog s'il appartient à l'utilisateur connecté, sinon redirige avec un message. */
    private function ownedBlog(int $id): array
    {
        $blog = $this->blogs->find($id);
        if ($blog === null) {
            Flash::set('error', 'Blog introuvable.');
            $this->redirect('blog');
        }
        if ((int) $blog['id_auteur'] !== $this->user->getId()) {
            Flash::set('error', 'Vous ne pouvez modifier que vos propres blogs.');
            $this->redirect('blog-show', ['id' => $id]);
        }
        return $blog;
    }

    private function readForm(): array
    {
        return [
            'titre' => $this->post('titre'),
            'contenu' => $this->post('contenu'),
        ];
    }
}

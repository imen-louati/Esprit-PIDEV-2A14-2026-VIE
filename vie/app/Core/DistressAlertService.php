<?php

namespace App\Core;

use App\Models\AlertModel;
use Throwable;

/**
 * Métier « Détection des commentaires et des blogs nécessitant un soutien » : enchaîne les étapes.
 *
 *   texte       -> API d'analyse (émotions, expressions) -> algorithme Python (score, niveau)
 *               -> table signalement -> alerte aux modérateurs et aux professionnels habilités
 *
 * L'analyse ne bloque et ne supprime JAMAIS un texte. API en panne : le lexique Python prend le relais.
 * Python en panne : le texte est marqué « à analyser » et reste visible des modérateurs.
 *
 * C'est un outil de signalement : ni diagnostic psychologique, ni évaluation de la dangerosité.
 */
final class DistressAlertService
{
    private array $cfg;
    private string $appUrl;
    private AlertModel $alerts;
    private EmotionApiService $api;
    private DistressScorer $scorer;
    private bool $apiDown = false;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config.php';
        $this->cfg = $config['ia']['distress'];
        $this->appUrl = rtrim((string) $config['app_url'], '/');
        $this->alerts = new AlertModel();
        // Mêmes clés, modèles et adresses que le résumé de blog, sauf ce que « distress » redéfinit
        $this->api = new EmotionApiService($this->cfg + $config['ia']['blog_summary']);
        $this->scorer = new DistressScorer((string) $this->cfg['python_bin'], (int) $this->cfg['python_timeout']);
    }

    public function usesApi(): bool
    {
        return $this->api->isConfigured();
    }

    /**
     * Analyse un commentaire ou un blog et enregistre le résultat. Ne lève jamais d'exception.
     * @param string $type 'commentaire' ou 'blog' (pour un blog, $contenu = AlertModel::blogText(titre, contenu))
     * @return string|null niveau obtenu, ou null si l'analyse a échoué
     */
    public function process(string $type, int $id, int $idAuteur, string $contenu): ?string
    {
        try {
            // 1 et 2. API : émotions et expressions (facultative)
            $api = null;
            if (!$this->apiDown && $this->api->isConfigured()) {
                try {
                    $api = $this->api->analyze($contenu);
                } catch (ApiException $e) {
                    $this->apiDown = true; // inutile d'attendre à nouveau pendant cette requête
                }
            }

            // 3 et 4. Algorithme Python : score et niveau de priorité
            try {
                $recent = $this->alerts->countRecentByAuthor($idAuteur, $type, $id, (int) $this->cfg['recurrence_days']);
                $result = $this->scorer->score($contenu, $api, $recent, $type);
            } catch (Throwable $e) {
                error_log('[VIE] Analyse de soutien : ' . $e->getMessage());
                $this->alerts->saveFailure($type, $id, $idAuteur, $contenu);
                return null;
            }

            // 5. Enregistrement puis alerte
            $isNew = $this->alerts->saveResult($type, $id, $idAuteur, $contenu, $result, $api['fournisseur'] ?? 'local');
            if ($isNew && in_array($result['niveau'], (array) $this->cfg['notify_levels'], true)) {
                $this->notify($type, (string) $result['niveau']);
            }
            return (string) $result['niveau'];
        } catch (Throwable $e) {
            // Table absente, base indisponible... : le texte est déjà enregistré, on n'affiche pas d'erreur.
            error_log('[VIE] Signalement de soutien : ' . $e->getMessage());
            return null;
        }
    }

    /** Message affiché à l'auteur (lui seul) quand son texte exprime une détresse. */
    public function supportMessage(?string $niveau): ?string
    {
        return in_array($niveau, ['eleve', 'urgent'], true) ? (string) $this->cfg['support_message'] : null;
    }

    /** E-mail volontairement sans nom ni texte : ces données sensibles restent sur le site. */
    private function notify(string $type, string $niveau): void
    {
        $label = AlertModel::NIVEAUX[$niveau];
        $what = $type === 'blog' ? 'Un blog' : 'Un commentaire';
        $body = "Bonjour,\n\n" . $what . " demande une relecture (priorité : " . $label . ").\n"
            . "Connectez-vous à votre espace VIE, menu « Signalements », pour le lire"
            . ($this->appUrl !== '' ? " :\n" . $this->appUrl . '/index.php?page=alerts' : '.') . "\n\n"
            . "Ce repérage est automatique et peut se tromper. Il ne constitue pas un diagnostic.\n\nL'équipe VIE";
        foreach ($this->alerts->recipients() as $email) {
            Mailer::send($email, 'VIE : ' . mb_strtolower($what) . ' à relire (priorité ' . mb_strtolower($label) . ')', $body);
        }
    }
}

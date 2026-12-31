<?php

namespace App\Core;

use RuntimeException;

/**
 * Pont PHP -> Python : exécute python/detresse/main.py (algorithme de score) et lit sa réponse JSON.
 *
 * La commande est un tableau : aucun shell n'est utilisé et le commentaire passe par l'entrée standard,
 * jamais par la ligne de commande (pas d'injection possible).
 */
final class DistressScorer
{
    private const SCRIPT = __DIR__ . '/../../python/detresse/main.py';
    private const NIVEAUX = ['faible', 'moyen', 'eleve', 'urgent'];

    /** @var string[] */
    private array $binaries;
    private int $timeout;

    public function __construct(string $pythonBin = '', int $timeout = 10)
    {
        $this->binaries = $pythonBin !== ''
            ? [$pythonBin]
            : (PHP_OS_FAMILY === 'Windows' ? ['python', 'py'] : ['python3', 'python']);
        $this->timeout = max(1, $timeout);
    }

    /** @throws RuntimeException si Python est introuvable, trop lent ou renvoie une réponse invalide */
    public function score(string $texte, ?array $api, int $alertesRecentes, string $type = 'commentaire'): array
    {
        $input = json_encode(
            ['texte' => $texte, 'api' => $api, 'alertes_recentes' => $alertesRecentes, 'type' => $type],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );

        $error = 'Python introuvable';
        foreach ($this->binaries as $binary) {
            [$ok, $output, $error] = $this->run($binary, $input);
            if (!$ok) {
                continue;
            }
            $result = json_decode($output, true);
            if (is_array($result) && isset($result['score'], $result['confiance'], $result['detail'])
                && in_array($result['niveau'] ?? null, self::NIVEAUX, true)) {
                return $result;
            }
            $error = 'réponse invalide du script Python';
        }
        throw new RuntimeException($error);
    }

    /**
     * Fichiers temporaires plutôt que des « pipes » pour la sortie : lecture non bloquante aussi sous Windows (XAMPP).
     * @return array{0:bool,1:string,2:string}
     */
    private function run(string $binary, string $input): array
    {
        $out = tmpfile();
        $err = tmpfile();
        if ($out === false || $err === false) {
            return [false, '', 'fichier temporaire impossible à créer'];
        }

        $process = @proc_open([$binary, '-B', self::SCRIPT], [0 => ['pipe', 'r'], 1 => $out, 2 => $err], $pipes);
        if (!is_resource($process)) {
            return [false, '', 'impossible de lancer « ' . $binary . ' »'];
        }
        @fwrite($pipes[0], $input);
        fclose($pipes[0]);

        $deadline = microtime(true) + $this->timeout;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }
            usleep(10000);
        } while (microtime(true) < $deadline);

        if ($status['running']) {
            proc_terminate($process);
            proc_close($process);
            return [false, '', 'délai dépassé'];
        }
        proc_close($process);

        rewind($out);
        rewind($err);
        $output = (string) stream_get_contents($out);
        $stderr = trim(substr((string) stream_get_contents($err), -300));
        return $status['exitcode'] === 0
            ? [true, $output, '']
            : [false, '', $binary . ' : code ' . $status['exitcode'] . ' ' . $stderr];
    }
}

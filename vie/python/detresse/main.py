"""
Point d'entrée appelé par PHP (app/Core/DistressScorer.php).
Entrée  (stdin)  : JSON {"texte": "...", "api": {...} ou null, "alertes_recentes": 0, "type": "commentaire" ou "blog"}
Sortie (stdout) : JSON {"score": 72, "niveau": "eleve", ...}

Essai à la main :  python python/detresse/main.py "Je suis fatigué de tous ces traitements"
Python 3.8 ou plus, aucune bibliothèque à installer.
"""
import json
import sys

sys.dont_write_bytecode = True

from score import calculer  # noqa: E402


def main():
    if len(sys.argv) > 1:
        print(json.dumps(calculer(" ".join(sys.argv[1:])), ensure_ascii=True, indent=2))
        return 0
    try:
        entree = json.loads(sys.stdin.buffer.read().decode("utf-8"))
        resultat = calculer(entree["texte"], entree.get("api"), entree.get("alertes_recentes", 0),
                            entree.get("type", "commentaire"))
    except (ValueError, KeyError, AttributeError, TypeError) as erreur:
        sys.stderr.write("Entree invalide : " + type(erreur).__name__ + "\n")
        return 2
    sys.stdout.write(json.dumps(resultat, ensure_ascii=True))  # ASCII : pas de souci d'encodage sous Windows
    return 0


if __name__ == "__main__":
    sys.exit(main())

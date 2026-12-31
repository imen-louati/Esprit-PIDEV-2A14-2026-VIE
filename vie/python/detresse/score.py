"""
Calcul du score de priorité de relecture d'un commentaire ou d'un blog (0 à 100).

    score = émotions (0-45) + expressions (0-40) + contexte (0-15) - facteurs protecteurs (0-15)

Émotions et expressions sont combinées par « 1 - produit(1 - poids x intensité) » : chaque signal ajoute
de l'information, mais dix mots tristes ne valent jamais plus que le maximum prévu.
Une expression critique impose un score plancher, quoi que réponde l'API.

ATTENTION : ce score sert à trier les commentaires à relire par une personne.
Ce n'est ni un diagnostic psychologique, ni une mesure de dangerosité.
"""
import re
import unicodedata

import lexique as L

_ARABE = str.maketrans({"ى": "ي", "ة": "ه", "ـ": ""})


# ---------------------------------------------------------------- Normalisation et motifs

def _norm_car(c):
    base = "".join(x for x in unicodedata.normalize("NFD", c.lower()) if unicodedata.category(x) != "Mn")
    return base.replace("œ", "oe").replace("æ", "ae").translate(_ARABE)


def normaliser(texte):
    """Texte simplifié + position d'origine de chaque caractère (pour surligner dans le commentaire réel)."""
    sortie, positions = [], []
    for i, c in enumerate(texte):
        n = _norm_car(c)
        if c in ".!?;؟؛\n":
            n = "."
        elif c in ",،:":
            n = ","
        elif not n or not n.isalnum():
            if unicodedata.category(c) == "Mn" or c == "ـ":
                continue
            n = " "
        for x in n:
            if x == " " and sortie and sortie[-1] == " ":
                continue
            sortie.append(x)
            positions.append(i)
    return "".join(sortie), positions


def _motif(source):
    source = "".join(c if ord(c) < 128 else _norm_car(c) for c in source)
    # Les espaces hors classes de caractères [...] acceptent aussi une virgule
    source = re.sub(r"\[[^\]]*\]| ", lambda m: r"[ ,]+" if m.group(0) == " " else m.group(0), source)
    return re.compile(r"(?<!\w)(?:" + source + r")(?!\w)")


EXPRESSIONS = [(cat, _motif(p)) for cat, motifs in L.EXPRESSIONS.items() for p in motifs]
MOTS = [(emo, val, _motif(p)) for emo, motifs in L.MOTS.items() for p, val in motifs]
PROTECTION = [_motif(p) for p in L.PROTECTION]
NEGATION = re.compile("".join(c if ord(c) < 128 else _norm_car(c) for c in L.NEGATION))
JE, TU, INTENSITE, DUREE, PASSE = (_motif(p) for p in (L.PREMIERE_PERSONNE, L.DEUXIEME_PERSONNE, L.INTENSITE, L.DUREE, L.PASSE))


def _borner(x, bas=0.0, haut=1.0):
    try:
        x = float(x)
    except (TypeError, ValueError):
        return bas
    return bas if x != x else max(bas, min(haut, x))


def _cumul(valeurs):
    reste = 1.0
    for v in valeurs:
        reste *= 1.0 - _borner(v)
    return 1.0 - reste


# ---------------------------------------------------------------- Analyse locale (lexique)

def _phrase(norm, debut, fin):
    a = norm.rfind(".", 0, debut) + 1
    b = norm.find(".", fin)
    return a, (b if b != -1 else len(norm))


def _facteur(norm, debut, fin, critique=False):
    """Atténuation du signal : négation juste avant, ou phrase adressée à quelqu'un d'autre."""
    a, b = _phrase(norm, debut, fin)
    if NEGATION.search(norm[a:debut]):
        return L.FACTEUR_NEGATION_CRITIQUE if critique else L.FACTEUR_NEGATION
    phrase = norm[a:b]
    if TU.search(phrase) and not JE.search(phrase):
        return L.FACTEUR_AUTRUI
    return 1.0


def _facteur_blog(norm, debut, fin):
    """Mots isolés d'un blog : atténués dans une phrase générale ou au passé."""
    a, b = _phrase(norm, debut, fin)
    if not JE.search(norm[a:b]):
        return L.FACTEUR_BLOG_GENERAL
    return L.FACTEUR_BLOG_PASSE if PASSE.search(norm[a:b]) else 1.0


def _citation(texte, positions, debut, fin):
    while fin > debut + 1 and fin - 1 < len(positions) and texte[positions[fin - 1]].isspace():
        fin -= 1
    return positions[debut], positions[fin - 1] + 1


def analyser_localement(texte, type_texte="commentaire"):
    norm, pos = normaliser(texte)
    emotions, expressions, occupes = {}, [], []

    for cat, motif in EXPRESSIONS:
        for m in motif.finditer(norm):
            if any(m.start() < f and d < m.end() for d, f in occupes):
                continue  # déjà couvert par une expression plus forte
            critique = "plancher" in L.CATEGORIES[cat] and L.CATEGORIES[cat]["poids"] >= 1
            facteur = _facteur(norm, m.start(), m.end(), critique)
            if facteur <= 0:
                continue
            occupes.append((m.start(), m.end()))
            d, f = _citation(texte, pos, m.start(), m.end())
            expressions.append({"categorie": cat, "texte": texte[d:f], "debut": d, "fin": f, "facteur": facteur, "source": "lexique"})

    for emotion, intensite, motif in MOTS:
        for m in motif.finditer(norm):
            v = intensite * _facteur(norm, m.start(), m.end())
            if type_texte == "blog":
                v *= _facteur_blog(norm, m.start(), m.end())
            if v > 0:
                emotions[emotion] = max(emotions.get(emotion, 0.0), v)

    protection = sum(1 for p in PROTECTION for m in list(p.finditer(norm))[:1]
                     if not NEGATION.search(norm[_phrase(norm, m.start(), m.end())[0]:m.start()]))
    return {
        "norm": norm, "pos": pos, "emotions": emotions, "expressions": expressions, "protection": protection,
        "je": bool(JE.search(norm)), "intensite": bool(INTENSITE.search(norm)), "duree": bool(DUREE.search(norm)),
    }


# ---------------------------------------------------------------- Fusion avec la réponse de l'API

def fusionner(texte, local, api):
    """L'API peut ajouter des signaux ; elle ne peut pas effacer une expression repérée par le lexique."""
    emotions = dict(local["emotions"])
    expressions = list(local["expressions"])
    a_verifier = False
    if not isinstance(api, dict):
        return emotions, expressions, a_verifier

    recues = api.get("emotions")
    recues = recues if isinstance(recues, dict) else {}
    for emotion in L.POIDS_EMOTIONS:
        l, a = emotions.get(emotion, 0.0), _borner(recues.get(emotion, 0))
        emotions[emotion] = a if a >= l else (a + l) / 2

    proposees = api.get("expressions")
    for item in (proposees if isinstance(proposees, list) else [])[:10]:
        if not isinstance(item, dict) or item.get("categorie") not in L.CATEGORIES:
            continue
        cat = item["categorie"]
        cible = normaliser(str(item.get("texte", "")))[0].strip(" .,")
        i = local["norm"].find(cible) if len(cible) >= 4 else -1
        if i < 0:  # citation inventée par le modèle : jamais affichée ni comptée, mais un cas critique doit être relu
            a_verifier = a_verifier or cat == "ne_plus_vivre"
            continue
        d, f = _citation(texte, local["pos"], i, i + len(cible))
        if any(e["debut"] < f and d < e["fin"] and L.CATEGORIES[e["categorie"]]["poids"] >= L.CATEGORIES[cat]["poids"] for e in expressions):
            continue
        expressions.append({"categorie": cat, "texte": texte[d:f], "debut": d, "fin": f, "facteur": 1.0, "source": "api"})
    return emotions, expressions, a_verifier


# ---------------------------------------------------------------- Score, niveau, confiance

def niveau_pour(score):
    return next(nom for nom, seuil in L.SEUILS if score >= seuil)


def calculer(texte, api=None, alertes_recentes=0, type_texte="commentaire"):
    """
    texte            : commentaire, ou titre + contenu d'un blog
    type_texte       : "commentaire" ou "blog"
    api              : {"emotions": {nom: 0..1}, "expressions": [{"categorie", "texte"}]} ou None
    alertes_recentes : signalements récents du même auteur (la répétition augmente la priorité)
    """
    texte = str(texte)
    local = analyser_localement(texte, type_texte)
    emotions, expressions, a_verifier = fusionner(texte, local, api)

    # Chaque expression renforce les émotions qu'elle traduit
    for e in expressions:
        for emotion, v in L.CATEGORIES[e["categorie"]]["emotions"].items():
            emotions[emotion] = max(emotions.get(emotion, 0.0), v * e["facteur"])
    emotions = {k: round(v, 2) for k, v in emotions.items() if v >= 0.05}

    pts_emotions = L.MAX_EMOTIONS * _cumul(L.POIDS_EMOTIONS[k] * v for k, v in emotions.items())

    # Une même catégorie répétée ne compte qu'une fois (la plus forte)
    par_categorie = {}
    for e in expressions:
        par_categorie[e["categorie"]] = max(par_categorie.get(e["categorie"], 0), L.CATEGORIES[e["categorie"]]["poids"] * e["facteur"])
    pts_expressions = L.MAX_EXPRESSIONS * _cumul(par_categorie.values())

    pts_contexte = 0
    if emotions or expressions:
        pts_contexte = min(L.MAX_CONTEXTE, 4 * local["je"] + 3 * local["intensite"] + 3 * local["duree"]
                           + min(5, 2.5 * max(0, int(_borner(alertes_recentes, 0, 99)))))

    planchers = [L.CATEGORIES[e["categorie"]]["plancher"] for e in expressions
                 if "plancher" in L.CATEGORIES[e["categorie"]] and e["facteur"] == 1.0]
    if a_verifier:
        planchers.append(L.PLANCHER_A_VERIFIER)
    plancher = max(planchers, default=0)
    pts_protection = 0 if plancher >= L.PLANCHER_A_VERIFIER else min(L.MAX_PROTECTION, 5 * local["protection"])

    brut = max(0.0, min(100.0, pts_emotions + pts_expressions + pts_contexte - pts_protection))
    score = int(round(max(brut, plancher)))
    return {
        "score": score,
        "niveau": niveau_pour(score),
        "confiance": confiance(texte, local, api, emotions, expressions),
        "emotions": dict(sorted(emotions.items(), key=lambda kv: -kv[1])),
        "expressions": [{k: e[k] for k in ("categorie", "texte", "debut", "fin", "source")} for e in sorted(expressions, key=lambda e: e["debut"])],
        "detail": {
            "emotions": round(pts_emotions, 1), "expressions": round(pts_expressions, 1), "contexte": round(pts_contexte, 1),
            "protection": round(-pts_protection, 1), "plancher": plancher if plancher > brut else 0,
        },
    }


def confiance(texte, local, api, emotions, expressions):
    """Indice (0-100) : quantité d'indices et accord entre les deux analyses. Ce n'est pas une probabilité."""
    c = 45 + min(20, 5 * (len(emotions) + len(expressions)))
    if isinstance(api, dict):
        c += 10
        vues = {k for k, v in (api.get("emotions") if isinstance(api.get("emotions"), dict) else {}).items() if _borner(v) >= 0.3}
        locales = set(local["emotions"]) | {k for e in local["expressions"] for k in L.CATEGORIES[e["categorie"]]["emotions"]}
        if (vues & locales) or (not vues and not locales):
            c += 20
        elif vues or locales:
            c -= 10
    if len(texte.strip()) < 25:
        c -= 15
    if local["protection"] and (local["emotions"] or local["expressions"]):
        c -= 10  # message mitigé
    return max(20, min(95, c))

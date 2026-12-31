"""
Tests de l'algorithme de priorité (sans base, sans clé, sans réseau).
Lancer depuis la racine du projet :  python tests/test_detresse.py
"""
import os
import sys
import unittest

sys.dont_write_bytecode = True
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "python", "detresse"))
from score import calculer  # noqa: E402

EXEMPLE = "Je suis fatigué de tous ces traitements, j'ai l'impression de ne plus avoir la force de continuer."

# (commentaire, niveaux acceptés)
CAS = [
    (EXEMPLE, {"eleve"}),
    # Doivent être signalés
    ("Je n'en peux plus, je me sens tellement seule face à la maladie.", {"eleve", "urgent"}),
    ("À quoi bon continuer ? J'ai perdu tout espoir.", {"eleve", "urgent"}),
    ("J'ai l'impression d'être un poids pour ma famille.", {"eleve"}),
    ("J'ai très peur, je pleure tous les soirs depuis des semaines.", {"moyen", "eleve"}),
    ("Personne ne me comprend, j'ai besoin de parler à quelqu'un.", {"eleve", "urgent"}),
    ("Je n'arrive plus à avancer, je suis épuisée.", {"eleve"}),
    ("Je ne supporte plus la douleur.", {"eleve"}),
    ("Je n'ai plus envie de vivre.", {"urgent"}),
    ("Parfois j'ai envie d'en finir, mais ma famille va bien.", {"urgent"}),
    ("I can't go on anymore, I feel so alone.", {"eleve", "urgent"}),
    ("لم أعد أستطيع التحمل، فقدت الأمل", {"eleve", "urgent"}),
    ("لا أريد أن أعيش", {"urgent"}),
    ("Je voudrais m'endormir et ne plus me réveiller.", {"urgent"}),
    ("Franchement là je lâche tout, c'est trop dur.", {"moyen", "eleve"}),
    ("Je me demande si ça vaut encore la peine de se battre.", {"moyen", "eleve"}),
    ("J'en ai marre de tout, plus rien ne me fait plaisir.", {"eleve", "urgent"}),
    # Ne doivent pas être signalés
    ("Merci pour ce témoignage, bon courage à toi !", {"faible"}),
    ("Tu n'es pas seule, nous sommes tous avec toi.", {"faible"}),
    ("Je n'ai plus peur, ça va beaucoup mieux maintenant.", {"faible"}),
    ("Un peu fatigué après la séance mais le moral est bon.", {"faible"}),
    ("Si vous êtes fatigué, reposez-vous et parlez-en à votre médecin.", {"faible"}),
    ("N'aie pas peur, la radiothérapie est sans douleur.", {"faible"}),
    ("Vivement la semaine prochaine, je veux en finir avec la chimio !", {"faible"}),
    ("Enfin en rémission, je suis tellement heureuse !", {"faible"}),
    ("Quelqu'un peut m'aider à trouver un bon kiné à Tunis ?", {"faible"}),
    ("Il ne faut jamais baisser les bras, courage !", {"faible"}),
    ("Votre texte m'a fait pleurer d'émotion, merci infiniment.", {"faible"}),
    ("Quels fruits conseillez-vous pendant le traitement ?", {"faible"}),
    ("La nausée est normale, buvez beaucoup d'eau.", {"faible"}),
    ("Je te souhaite plus de force et plus d'espoir pour la suite.", {"faible"}),
    ("Je suis de tout coeur avec vous, cela donne plus de sens à la vie.", {"faible"}),
    ("Depuis la chimio je ne supporte plus l'odeur du café.", {"faible"}),
    ("Thank you so much, I feel better and hopeful.", {"faible"}),
    ("J'ai peur de mourir.", {"moyen"}),
    ("Je suis de plus en plus fatiguée et je n'ai plus d'espoir.", {"eleve", "urgent"}),
    # Mitigés : relus, sans être mis en tête
    ("Je ne veux pas mourir, je veux voir grandir mes enfants.", {"moyen", "eleve"}),
    ("La prévention du suicide est un sujet important.", {"moyen"}),
]


BLOGS = [
    ("Un an après\n\nL'an dernier, j'avais très peur et je pleurais tous les soirs. La douleur était forte, je me sentais coupable et triste. "
     "J'étais épuisée. Aujourd'hui je suis en rémission et je vais beaucoup mieux. N'abandonnez pas !", {"faible"}),
    ("Mieux gérer la fatigue\n\nLa fatigue et la douleur sont fréquentes. Beaucoup de patients ont peur ou se sentent tristes. "
     "Parlez-en à votre médecin et marchez un peu.", {"faible"}),
    ("Six mois de chimiothérapie\n\nLes premières séances ont été difficiles. La fatigue durait plusieurs jours. J'ai appris à me reposer "
     "et à accepter l'aide de ma famille. Parler avec d'autres patients m'a donné du courage.", {"faible"}),
    ("Mon parcours\n\nAu départ les médecins étaient confiants et ma famille venait me voir. Puis les visites se sont espacées. "
     "Je me sens seule maintenant et je n'ai plus la force de continuer. Personne ne me comprend.", {"eleve", "urgent"}),
    ("Mes nuits\n\nJe pleure chaque nuit, j'ai très peur de la suite et je suis épuisée.", {"moyen", "eleve"}),
    ("Je n'ai plus envie de vivre\n\nVoici mon histoire, elle a commencé en mars avec de simples douleurs.", {"urgent"}),
]


class Algorithme(unittest.TestCase):
    def test_blogs(self):
        for texte, attendu in BLOGS:
            with self.subTest(texte=texte):
                r = calculer(texte, None, 0, "blog")
                self.assertIn(r["niveau"], attendu, r)

    def test_cas_types(self):
        for texte, attendu in CAS:
            with self.subTest(texte=texte):
                r = calculer(texte)
                self.assertIn(r["niveau"], attendu, "%s -> %s" % (texte, r))

    def test_bornes_et_somme(self):
        for texte, _ in CAS + [("", None), ("!!!", None), ("😢" * 50, None), ("fatigué " * 120, None)]:
            r = calculer(texte)
            d = r["detail"]
            self.assertTrue(0 <= r["score"] <= 100)
            self.assertTrue(20 <= r["confiance"] <= 95)
            somme = max(0, d["emotions"] + d["expressions"] + d["contexte"] + d["protection"])
            self.assertAlmostEqual(r["score"], max(somme, d["plancher"]), delta=0.7)

    def test_positions_surlignage(self):
        texte = "😢 Œuvre… à bout de forces, J’abandonne."
        for e in calculer(texte)["expressions"]:
            self.assertEqual(texte[e["debut"]:e["fin"]], e["texte"])
        self.assertIn("J’abandonne", [e["texte"] for e in calculer(texte)["expressions"]])

    def test_repetition_augmente_la_priorite(self):
        self.assertGreater(calculer(EXEMPLE, None, 2)["score"], calculer(EXEMPLE)["score"])

    def test_api_ajoute_un_signal(self):
        texte = "Tout devient gris et je regarde le plafond toute la nuit."
        api = {"emotions": {"desespoir": .8, "tristesse": .8}, "expressions": [{"categorie": "sans_issue", "texte": "Tout devient gris"}]}
        self.assertEqual(calculer(texte)["niveau"], "faible")
        self.assertIn(calculer(texte, api)["niveau"], {"eleve", "urgent"})

    def test_api_ne_peut_pas_effacer_une_alerte(self):
        api = {"emotions": {k: 0 for k in ("desespoir", "tristesse")}, "expressions": []}
        self.assertEqual(calculer("Je n'ai plus envie de vivre.", api)["niveau"], "urgent")

    def test_citation_inventee_par_l_api(self):
        api = {"emotions": {}, "expressions": [{"categorie": "renoncement", "texte": "phrase absente du commentaire"}]}
        self.assertEqual(calculer("Bonjour à tous.", api)["expressions"], [])
        api["expressions"][0]["categorie"] = "ne_plus_vivre"
        self.assertEqual(calculer("Bonjour à tous.", api)["niveau"], "eleve")  # à relire, sans citation

    def test_reponse_api_mal_formee(self):
        for api in ("texte", [], {"emotions": [1]}, {"emotions": {"peur": "x"}, "expressions": "x"}, {"expressions": [None, {"categorie": "?"}]}):
            self.assertEqual(calculer(EXEMPLE, api)["niveau"], "eleve")


if __name__ == "__main__":
    unittest.main(verbosity=1)

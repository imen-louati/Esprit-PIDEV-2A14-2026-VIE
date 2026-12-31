"""
Lexique et réglages du métier « Détection des commentaires nécessitant un soutien ».

Tout ce qui se règle est ici : poids des émotions, expressions repérées, seuils des niveaux.
Les motifs sont écrits SANS accents ni majuscules : le texte est normalisé avant la recherche
(voir score.normaliser). Un espace dans un motif accepte plusieurs espaces ou une virgule.
Langues : français, anglais, arabe et quelques tournures tunisiennes courantes.
"""

# ---------------------------------------------------------------- Pondération des émotions
# Poids = importance de l'émotion pour la PRIORITÉ DE RELECTURE (pas sa gravité clinique).
POIDS_EMOTIONS = {
    "desespoir": 0.90,
    "isolement": 0.60,
    "epuisement": 0.60,
    "tristesse": 0.55,
    "peur": 0.50,
    "culpabilite": 0.50,
    "douleur": 0.45,
    "colere": 0.25,
}

# ---------------------------------------------------------------- Points maximum de chaque partie du score
MAX_EMOTIONS = 45
MAX_EXPRESSIONS = 40
MAX_CONTEXTE = 15
MAX_PROTECTION = 15          # points retirés au maximum

# ---------------------------------------------------------------- Niveaux de priorité (score minimal)
SEUILS = [("urgent", 80), ("eleve", 50), ("moyen", 25), ("faible", 0)]
PLANCHER_CRITIQUE = 85       # une expression critique place toujours le commentaire en « urgent »
PLANCHER_A_VERIFIER = 50     # critique signalé par l'API mais citation introuvable dans le texte

# ---------------------------------------------------------------- Catégories d'expressions
# poids : force du signal (0 à 1) ; emotions : intensités que l'expression ajoute ; plancher : score minimal.
CATEGORIES = {
    "ne_plus_vivre": {"poids": 1.00, "emotions": {"desespoir": 1.0}, "plancher": PLANCHER_CRITIQUE},
    "renoncement": {"poids": 0.80, "emotions": {"epuisement": 0.8, "desespoir": 0.6}},
    "sans_issue": {"poids": 0.75, "emotions": {"desespoir": 0.8}},
    "fardeau": {"poids": 0.70, "emotions": {"culpabilite": 0.8, "desespoir": 0.4}},
    "appel_aide": {"poids": 0.65, "emotions": {"desespoir": 0.3}},
    "solitude": {"poids": 0.55, "emotions": {"isolement": 0.8}},
    "theme_sensible": {"poids": 0.50, "emotions": {}, "plancher": 25},
}

# « ne ... plus » : exige la négation, pour ne pas confondre « je n'ai plus de force » et « je te souhaite plus de force »
NE_PLUS = r"(?:(?:ne|n) (?:\w+ ){0,3}|ai |y a )plus (?:avoir |du tout )*"

EXPRESSIONS = {
    "ne_plus_vivre": [
        r"(?:envie|veux|voudrais|voulais|prefere|prefererais|aimerais) (?:de )?mourir",
        r"(?:plus|pas) (?:avoir )?(?:envie|la force|le courage|le gout) de vivre",
        r"(?:ne |n )?(?:veux|voudrais|peux) plus vivre",
        r"(?:envie d|veux|voudrais|pense a|songe a) en finir(?! avec (?:la|le|les|ce|cette|ces|mon|ma|mes) (?:chimio\w*|traitement\w*|radio\w*|seance\w*|cure\w*|examen\w*|maladie|cancer))",
        r"en finir avec (?:la|ma) vie", r"mettre fin a (?:mes jours|ma vie|tout)",
        r"(?:me|m) (?:suicider|tuer|supprimer)", r"(?:pensees?|idees?|envies?) suicidaires?",
        r"me faire du mal", r"(?:veux|voudrais|envie de|aimerais) disparaitre",
        r"(?:serais|serait|seraient) (?:mieux|plus tranquilles?|soulages?) (?:morte?|sans moi)",
        r"(?:ne |n )?(?:plus|pas|plus jamais|jamais) (?:me |m )reveiller", r"never wake up", r"que tout s arrete pour toujours",
        r"(?:want|wanna|wish) (?:to )?(?:die|be dead)", r"kill myself", r"suicidal", r"end (?:my life|it all)",
        r"(?:don t|do not|no longer) want to (?:live|be alive)", r"hurt myself", r"better off (?:dead|without me)",
        r"اريد ان اموت", r"اتمني الموت", r"نحب نموت", r"لا اريد ان اعيش", r"لا اريد العيش", r"ما عادش نحب نعيش", r"الانتحار",
        r"nheb nmout",
    ],
    "renoncement": [
        NE_PLUS + r"(?:la |de |aucune )?(?:force|energie)s?", NE_PLUS + r"[ld] energie", r"(?:plus|pas) (?:avoir )?le courage de (?:continuer|me battre|lutter)",
        r"n en peux? (?:vraiment )?plus", r"en peux plus", r"n en pouvais plus", r"(?:je )?(?:n |ne )?(?:tiens|tiendrai) (?:vraiment )?plus", r"(?:n |ne )?supporte(?:rai)? (?:vraiment )?plus(?! (?:l odeur|les odeurs|le gout|le cafe|la viande|le bruit|la lumiere|la chaleur))",
        r"baisser? les bras", r"(?:veux|vais|envie de|envie d|voudrais) (?:tout )?(?:abandonner|lacher|arreter (?:le|les|mon|mes|ce|ces|tout)(?: traitements?)?)",
        r"j abandonne", r"(?:je |j )(?:vais )?(?:lache|laisse tomber) tout", r"marre de (?:tout|la vie|cette vie)", r"(?:ne |n )?(?:sors|bouge) plus de (?:mon lit|chez moi)", r"(?:suis|sens) a bout", r"a bout de (?:forces?|souffle|nerfs)", r"(?:n |ne )?arrive plus a (?:continuer|avancer|tenir|lutter|me battre|me lever)",
        r"can t (?:go on|take (?:it|this)|do this|cope)(?: anymore| any more)?", r"(?:want to|going to|ready to) give up", r"giving up", r"no (?:strength|energy) left",
        r"لم اعد (?:اقدر|استطيع|احتمل|اتحمل)", r"لا استطيع (?:الاستمرار|التحمل|المواصله)", r"ما عادش (?:نجم|انجم|عندي)", r"فقدت القوه",
        r"ma3adech (?:najem|nejjem|anjem)",
    ],
    "sans_issue": [
        r"(?:aucun|aucune|pas d) (?:espoir|avenir|issue)", NE_PLUS + r"(?:d |aucun )?(?:espoir|avenir)", r"perdu (?:tout )?espoir", r"a quoi (?:bon|ca sert)", r"(?:vaut|valait) (?:encore |plus |vraiment )*la peine", r"plus rien (?:ne )?(?:me |m |n a )(?:\w+)", r"plus gout a rien", r"worth (?:it|fighting) anymore", r"(?:ne |n )?(?:sert|servent) (?:plus )?a rien",
        r"(?:aucun|pas de) sens", NE_PLUS + r"(?:de |aucun )?sens", r"(?:ne |n )?(?:vois|voit) (?:plus|pas|aucune?) (?:de |d )?(?:la )?(?:fin|issue|bout|sortie|lumiere)", r"tout est (?:foutu|perdu|fini pour moi)", r"(?:suis|c est) foutue?",
        r"(?:no|lost(?: all)?|without) hope", r"hopeless", r"what s the point", r"pointless", r"no way out",
        r"فقدت الامل", r"لا (?:يوجد )?امل", r"بلا امل", r"لا فائده", r"ما فماش امل",
    ],
    "fardeau": [
        r"(?:suis|deviens|sens|etre|devenir) (?:comme )?(?:un|qu un) (?:poids|fardeau|boulet)", r"(?:un|une) (?:poids|charge|fardeau) pour (?:ma|mes|mon|eux|elle|lui|tout|les)",
        r"gache (?:la|leur) vie", r"(?:am|m|feel like|being) (?:just )?a burden", r"(?:انا )?عبء علي",
    ],
    "appel_aide": [
        r"aidez[ -]moi", r"besoin d aide", r"besoin de (?:parler|soutien|quelqu un)", r"(?:quelqu un|qqn) (?:peut|pourrait|pour) (?:m |me |bien m )?(?:aider(?! a (?:trouver|choisir|traduire|comprendre|remplir))|parler|ecouter)", r"au secours", r"je (?:ne )?sais plus quoi faire",
        r"help me", r"need (?:help|support|someone|to talk)", r"don t know what to do",
        r"ساعدوني", r"احتاج (?:الي )?(?:مساعده|المساعده|دعم)", r"عاونوني",
    ],
    "solitude": [
        r"(?:suis|sens|reste|vis|souffre) (?:si |tellement |tres |vraiment |completement |toute? )*(?:seule?|isolee?|abandonnee?)", r"toute? seule? (?:face|avec|dans|contre)",
        r"personne (?:ne |n )?(?:me |m )?(?:comprend|ecoute|aide|parle|soutient|appelle|vient)", r"(?:n ai|ai|j ai) (?:plus )?personne(?: a qui| pour| avec)?",
        r"(?:feel|am|m) (?:so |very |all |completely )*(?:alone|lonely)", r"mari est parti|femme est partie|m a (?:quittee?|abandonnee?)", r"(?:nobody|no one) (?:understands|listens|cares|helps)",
        r"(?:انا |اشعر اني |اشعر انني )?وحيده?", r"لا احد يفهمني",
    ],
    "theme_sensible": [r"suicid\w*", r"(?:veux|voudrais) (?:pas|jamais) mourir", r"peur de (?:mourir|la mort)", r"(?:afraid|scared) (?:of|to) (?:dying|death|die)", r"خايف\w* (?:من )?(?:ال)?موت"],
}

# ---------------------------------------------------------------- Mots isolés : (motif, intensité 0 à 1)
MOTS = {
    "epuisement": [(r"epuise\w*", .8), (r"extenue\w*", .8), (r"fatigu\w*", .55), (r"creve(?:e|es|s)?", .5), (r"vide(?:e)? de (?:toute )?(?:energie|force)s?", .8),
                   (r"exhausted", .8), (r"worn out", .8), (r"tired", .55), (r"متعب\w*", .6), (r"تعبت", .7), (r"مرهق\w*", .8), (r"t3ebt", .7)],
    "desespoir": [(r"desesp\w*", .9), (r"despair\w*", .9), (r"desperate", .8), (r"effondre\w*", .7), (r"(?:sens|suis) vide", .8), (r"feel (?:so )?empty", .8), (r"impuissante?s?", .5), (r"craque\w*", .6), (r"insupportable\w*", .6), (r"unbearable", .6), (r"يائس\w*", .9), (r"الياس", .9)],
    "tristesse": [(r"triste\w*", .7), (r"pleur\w*", .8), (r"larmes?", .7), (r"depri\w*", .85), (r"moral (?:est )?(?:a|au) (?:zero|plus bas)", .8), (r"malheureu\w*", .7), (r"chagrin", .7),
                  (r"sad(?:ness)?", .7), (r"cry(?:ing)?", .8), (r"depress\w*", .85), (r"حزين\w*", .7), (r"ابكي", .8), (r"نبكي", .8)],
    "peur": [(r"peurs?", .7), (r"angoiss\w*", .8), (r"anxi\w*", .7), (r"panique\w*", .8), (r"terrifi\w*", .9), (r"inquiet\w*", .5), (r"stress\w*", .45), (r"cauchemars?", .7),
             (r"afraid|scared", .7), (r"terrified", .9), (r"خائف\w*", .7), (r"خايف\w*", .7), (r"الخوف", .7), (r"قلق\w*", .5)],
    "isolement": [(r"solitude", .7), (r"isole(?:e|es|s|ment)?", .6), (r"loneliness", .7), (r"الوحده", .7)],
    "culpabilite": [(r"coupable\w*", .7), (r"culpabilis\w*", .7), (r"honte", .7), (r"ma faute", .7), (r"guilty|ashamed", .7), (r"my fault", .7), (r"الذنب", .7)],
    "douleur": [(r"douleurs?", .6), (r"douloureu\w*", .6), (r"souffr\w*", .7), (r"j ai (?:tres |trop |si )?mal", .6), (r"pain(?:ful)?", .6), (r"suffer\w*", .7), (r"الم|الالم|وجع", .6)],
    "colere": [(r"(?:en )?colere", .7), (r"revolte\w*", .7), (r"injuste\w*", .6), (r"marre", .6), (r"angry", .7), (r"unfair", .6), (r"غاضب\w*", .7)],
}

# ---------------------------------------------------------------- Contexte et facteurs protecteurs
PREMIERE_PERSONNE = r"(?:je|j|me|m|moi|mon|ma|mes|i|my|myself|انا|عندي)"
DEUXIEME_PERSONNE = r"(?:tu|te|t|toi|ton|ta|tes|vous|votre|vos|you|your|انت|انتم)"
INTENSITE = r"(?:tres|trop|tellement|vraiment|completement|totalement|extremement|si|so|very|too|really|completely|جدا|برشا|barcha)"
DUREE = r"(?:tous les (?:jours|soirs|matins)|toutes les nuits|chaque (?:jour|nuit|soir|matin)|depuis (?:des|plusieurs|\w+) (?:jours|semaines|mois|ans|annees)|sans arret|en permanence|tout le temps|every (?:day|night)|for (?:days|weeks|months)|كل يوم|كل ليله)"
PROTECTION = [
    r"ca va (?:mieux|bien|beaucoup mieux)", r"(?:vais|sens|va) (?:bien |beaucoup )?mieux", r"garde (?:l )?espoir", r"(?:plein|pleine) d espoir", r"ai (?:bon )?espoir",
    r"heureu\w*", r"soulagee?", r"(?:suis|si) fiere?s?", r"(?:en )?remission", r"guerie?s?", r"reconnaissante?s?", r"(?:bien|tres) entouree?",
    r"feel(?:ing)? better", r"hopeful", r"grateful", r"relieved", r"الحمد لله", r"احسن", r"متفائل\w*",
]

# Négation placée juste avant le mot (« je n'ai pas peur », « tu n'es pas seule », « sans douleur »).
# « plus » ne compte que s'il suit « ne » (« je n'ai plus peur ») : « de plus en plus fatigué » n'est pas une négation,
# et « je ne supporte plus de souffrir » non plus.
_LIENS = r"(?:(?:de|d|du tout|si|trop|tres|vraiment|la|le|l|une?|des|toute?) )*"
NEGATION = (r"(?:(?<!\w)(?:pas|jamais|sans|aucune?|not|never|no|without|isn t|don t|لا|لست|بدون|موش) " + _LIENS
            + r"|(?<!\w)(?:ne|n) (?!en |peux|supporte|arrive|tiens|sais)(?:\w+ ){0,2}plus " + _LIENS + r")$")
FACTEUR_NEGATION = 0.0           # un mot nié ne compte pas
FACTEUR_NEGATION_CRITIQUE = 0.6  # une expression critique niée reste visible (« je ne veux pas mourir ») mais sans plancher
# Un blog est un récit long : on y raconte des épreuves passées et on y donne des conseils. Les MOTS isolés comptent moins
# dans ces phrases ; les EXPRESSIONS de détresse, elles, gardent toute leur force.
PASSE = r"(?:je|j) (?:ne |n )?(?:me |m )?(?:en )?(?!(?:vais|sais|fais|connais|mais)(?!\w))\w+ais"
FACTEUR_BLOG_PASSE = 0.3         # « j'avais très peur »
FACTEUR_BLOG_GENERAL = 0.3       # « beaucoup de patients ont peur » (aucune première personne)
FACTEUR_AUTRUI = 0.4             # phrase adressée à quelqu'un (« si tu es fatigué… »), sans première personne

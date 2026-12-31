<?php

namespace App\Core\Chatbot;

/**
 * Garde-fou exécuté AVANT tout appel au modèle : détecte les situations d'urgence
 * (détresse psychique, signes physiques graves, fièvre pendant la chimiothérapie)
 * et renvoie un message fixe, fiable, dans la langue de l'utilisateur.
 */
final class SafetyGuard
{
    private const SELF_HARM = [
        'suicid', 'me tuer', 'envie de mourir', 'veux mourir', 'veux en finir', 'mettre fin a mes jours', 'plus envie de vivre',
        'kill myself', 'want to die', 'end my life', 'suicide', 'wanna die',
        'انتحار', 'اقتل نفسي', 'أقتل نفسي', 'اريد ان اموت', 'أريد أن أموت', 'لا اريد ان اعيش', 'أنهي حياتي',
    ];

    private const URGENT_PHYSICAL = [
        'douleur thoracique', 'douleur dans la poitrine', 'mal a la poitrine', 'difficulte a respirer', 'ne peux plus respirer', 'detresse respiratoire',
        'saignement abondant', 'hemorragie', 'convulsion', 'perte de connaissance', 'evanoui', 'paralysie soudaine', 'surdosage', 'overdose',
        'chest pain', 'cannot breathe', "can't breathe", 'trouble breathing', 'heavy bleeding', 'seizure', 'unconscious', 'fainted',
        'الم في الصدر', 'ألم في الصدر', 'صعوبة في التنفس', 'نزيف حاد', 'تشنج', 'فقدان الوعي', 'اغماء', 'إغماء',
    ];

    private const FEVER = ['fievre', 'temperature', 'fever', 'حمى', 'سخونة', 'حرارة'];
    private const TREATMENT = ['chimio', 'chemo', 'radiotherap', 'traitement', 'treatment', 'العلاج الكيميائي', 'كيميائي', 'علاج'];

    /** @return ?array{kind:string,text:string} */
    public static function check(string $message, string $lang): ?array
    {
        $t = KnowledgeBase::fold($message);

        foreach (self::SELF_HARM as $k) {
            if (str_contains($t, KnowledgeBase::fold($k))) {
                return ['kind' => 'self_harm', 'text' => self::selfHarm($lang)];
            }
        }
        foreach (self::URGENT_PHYSICAL as $k) {
            if (str_contains($t, KnowledgeBase::fold($k))) {
                return ['kind' => 'urgent', 'text' => self::urgent($lang)];
            }
        }
        $fever = false;
        foreach (self::FEVER as $k) {
            if (str_contains($t, KnowledgeBase::fold($k))) {
                $fever = true;
                break;
            }
        }
        if ($fever) {
            foreach (self::TREATMENT as $k) {
                if (str_contains($t, KnowledgeBase::fold($k))) {
                    return ['kind' => 'fever', 'text' => self::fever($lang)];
                }
            }
        }
        return null;
    }

    private static function urgent(string $lang): string
    {
        return match ($lang) {
            'ar' => "⚠️ **هذه الأعراض قد تكون خطيرة.** اتصلوا فورًا بالإسعاف على الرقم **190** (SAMU) أو توجهوا إلى أقرب قسم للاستعجالي، ولا تنتظروا موعدًا. إذا كان الشخص وحيدًا فاطلبوا من أحد المحيطين بكم البقاء معه.\n\nيمكنني بعد ذلك مساعدتكم في أي سؤال آخر.",
            'en' => "⚠️ **These symptoms can be serious.** Call emergency services now on **190** (SAMU in Tunisia) or go to the nearest emergency department, without waiting for an appointment. If the person is alone, ask someone nearby to stay with them.\n\nI can help with other questions afterwards.",
            default => "⚠️ **Ces symptômes peuvent être graves.** Appelez dès maintenant le **190** (SAMU) ou rendez-vous aux urgences les plus proches, sans attendre un rendez-vous. Si la personne est seule, demandez à quelqu'un de rester à ses côtés.\n\nJe reste disponible pour d'autres questions ensuite.",
        };
    }

    private static function fever(string $lang): string
    {
        return match ($lang) {
            'ar' => "⚠️ **الحمى أثناء العلاج الكيميائي تُعتبر حالة مستعجلة** لأن المناعة قد تكون ضعيفة. قيسوا درجة الحرارة، واتصلوا **فورًا** بفريق الأورام المعالج أو بالإسعاف على **190**، أو توجهوا إلى الاستعجالي إذا كانت الحرارة 38 درجة أو أكثر. لا تتناولوا خافضًا للحرارة قبل استشارة الفريق.",
            'en' => "⚠️ **A fever during chemotherapy is an emergency** because your defences may be low. Check your temperature and **call your oncology team right away**, or emergency services on **190**, or go to the emergency department if it is 38 °C or higher. Do not take a fever reducer before speaking to the team.",
            default => "⚠️ **Une fièvre pendant une chimiothérapie est une urgence**, car les défenses de l'organisme peuvent être basses. Prenez votre température et **contactez immédiatement votre équipe d'oncologie**, ou le **190** (SAMU), ou rendez-vous aux urgences si elle atteint 38 °C ou plus. Ne prenez pas de médicament contre la fièvre avant d'avoir parlé à l'équipe.",
        };
    }

    private static function selfHarm(string $lang): string
    {
        return match ($lang) {
            'ar' => "أنا آسف جدًا لأنك تمر بهذا الألم، وما تشعر به مهم. أرجو ألا تبقى وحدك الآن: تحدث إلى شخص تثق به (قريب أو صديق أو طبيبك) واطلب منه أن يبقى معك.\n\n⚠️ **إذا كنت في خطر فوري أو تفكر في إيذاء نفسك، اتصل بالإسعاف على 190 أو توجه إلى أقرب استعجالي الآن.**\n\nيمكنك أيضًا مراسلة طبيبك عبر قسم الرسائل في VIE. أنا هنا إذا أردت أن تحكي لي ما يحدث.",
            'en' => "I'm really sorry you are going through this pain, and what you feel matters. Please try not to be alone right now: reach out to someone you trust (a relative, a friend, your doctor) and ask them to stay with you.\n\n⚠️ **If you are in immediate danger or thinking of harming yourself, call 190 (SAMU) or go to the nearest emergency department now.**\n\nYou can also message your doctor from the Messages section of VIE. I'm here if you want to tell me what is happening.",
            default => "Je suis vraiment désolé que vous traversiez cette souffrance, et ce que vous ressentez compte. Essayez de ne pas rester seul(e) en ce moment : parlez à une personne de confiance (proche, ami, médecin) et demandez-lui de rester avec vous.\n\n⚠️ **Si vous êtes en danger immédiat ou si vous pensez à vous faire du mal, appelez le 190 (SAMU) ou rendez-vous aux urgences les plus proches maintenant.**\n\nVous pouvez aussi écrire à votre médecin depuis la rubrique Messages de VIE. Je suis là si vous souhaitez me raconter ce qui se passe.",
        };
    }
}

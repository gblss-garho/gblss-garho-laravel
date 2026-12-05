<?php

namespace App\Support;

/**
 * Best guess of a student's gender from the first name (the usual Sindhi / Urdu names).
 * Returns 'F', 'M' or null when the name is not recognised. A guess can be wrong, so the admin can correct it on Gender Check.
 */
class GenderGuess
{
    private const FEMALE = 'fatima fatema fatimah aisha ayesha aysha ayisha khadija khadeeja khadijah zainab zaynab zeenab maryam mariam marium maria sana sanam sara sarah hina saima samina shazia nazia nasreen nasrin bibi kumari bano banu begum parveen perveen shabana rukhsana rabia rabbia nimra nimrah iqra areeba areeba areej ayat anam aneeqa alina amna amina aminah asma asia afsheen bushra farah farzana fouzia fozia humaira hira huma ifra isha javeria jaweria kainat kanwal kiran laiba lubna madiha mahnoor mahira mahrukh mehwish mehreen minahil misbah momina muqaddas mubashira nadia nargis nida nosheen rida ridha rimsha rubina saba sadia safia sakina samreen saniya shaista sidra sobia tahira tehreem urooj uzma wajiha yasmeen zahra zara zubaida zulekha zunaira bakhtawar ambreen anila aneela kaneez mehak mahek neelam pari rafia razia rehana reshma shabnam shagufta sumaira sumbul sughra zeenat zohra zarina rozina sehrish nazish jannat aliza alishba fiza hajra hawa husna ghazala kinza maham mishal moomal marvi sassi sohni noori eman iman ayeza aiza rameen areesha hoorain hoor sadaf sawera sumayya sumaiya tabassum tooba tuba warda zoya zoha zunaira rukhsar hafsa hafsah halima hanifa sahar mahnoor mahnur qurat maheen mehnaz naila nailah nazneen shumaila shamim saira saeeda rasheeda zaheeda wahida najma munira mussarat musarrat shaheen ruqayya ruqaiya umaima uzma urwa zahida zakia laila leila lailah gulnaz gulshan gulbano kalsoom kulsoom sumera sonia sonya sunita rekha pooja anita geeta radha sita devi bai shahida naseema aleeza seema salma azra nisa maira javera asifa sajda muqdas';

    private const MALE = 'muhammad mohammad mohd md mohammed muhammed ali ahmed ahmad hassan hasan hussain hussein husain abdul abdullah abdur abdulrehman bilal imran irfan usman umar omar hamza zain zayn kamran kashif asif arif nadeem shahid sajid zahid rashid farhan faisal fahad junaid khalid waseem waqas saif sohail suhail shoaib saad saeed salman sameer tariq yasir yousuf yusuf ibrahim ismail ishaq hamid majid naveed noman owais rizwan shan shehzad adnan anas ayaan daniyal danish ehsan fahim ghulam habib haider haris harris hashim ikram jawad kabir mansoor mehran mubarak mukhtiar mushtaq qasim raza rehman sadiq shafique sikandar wahid zubair zeeshan zulfiqar allah bux bakhsh hussain ameer amir akbar asghar azhar babar basit hammad hayat jameel javed kareem mazhar moin mudassir munir murtaza nasir nawaz parvez pervez qadir ramzan rafique riaz sabir sarfraz shabbir shakeel sharif sultan talha tahir toufiq waheed wasim younus zaheer zahoor ziaullah deen din lal kumar ram';

    private static ?array $f = null;

    private static ?array $m = null;

    private static function words(string $name): array
    {
        $name = mb_strtolower(trim($name));
        $name = preg_replace('/[^a-z\s\-]+/u', ' ', str_replace(['-', '_'], ' ', $name));

        return array_values(array_filter(preg_split('/\s+/', (string) $name)));
    }

    public static function guess(?string $name): ?string
    {
        self::$f ??= array_flip(explode(' ', self::FEMALE));
        self::$m ??= array_flip(explode(' ', self::MALE));
        $w = self::words((string) $name);
        if (! $w) {
            return null;
        }
        $first = $w[0];
        // Allah-names such as Sanaullah / Rehmatullah / Shamsuddin are boys' names
        $maleEnd = fn ($t) => (bool) preg_match('/(ullah|uddin|ulhaq|ulrehman|urrehman)$/', $t);
        if (isset(self::$m[$first]) || $maleEnd($first)) {
            return 'M';
        }
        if (isset(self::$f[$first])) {
            return 'F';
        }
        foreach ($w as $t) {
            if (isset(self::$f[$t]) && ! in_array($t, ['bai', 'devi', 'noor'], true)) {
                return 'F';
            }
        }
        foreach ($w as $t) {
            if (isset(self::$m[$t]) || $maleEnd($t)) {
                return 'M';
            }
        }
        if (in_array('bai', $w, true) || in_array('devi', $w, true)) {
            return 'F';
        }

        return null;
    }

    /** Fill the gender of students who have none yet, but only where the guess is confident. */
    public static function fill($students): void
    {
        foreach ($students as $s) {
            if (! $s->gender && ($g = self::guess($s->name))) {
                $s->forceFill(['gender' => $g])->saveQuietly();
            }
        }
    }
}

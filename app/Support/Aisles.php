<?php

namespace App\Support;

use App\Models\Product;

/**
 * Where in the shop a thing is found, and a picture for it, worked out from
 * nothing but its name in Greek or English.
 *
 * It is a guess that costs the user no typing. When it is wrong they pick the
 * aisle once and the product remembers it.
 */
class Aisles
{
    public const OTHER = 'other';

    /** Aisle => its own picture, in the order a shop is usually walked. */
    public const ALL = [
        'produce'   => '🍅',
        'bakery'    => '🍞',
        'dairy'     => '🧀',
        'meat'      => '🥩',
        'fish'      => '🐟',
        'frozen'    => '🧊',
        'pantry'    => '🥫',
        'spices'    => '🧂',
        'breakfast' => '🥣',
        'snacks'    => '🍫',
        'drinks'    => '🧃',
        'alcohol'   => '🍷',
        'cleaning'  => '🧽',
        'care'      => '🧴',
        'baby'      => '🍼',
        'pets'      => '🐾',
        'home'      => '💡',
        'other'     => '🛒',
    ];

    /**
     * Aisle => picture => the words that lead to it.
     *
     * Greek words are stems without accents and match the start of a word, so
     * one entry covers every ending. English words match whole, plural
     * included. An entry with a space is matched anywhere and beats the rest.
     */
    private const WORDS = [
        'produce' => [
            '🍅' => 'ντοματ τοματ tomato tomatoes',
            '🥒' => 'αγγουρ κολοκυθ cucumber courgette zucchini',
            '🥔' => 'πατατ potato potatoes',
            '🧅' => 'κρεμμυδ onion',
            '🧄' => 'σκορδ garlic',
            '🥕' => 'καροτ carrot',
            '🫑' => 'πιπερια πιπεριε pepper',
            '🍆' => 'μελιτζαν aubergine eggplant',
            '🥬' => 'μαρουλ λαχαν σπανακ χορτ ροκα σελιν πρασ σαλατα lettuce cabbage spinach rocket leek salad celery',
            '🥦' => 'μπροκολ κουνουπιδ broccoli cauliflower',
            '🍄' => 'μανιταρ mushroom',
            '🌽' => 'καλαμποκ corn',
            '🫛' => 'φασολακ μπαμι peas',
            '🌿' => 'μαιντανο ανηθ δυοσμ βασιλικ parsley dill mint basil',
            '🥑' => 'αβοκαντο avocado',
            '🍋' => 'λεμον λαιμ lemon lime',
            '🍎' => 'μηλο μηλα φρουτ apple fruit',
            '🍐' => 'αχλαδ pear',
            '🍌' => 'μπαναν banana',
            '🍊' => 'πορτοκαλ μανταριν orange mandarin',
            '🍇' => 'σταφυλ grape',
            '🍓' => 'φραουλ μυρτιλ strawberry strawberries blueberry blueberries',
            '🍒' => 'κερασ cherry cherries',
            '🍑' => 'ροδακιν βερικοκ νεκταριν peach apricot nectarine',
            '🍉' => 'καρπουζ watermelon',
            '🍈' => 'πεπον melon',
            '🥝' => 'ακτινιδ kiwi',
            '🍍' => 'ανανα pineapple',
        ],
        'bakery' => [
            '🍞' => 'ψωμ τοστ φρυγανι bread toast',
            '🥖' => 'μπαγκετ baguette',
            '🥐' => 'κρουασαν croissant',
            '🫓' => 'πιτα πιτε τορτιγι κουλουρ pita tortilla',
            '🥧' => 'τυροπιτ σπανακοπιτ pie',
            '🎂' => 'κεικ τουρτ cake',
        ],
        'dairy' => [
            '🥛' => 'γαλα γαλατ κεφιρ κρεμα milk kefir cream',
            '🧀' => 'τυρι τυρια φετα φετας κασερ γκουντ μοτσαρελ παρμεζαν γραβιερ μανουρ ανθοτυρ χαλουμ cheese feta gouda mozzarella parmesan halloumi',
            '🥣' => 'γιαουρτ yogurt yoghurt',
            '🧈' => 'βουτυρ μαργαριν butter margarine',
            '🥚' => 'αυγ αβγ egg',
        ],
        'meat' => [
            '🥩' => 'κρεα κιμα μοσχαρ χοιριν μπριζολ αρνι κατσικ meat beef pork steak mince lamb',
            '🍗' => 'κοτοπ κοτα γαλοπουλ μπουτακι chicken turkey',
            '🥓' => 'μπεικον ζαμπον σαλαμι αλλαντικ παστραμ προσουτ bacon ham salami prosciutto',
            '🌭' => 'λουκανικ sausage',
            '🍔' => 'μπιφτεκ burger',
        ],
        'fish' => [
            '🐟' => 'ψαρ σολομ μπακαλιαρ τσιπουρ λαυρακ σαρδελ γαυρ fish salmon cod',
            '🦐' => 'γαριδ shrimp prawn',
            '🦑' => 'καλαμαρ χταποδ σουπι squid octopus',
        ],
        'frozen' => [
            '🍦' => 'παγωτ|ice cream',
            '🧊' => 'κατεψυγμεν παγακ παγος frozen ice',
            '🍕' => 'πιτσα πιτσε pizza',
        ],
        'pantry' => [
            '🍝' => 'μακαρον ζυμαρικ σπαγγετ πεννε κριθαρακ χυλοπιτ λαζανι pasta spaghetti noodle',
            '🍚' => 'ρυζ rice',
            '🫘' => 'φασολ φακε φακη ρεβιθ γιγαντ αρακ οσπρι bean lentil chickpea',
            '🌾' => 'αλευρ σιμιγδαλ μαγια κορν φλαουρ flour yeast|baking powder',
            '🥫' => 'κονσερβ τονο σαλτσα πελτε πασσατ κετσαπ μαγιονεζ μουσταρδ tuna sauce ketchup mayonnaise mustard passata|χυμος ντοματας',
            '🫒' => 'ελαιολαδ ελιε ελια λαδι ηλιελαι σπορελαι olive oil',
            '🥣' => 'ζωμο κυβο κυβους σουπα soup stock',
            '🍶' => 'ξυδ ξιδ βαλσαμικ vinegar',
            '🍬' => 'ζαχαρ γλυκαντ στεβι sugar sweetener stevia',
        ],
        'spices' => [
            '🧂' => 'αλατ μπαχαρ ριγαν πιπερι παπρικ κανελ κουρκουμ θυμαρ δαφν κυμιν βανιλι salt spice oregano paprika cinnamon turmeric thyme cumin',
        ],
        'breakfast' => [
            '☕' => 'καφε νεσκαφε εσπρεσο espresso coffee nescafe',
            '🍵' => 'τσαι χαμομηλ tea chamomile',
            '🥣' => 'δημητριακ βρωμη μουσλι κορνφλει cereal oat oats muesli granola cornflakes',
            '🍯' => 'μελι honey',
            '🍓' => 'μαρμελαδ jam',
            '🥜' => 'φυστικοβουτυρ ταχιν|peanut butter',
        ],
        'snacks' => [
            '🍫' => 'σοκολατ πραλιν μερεντ νουτελ κακαο chocolate nutella cocoa',
            '🍪' => 'μπισκοτ biscuit cookie',
            '🍟' => 'πατατακ τσιπς γαριδακ chips crisps',
            '🥨' => 'κρακερ κριτσιν σνακ cracker snack pretzel',
            '🥜' => 'φυστικ καρυδ αμυγδαλ φουντουκ κασιους ξηροι nut peanut almond walnut cashew',
            '🍿' => 'ποπ popcorn',
            '🍬' => 'καραμελ τσιχλ ζελε candy gum sweets',
        ],
        'drinks' => [
            '💧' => 'νερο νερα water',
            '🧃' => 'χυμο juice',
            '🥤' => 'κοκα κολα αναψυκτ πορτοκαλαδ λεμοναδ σοδα τονικ cola coke pepsi sprite fanta soda',
        ],
        'alcohol' => [
            '🍺' => 'μπυρ μπιρ beer',
            '🍷' => 'κρασ wine',
            '🥃' => 'ουζο τσιπουρο ουισκ βοτκ τζιν ρουμ whisky whiskey vodka gin rum',
        ],
        'cleaning' => [
            '🧻' => 'χαρτοπετσετ|χαρτι υγειας|χαρτι κουζινας|ρολο κουζινας|toilet paper|kitchen roll|paper towel',
            '🧺' => 'απορρυπαντικ μαλακτικ detergent softener|laundry',
            '🧽' => 'σφουγγαρ σφουγγαρι βετεξ sponge|υγρο πιατων|dish soap|washing up',
            '🧴' => 'χλωρινη χλωριν καθαριστικ αζαξ bleach cleaner',
            '🗑️' => 'σακουλ σκουπιδοσακουλ bag|bin bags',
            '🧹' => 'σκουπα σκουπες broom',
            '📦' => 'αλουμινοχαρτ λαδοκολλ μεμβραν foil',
        ],
        'care' => [
            '🪥' => 'οδοντοκρεμ οδοντοβουρτσ στοματικ toothpaste toothbrush mouthwash',
            '🧴' => 'σαμπουαν αφρολουτρ κοντισιονερ αποσμητικ αντηλιακ shampoo conditioner deodorant sunscreen|shower gel|κρεμα σωματος|κρεμα χεριων|κρεμα προσωπου|body lotion',
            '🧼' => 'σαπουν κρεμοσαπουν soap',
            '🪒' => 'ξυραφ ξυριστικ razor',
            '🩹' => 'χανσαπλαστ γαζε bandage plaster',
            '💊' => 'παυσιπον βιταμιν ντεπον depon vitamin painkiller',
            '🌸' => 'σερβιετ ταμπον μπατονετ βαμβακι tampon cotton',
        ],
        'baby' => [
            '👶' => 'πανες πανα μωρομαντηλ μωρο diaper nappy nappies wipe baby',
        ],
        'pets' => [
            '🐱' => 'γατ γατα γατοτροφ cat litter',
            '🐶' => 'σκυλ σκυλοτροφ dog',
        ],
        'home' => [
            '💡' => 'λαμπ bulb',
            '🔋' => 'μπαταρι battery batteries',
            '🕯️' => 'κερι κερια ρεσω candle',
            '🔥' => 'σπιρτ αναπτηρ καρβουν match lighter charcoal',
        ],
    ];

    /** @var array{phrases: array, words: array}|null */
    private static ?array $compiled = null;

    /** The aisle and picture a name suggests, or null when it says nothing. */
    public static function guess(?string $name): ?array
    {
        $key = Product::nameKey((string) $name);
        if ($key === '') {
            return null;
        }

        ['phrases' => $phrases, 'words' => $words] = self::compiled();

        $best = '';
        foreach ($phrases as $phrase => $hit) {
            if (str_contains($key, $phrase) && strlen($phrase) > strlen($best)) {
                $best = $phrase;
            }
        }
        if ($best !== '') {
            return $phrases[$best];
        }

        // Greek puts the thing first ("χυμός πορτοκάλι"), English puts it last
        // ("orange juice").
        $latin = null;
        foreach (preg_split('/[^\p{L}\p{N}]+/u', $key, -1, PREG_SPLIT_NO_EMPTY) as $token) {
            $isGreek = (bool) preg_match('/\p{Greek}/u', $token);
            $hit = $isGreek ? self::byStem($token, $words) : self::byWord($token, $words);

            if ($hit && $isGreek) {
                return $hit;
            }
            $latin = $hit ?? $latin;
        }

        return $latin;
    }

    /** What to show for a name, with the aisle someone chose taking priority. */
    public static function describe(?string $name, ?string $chosen = null, ?string $fullName = null): array
    {
        $guess = self::guess($name) ?? self::guess($fullName);
        $aisle = $chosen && isset(self::ALL[$chosen]) ? $chosen : ($guess['aisle'] ?? self::OTHER);

        return [
            'aisle' => $aisle,
            'emoji' => ($guess && $guess['aisle'] === $aisle) ? $guess['emoji'] : self::ALL[$aisle],
        ];
    }

    /** @return list<array{key: string, label: string, emoji: string}> in shop order */
    public static function options(): array
    {
        return array_map(fn (string $key, string $emoji) => [
            'key' => $key, 'label' => __('messages.aisle_' . $key), 'emoji' => $emoji,
        ], array_keys(self::ALL), array_values(self::ALL));
    }

    private static function byStem(string $token, array $words): ?array
    {
        // The longest stem wins, so "πιπεριές" is not taken for "πιπέρι".
        for ($length = mb_strlen($token); $length >= 3; $length--) {
            $stem = mb_substr($token, 0, $length);
            if (isset($words[$stem])) {
                return $words[$stem];
            }
        }

        return null;
    }

    private static function byWord(string $token, array $words): ?array
    {
        return $words[$token]
            ?? (str_ends_with($token, 's') ? $words[substr($token, 0, -1)] ?? null : null)
            ?? (str_ends_with($token, 'es') ? $words[substr($token, 0, -2)] ?? null : null);
    }

    private static function compiled(): array
    {
        if (self::$compiled !== null) {
            return self::$compiled;
        }

        $phrases = $words = [];
        foreach (self::WORDS as $aisle => $pictures) {
            foreach ($pictures as $emoji => $line) {
                $hit = ['aisle' => $aisle, 'emoji' => $emoji];
                // Words first, then any phrases, split by a bar.
                foreach (explode('|', $line) as $i => $part) {
                    if ($i === 0) {
                        foreach (explode(' ', $part) as $word) {
                            $words[$word] = $hit;
                        }
                    } else {
                        $phrases[$part] = $hit;
                    }
                }
            }
        }

        return self::$compiled = compact('phrases', 'words');
    }
}

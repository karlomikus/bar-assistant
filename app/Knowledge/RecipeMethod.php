<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Kami\Cocktail\Models\Cocktail;

/** Extract operations from the instructions first, then consult the broad method label. */
final readonly class RecipeMethod
{
    public string $text;
    public string $garnish;
    public string $method;
    public bool $dry;
    public bool $reverse;
    public bool $wet;
    public bool $muddle;
    public bool $double;
    public bool $strain;
    public bool $chill;
    public bool $rim;
    public bool $express;
    public bool $freshIce;
    public bool $hasIce;
    public bool $froth;
    public bool $special;
    public bool $separatePrep;
    public bool $heated;
    public bool $insufficient;

    public function __construct(Cocktail $recipe)
    {
        $text = str_replace("\u{00a0}", ' ', mb_strtolower(html_entity_decode($recipe->instructions, ENT_QUOTES | ENT_HTML5)));
        // Negated directions must not collapse a gradient (e.g. Tequila Sunrise).
        $text = preg_replace('/\b(?:do not|don[’\x27]t) stir\b|(?:不要|无需|切勿|不必)搅拌/u', '', $text);
        // A note on an alternative method must not add a second procedure.
        $parts = preg_split('/\n\s*(?:\d+\.\s*)?(?:#{2,}|[a-z ]+syrup(?:combine|heat|if|wash)|pickled spring onionsthoroughly|foam creamcombine)/u', $text, 2);
        $this->text = trim(preg_split('/\n\s*(?:[*]*(?:note|variations?)[:：]|or, if using|alternative method|\*?historically|另(?:一种|一)做法)/u', $parts[0], 2)[0]);
        $garnish = trim(mb_strtolower($recipe->garnish ?? ''));
        $this->garnish = in_array($garnish, ['n/a', 'none', 'no garnish', '-'], true) ? '' : $garnish;
        $label = mb_strtolower($recipe->method?->name ?? '');

        $this->heated = $this->has('\b(?:boil(?:ing)?|simmer|hot (?:water|coffee|chocolate|cider|tea)|heat|warm (?:black coffee|water|mug|glass)|pre[- ]?heat(?:ed)?)\b|加热|煮沸|热水|温杯');
        $this->special = $this->heated || count($parts) > 1 || $this->has('\b(?:sous.vid[e]?|barrel|ferment|overnight|hours?|days?|curdle|coffee filter|in the freezer|freeze the|separate the eggs|infus(?:ed|e|ion)|pitcher|batch|refrigerate for|freez(?:e|er) for|clarif\w+|flam(?:e|ed|ing)|ignite|burning|blowtorch|smok(?:e|ing)|carbonate|throw|roll(?:ing)? (?:the (?!rim)|between)|pour back and forth|whip cream|whipped cream|milk.wash|charger|siphon)\b|预处理|澄清|烟熏|浸泡|打发|点燃|过夜', true);

        $this->separatePrep = $this->has('rinse|spritz|atomiz|涮杯|喷雾')
            || (in_array($recipe->catalog_id, ['mojito', 'bobby-heugels-tequila-sunrise'], true)
                && !in_array('instructions', $recipe->knowledge_overrides['source_edits'] ?? [], true));
        $this->reverse = $this->has('reverse[- ]dry|反向干摇|(?:remov(?:e|ing)|discard|strain) (?:the )?ice[^;]{0,72}shak|back in(?:to)? the shaker.{0,35}shak\w* without ice');
        $this->dry = $this->reverse || $this->has('dry[- ]?shak|shaker with no ice|shak(?:e|ing)\b[^.。;\n]{0,66}without (?:any )?ice|干摇|无冰摇');
        $this->double = $this->has('(?:fine(?:ly)?|double)[- ](?:mesh )?strain|through (?:a )?fine[- ]?mesh|双重过滤|细滤');
        $this->muddle = $this->has('\bmuddl(?!er)|(?:use|with) (?:a )?muddler (?:to |in )|(?:crush|press|bruise) (?:the )?(?:mint|limes?|sugar|cucumb|basil|ginger)|捣压|捣碎');
        $this->method = $this->method($label);
        $this->wet = $this->method === 'shake' && (!$this->dry || $this->reverse || $this->has('\badd (?:[a-z ]{1,18} )?ice\b|\b(?:fill (?:the shaker )?|shak\w*[^\n.]{0,40})\bwith (?:cracked |crushed )?ice\b|shak\w* again|again with ice|加冰|湿摇'));
        $this->hasIce = $this->wet || $this->has('\bice\b(?![- ]cream)|(?<!sugar )\b(?:cubes?|on the rocks|over (?:a |the )?(?:(?:large|big) )?rocks?|pebble ice)\b|冰块|冰球|碎冰|加冰|冰镇')
            && !$this->has('\bwithout ice\b|no ice|不加冰');
        $this->strain = $this->double || $this->has('\bstrain(?:ing|ed)?\b|through (?:a |the )?strainer|过滤|滤入|滤出')
            || $this->wet && $this->has('serve without ice|no ice');
        $this->chill = $this->has('(?:chilled, ice[- ]filled|pre[- ]?chill|(?<!until )(?<!well-)(?<!well )chilled|frosted|frozen|cool(?:ed)?)\b(?![^,.;。\n]{0,28}\b(?:to|into|then|strain|with)\b[^,.;。\n]{0,15}\b(?:glass|flute|coupe|cup|nick)\b)[^,.;。\n]{0,35}\b(?:glass(?:es)?|mug|cup|flute|coupe|goblet|tumbler|nick|collins|highball|snifter)\b|(?:chill|freeze|cool) (?:the |a |an )?(?:serving )?(?:glass|coupe|flute)|冰镇[^\n，。]{0,8}杯|预冷|冷却杯');
        $this->rim = $this->has('\brim(?:med|ming)?\b[^.;\n]{0,50}\b(?:sugar|sal[ty]|taj[ií]n|chili|spice|powder|dust|seasoning)|(?:sugar|salt|chili|spice|powder|dust|taj[ií]n)[^.;\n]{0,40}\brim(?:med)?\b|(?:salt|sugar) the rim|(?:盐|糖)边|杯口.{0,8}(?:盐|糖)', true);
        $this->express = !$this->has('smack a mint|muddle it to express') && $this->has('express(?:ed|ing)? (?!an? espresso|all the liquid|the juice|liquid)|(?:twist|squeeze|spray)[^.;\n]{0,40}(?:oils?|peel|zest)|(?:peel|twist)[^.;\n]{0,18}over the drink|挤压.{0,5}(?:果皮|油)|释放精油', true);
        $this->freshIce = $this->has('(?:strain|pour|serve|dump)(?![^.;\n]{0,75}(?:mixing (?:glass|tin)|shaker|blender))[^.;\n]{0,110}(?:\b(?:fresh|cracked|crushed|pebble|large(?:-format)?|big|clear|new|light) (?:ice|cube|rock|block)|\bblock (?:of )?ice|\bover (?:the |a |an )?(?:ice|cube|rock|block)\b|ice[- ]filled|(?:filled|packed) with ice|\bwith (?:a[n]? )?ice|(?:single |large |big )?(?:ice )?cube|large rock)|(?:fill|pack) (?![^.;\n]{0,20}mixing)[^.;\n]{0,28}glass with (?:crushed |fresh )?ice|(?:装有|加好|盛满).{0,6}冰');
        $this->froth = $this->dry || $this->has('\b(?:foam|froth|frothy|foamy|emulsify)\b|泡沫|乳化')
            || $recipe->ingredients->contains(static fn ($line) => in_array($line->ingredient->catalog_id, ['egg', 'egg-white', 'aquafaba'], true));
        $this->insufficient = mb_strlen($this->text) < ($this->has('\p{Han}') ? 8 : 21) || $recipe->ingredients->isEmpty()
            || ($this->has('^(\d+\.\s*)?strain into (a )?\w+\.?$') && !$this->has('\b(?:mix|stir|shake|blend)\b'));
    }

    public function has(string $pattern, bool $includeGarnish = false): bool
    {
        $haystack = $includeGarnish ? $this->text . "\n" . $this->garnish : $this->text;

        return preg_match('~' . $pattern . '~u', $haystack) === 1;
    }

    private function method(string $label): string
    {
        if ($this->heated && $this->has('\b(?:pot|saucepan)\b|锅')) {
            return 'build';
        }
        if ($this->has('layer (?:the ingredients|in (?:a )?chilled glass)|naturally layer themselves|逐层(?:倒入|加入)|依次分层')) {
            return 'layer';
        }
        if ($this->has('(?:add|pour|combine|build)[^.。\n]{0,65}(?:directly into|to a highball glass)|do not shake|top with tonic water|cap the bottle securely|在杯中直调')
            && !$this->has('\bshake (?:well|until|with|vigorously)|\bblend (?:with|for|until)')) {
            return 'build';
        }
        if ($this->has('\b(?:flash[- ]?)?blend(?:er)?\b|搅打') && !$this->has('immersion blender|chili-lime blend|stir gently to blend|dry[- ]?shake')) {
            return 'blend';
        }
        if (!$this->heated && ($this->dry || $this->has('(?<!not )\bshake\b(?! in \d)|\bshaking\b|whip with (?:pebble|crushed) ice|摇和|摇匀|摇荡'))) {
            return 'shake';
        }
        if ($this->has('\bmixing glass\b|(?:stir|throw)[\s\S]{0,110}(?:\bstrain|with ice in a mixing)|through (?:a )?coffee filter|strain the gin-lime mixture|调酒杯|搅拌.{0,20}(?:滤入|滤出)')) {
            return 'stir';
        }
        if ($this->has('(?:build|muddle|stir|swizzle|mix|直调|捣压)') && !$this->has('\bstrain|过滤|滤入')
            || $this->heated || $this->has('\b(?:muddle|build)\b') && $label === 'muddle') {
            return 'build';
        }

        return match ($label) {
            'shake', '摇和' => 'shake',
            'stir', '搅拌' => 'stir',
            'blend', '搅打' => 'blend',
            'layer', '分层' => $this->has('half the rim|foam cream') ? 'build' : 'layer',
            default => 'build',
        };
    }

    /** Return a duration only for a single unambiguous instruction, never pick an endpoint of a range. */
    public function duration(string $action): ?int
    {
        $verb = match ($action) {
            'dryShake' => '(?:dry[- ]?shak(?:e|ing)|shak(?:e|ing)[^.;\n]{0,35}without ice|干摇)',
            'shake' => '(?<!dry )(?<!dry-)(?:\bshake\b(?![^.;\n]{0,45}without ice)|湿摇|摇和)',
            'stir' => '(?:\bstir(?:ring)?\b|搅拌)',
            'blend' => '(?:\bblend\b|搅打)',
            default => null,
        };
        if ($verb === null || !preg_match('~' . $verb . '(?![^.;。\n]{0,60}(?:up to|at least|between))[^.;。\n\d]{0,70}?(?<![\da-z])(\d+|one|two|three|five|ten)\s*(seconds?|secs?|minutes?|mins?|秒|分钟)\b~u', $this->text, $matches)) {
            return null;
        }
        $number = ['one' => 1, 'two' => 2, 'three' => 3, 'five' => 5, 'ten' => 10][$matches[1]] ?? (int) $matches[1];

        return $number * (in_array($matches[2], ['minute', 'minutes', 'min', 'mins', '分钟'], true) ? 60 : 1);
    }
}

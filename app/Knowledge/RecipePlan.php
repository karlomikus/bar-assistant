<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\CocktailIngredient;
use Kami\Cocktail\Models\ValueObjects\UnitValueObject;

/** Compile one bar's live recipe lines into one sequence shared by all clients. */
final class RecipePlan
{
    private const array VESSELS = [
        'glass' => '成品杯', 'shaker' => '摇酒壶', 'mixing' => '调酒杯', 'blender' => '搅拌机', 'jigger' => '量酒器',
    ];

    private const array CRUSHED_TOP = ['queens-park-swizzle', 'coffee-julep', 'basil-julep', 'kiwi-swizzle', 'parisien-mojito', 'st-regis-julep'];

    private const array SPARKLING = [
        'tonic', 'club-soda', 'cola', 'sparkling-wine', 'prosecco', 'champagne', 'ginger-ale', 'beer', 'ginger-beer',
        'root-beer', 'apple-celery-soda', 'grapefruit-soda', 'orange-soda', 'lemon-soda', 'strawberry-soda', 'sanbitter',
    ];

    // These are source ambiguities, not additional measured recipe lines.
    private const array INCOMPLETE_LIST = [
        'sitting-pretty', 'day-o-fashioned', 'tom-macys-gimlet', 'wisconsin-old-fashioned', 'juliet-romeo', 'mint-julep',
        'bee-sting', 'doubleplusgood', 'cynar-flip', 'apples-all-the-way-down', 'absinthe-frappe', 'see-you-on-wednesday',
        'apb-melrose-gin-tonic', 'autumn-leaves', 'bebbo', 'dark-n-stormy', 'enzo', 'eponine-collins', 'gimlet',
        'golden-sbagliato', 'mig-royale', 'mucho-picchu', 'oaxaca-negroni', 'ol-poets-smoke', 'paradise', 'poets-dream',
        'second-serve-2', 'strukani-pelin', 'the-dead-rabbit', 'thunderbird', 'ti-punch', 'tucupi-martini', 'under-the-mistletoe',
    ];

    private const array SOURCE_NOTES = [
        'tequila-spritz' => '原文是 5 至 7 杯的预调批次。先无冰混合四项非气泡原料，冷冻保存。每杯单独加冰与橙片，倒入一份酒液，最后补汤力水。演练把分杯环节合并展示。',
        'barrel-finished-la-louisiane' => '原文先搅匀除水外的原料，桶陈 1 至 5 天后才加水。演练不模拟熟成、装瓶或冷冻保存。',
        'honey-nut-old-fashioned' => '先整批搅匀，装瓶冷冻，按杯倒在大冰块上。演练将整批调制与分杯合并展示。',
        'the-nutty-oaxacan' => '先整批搅拌，按原文装瓶冷冻，出杯时用青核桃利口酒涮杯，加大冰后倒入一份预调酒。演练把整批与单杯合并展示。',
        'eggnog' => '原方使用 12 枚鸡蛋。请选用巴氏杀菌蛋制品。蛋黄与糖、蛋清与盐需分开打发，最后轻柔拌合。演练只做备料与合并，不模拟分蛋和打发。',
        'scotch-and-coconut' => '提前一天将表列椰子水冻成冰块，放在成品杯中。演练按原量模拟一块冰，融化速度和风味变化为近似。',
        'remember-the-maine' => '先用苦艾酒涮预冷的成品杯，弃去多余部分。演练保留表列用量，杯壁残留量未知。',
        'winter-lady' => '啤酒仅在原文中用于另取泡沫作装饰。原料表未给出泡沫用量，演练不计其体积及酒精度。',
        'ward-eight' => '过滤后还需一块冰和少许气泡水。原料表未列气泡水，演练不额外计量。',
        'clarified-new-york-sour' => '先预混酒液，倒在牛奶上，静置 30 分钟后用咖啡滤纸澄清。普通滤冰器不能替代滤纸。演练不模拟凝结和澄清损耗。',
        'sangria' => '用大容器调制。果块拌糖后静置 20 分钟，加入酒与柠檬后冷藏 1 至 4 小时。分杯时才加冰，演练将整壶与分杯合并展示。',
        'charles-dickens-punch' => '按表列 32 液体盎司热水演练热饮版，冷饮是原文另列的选项。只模拟浸香、混合与调味，省略危险的明火环节，请勿尝试点燃酒液。',
        'irish-coffee-2' => '请预先温热耐热杯，倒净温杯水。先用热咖啡化开方糖，再加入威士忌，最后铺上轻打发的奶油。',
        'keoke-coffee' => '请预先温热耐热杯。先加入利口酒、白兰地和糖浆，再倒热咖啡，为奶油层留出空间。',
        'apapacho-cafe' => '前四项在耐热杯中轻搅。只摇冷奶油和冰，热咖啡绝不能放入密闭摇酒壶。',
        'insanely-good-gin-tonic' => '原文用预冷柯林斯杯，演练采用杯具栏的高球杯。正文写青柠甜汁，表列青柠汁，按表计量。',
        'fumata-bianca' => '原文用柯林斯杯，演练沿用杯具栏的高球杯。',
        'risorgimento-ditalia' => '原文用喷雾器把苦艾酒喷在表面，以最后加入近似。喷雾残留量不作估算。',
        'smoky-embrace' => '可选迷迭香仅用于熏杯，演练以在杯内放置香草近似。请勿在操作台上尝试明火。',
        'verte-chaud' => '原文先用水调制热巧克力，原料表仅列成品。演练直接使用调好的热巧克力。',
        'electric-current-fizz' => '表列一枚鸡蛋，分蛋后仅蛋清入壶。蛋黄另杯调味随附，演练只提示装饰，不重复记录鸡蛋。实际制作宜选巴氏杀菌蛋。',
        'porn-star-martini' => '原文先取百香果籽，原料表未单列。香槟预冷后另用烈酒杯随附，演练借空调酒杯盛放，不倒入主杯。',
        'zombie-spritz' => '原料表列桃红葡萄酒，正文为桃红卡瓦起泡酒。演练沿用原表计量并在过滤后补入，禁止放入密闭摇酒壶。',
        'snake-bit-sprout' => '先加大冰块，过滤后再加碎冰，最后补入冷藏苹果酒，勿随其余原料摇和。',
        'scorpion-reef' => '按清单区分可可苦精和芳香苦精。可可苦精随基底混合，芳香苦精与五香粉最后点在表面。原文未给五香粉用量。',
        'koffie-van-brunt' => '仅演练杯中组合。隔水温热基底和单独打发淡奶油按原文另行处理，热液不能放入密闭摇酒壶。',
        'disgruntled-mai-tai' => '原文将开封的安德伯格苦酒瓶倒插进碎冰，演练用最后加入一瓶近似，不把苦酒放入摇酒壶。',
        'lite-treason' => '原文用梅斯卡尔预调奶油，原料表未另列梅斯卡尔。打发与调甜需另做，演练以糖浆和奶油依次加入表现顶层。',
        'champagne-cocktail' => '方糖先用芳香苦精浸润。表列另有一滴柑曼怡，正文未说明其用法，演练在香槟之前加入。',
        'spiced-cranberry-orange-punch' => '香料糖水与蔓越莓须先按说明加热、放凉和冷藏。这里只演练备料与组合，加热时间不作搅拌时长。最后用冰块代替冰环。',

        'mulled-wine' => '用大容器演示整批计量。原文用锅缓慢加热浸香，不煮沸，最后过滤分杯，这些环节不在操作台模拟。原文写朗姆酒，原料表列白兰地，只量取表列白兰地。',
        'mojito' => '原文先加少许苏打水，放冰、倒入朗姆酒后再补满。原料表只有一条补满记录，演练合并到最后一次加入。',
        'paloma' => '原文先倒约 2 液体盎司葡萄柚汽水，再加酒、果汁和盐，最后补入余量。演练合并加入表列 120 毫升汽水，未另加表中缺少的 ¼ 液体盎司葡萄柚汁。',
        'whisky-highball' => '原料表中苏打水写作 120 topup，单位表示补满。请根据杯中余量调整，不将 120 直接当作毫升。',
        'whiskey-smash' => '原文另写捣压柠檬块，原料表未列柠檬用量。演练只按表内原料计量。',
        'wiz-fizz' => '蛋清在原料表中的单位写作“1”，无法据此推算毫升数。请先核对原方。',
    ];

    // Source glass field and the vessel specified in the directions, independently reviewed.
    private const array GLASS_ALTERNATIVES = [
        'aspen-crud' => ['Lowball', '品脱杯或梅森罐'],
        'missionarys-downfall' => ['Hurricane', '白兰地杯'],
        'remember-the-maine' => ['Nick and Nora', '碟形鸡尾酒杯或马天尼杯'],
        'crown-chelsea' => ['Lowball', '双古典杯'],
        'lone-ranger' => ['Highball', '柯林斯杯'],
        'old-salt' => ['Highball', '10 液体盎司柯林斯杯'],
        '20th-century' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'airmail' => ['Cocktail', '香槟笛形杯'],
        'archangel' => ['Wine', '碟形鸡尾酒杯'],
        'bahama-mama' => ['Tiki', '飓风杯'],
        'barracuda' => ['Coupe', '高球杯'],
        'black-manhattan' => ['Cocktail', '碟形鸡尾酒杯'],
        'blinker' => ['Cocktail', '碟形鸡尾酒杯'],
        'bobby-heugels-tequila-sunrise' => ['Lowball', '高球杯'],
        'burning-times' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'campbeltown' => ['Coupe', '尼克与诺拉杯'],
        'casino' => ['Nick and Nora', '古典杯'],
        'ce-soir' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'champs-elysees' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'electro-lit' => ['Hurricane', '高球杯'],
        'fernandito' => ['Highball', '古典杯'],
        'fish-sauce-vesper' => ['Nick and Nora', '鸡尾酒杯'],
        'french-pearl' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'hummingbird' => ['Coupe', '鸡尾酒杯'],
        'im-on-fire' => ['Highball', '古典杯'],
        'juliet-romeo' => ['Cocktail', '碟形鸡尾酒杯'],
        'kahunas-atoll' => ['Tiki', '高球杯'],
        'la-concha' => ['Lowball', '高球杯'],
        'lost-lake' => ['Hurricane', '高球杯'],
        'marigold-mule' => ['Lowball', '高球杯'],
        'metexa' => ['Cocktail', '碟形鸡尾酒杯'],
        'mezcal-mule' => ['Highball', '古典杯'],
        'misis-negroni-sour' => ['Lowball', '碟形鸡尾酒杯'],
        'oak-kin' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'ol-poets-smoke' => ['Lowball', '高球杯'],
        'palmetto-no-2' => ['Lowball', '碟形鸡尾酒杯'],
        'pear-martini' => ['Cocktail', '碟形鸡尾酒杯'],
        'pinky-gonzales' => ['Highball', '古典杯'],
        'planters-punch' => ['Hurricane', '小平底杯或陶杯'],
        'porn-star-martini' => ['Coupe', '鸡尾酒杯'],
        'pousse-cafe' => ['Shot', '香槟笛形杯'],
        'revolver' => ['Cocktail', '碟形鸡尾酒杯'],
        'spindrift' => ['Wine', '大白兰地杯'],
        'sunflower-cocktail-recipe' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'the-coffee-house' => ['Glass mug', '古典杯'],
        'the-mahatma' => ['Cocktail', '碟形鸡尾酒杯'],
        'the-right-hand' => ['Lowball', '碟形鸡尾酒杯'],
        'tom-macys-gimlet' => ['Nick and Nora', '碟形鸡尾酒杯'],
        'turf-club' => ['Cocktail', '碟形鸡尾酒杯'],
        'vitamin-parade' => ['Highball', '菲齐奥杯'],
        'winterized-negroni' => ['Lowball', '碟形鸡尾酒杯'],
    ];

    private const array GLASS_NOTES = [
        'disgruntled-mai-tai' => ['Highball', '原文指定预冷古典杯，杯具栏为高球杯。演练沿用后者。'],
        'flor-de-pina' => ['Lowball', '原文用加新冰的柯林斯杯，杯具栏为古典杯。原方总量较大，请按容量换杯。'],
        'jimmy-dean' => ['Highball', '原文指定柯林斯杯，表列高球杯。演练沿用后者，注意给茶和冰留足空间。'],
        'mango-mule' => ['Julep', '原文用铜马克杯或玻璃马克杯，表列朱利普杯。演练按表列杯型展示。'],
        'second-line-season' => ['Lowball', '原文用葡萄酒杯做半圈糖边，杯具栏为古典杯。演练沿用后者。'],
        'three-dots-and-a-dash' => ['Lowball', '原文用提基杯或白兰地杯，表列古典杯。演练按表列杯型展示。'],
        'whiskey-sour' => ['Lowball', '原文可选考布勒杯盛酒，或用加冰古典杯。演练沿用表列古典杯，加冰可选。'],
        'bloody-mary' => ['Highball', '步骤指定古典杯，简介另写加冰时改用高球杯。演练采用杯具栏的高球杯并连冰倒入。'],
        'americano' => ['Highball', '步骤指定古典杯，演练沿用杯具栏的高球杯。'],
        'boulevardier' => ['Lowball', '步骤写滤入预冷鸡尾酒杯，演练沿用杯具栏的古典杯。'],
        'mai-tai' => ['Lowball', '原文允许双古典杯或高球杯。表列古典杯，连冰倒入前请按容量选择合适杯型。'],
        'caipirinha' => ['Lowball', '原文使用双古典杯，表列古典杯。为捣压青柠和加冰留出足够余量。'],
    ];

    // Ingredient roles where an instruction does not use the canonical ingredient
    // name (for example, a brand of whisky or a topping described by its color).
    private const array FLOATS = [
        'absinthe-old-fashioned' => 'peychauds-bitters',
        'clarified-new-york-sour' => 'red-wine',
        'dark-n-stormy' => 'dark-rum',
        'gram-arita' => 'grand-marnier',
        'harvey-wallbanger' => 'galliano',
        'irish-coffee' => 'cream',
        'irish-coffee-2' => 'cream',
        'keoke-coffee' => 'cream',
        'la-dominicana' => 'cream',
        'medicina-latina' => 'mezcal',
        'mis-mas' => 'red-wine',
        'modern-medicine' => 'islay-scotch-whiskey',
        'navel-duties' => 'espresso',
        'new-fashioned' => 'red-wine',
        'new-york-sour' => 'red-wine',
        'penicillin' => 'islay-scotch-whiskey',
        'puka-punch' => 'demerara-rum',
        'rabbit-szn' => 'sweet-vermouth',
        'slow-comfortable-screw-against-the-wall' => 'galliano',
        'st-john-frizells-irish-coffee' => 'cream',
        'the-doctors-orders' => 'dark-rum',
        'treacle' => 'apple-juice',
        'white-russian' => 'cream',
        'thief-of-hearts' => 'islay-scotch-whiskey',
    ];

    // Assign roles only where the instructions distinguish ingredients by position,
    // brand or preparation. Amounts and units always come from the live recipe.
    private const array ROLES = [
        'alabama-slammer' => ['grenadine-syrup' => 'afterTop'],
        'barrel-finished-la-louisiane' => ['water' => 'afterTop'],
        'the-nutty-oaxacan' => ['walnut-liqueur' => 'late'],
        'clarified-new-york-sour' => ['milk' => 'late'],
        'lone-ranger' => ['rose-wine' => 'late'],
        'jungle-cruise' => ['prosecco' => 'late'],
        'cantaritos' => ['grapefruit-juice' => 'top'],
        'bramble' => ['creme-de-mure' => 'afterTop'],
        'more-supreme' => ['campari' => 'afterTop'],
        'poached-pear' => ['spiced-wine-syrup' => 'afterTop'],
        'wildest-redhead' => ['cherry-heering' => 'afterTop'],
        'risorgimento-ditalia' => ['absinthe' => 'afterStir'],
        'tonic-rickey' => ['angostura-aromatic-bitters' => 'afterStir'],
        'shannon-tebays-paloma' => ['club-soda' => 'base'],
        'smoky-embrace' => ['rosemary' => 'perfume'],
        'ume-paloma' => ['club-soda' => 'lead'],
        'hot-buttered-rum' => ['dark-rum' => 'afterTop'],
        'jungle-spritz' => ['prosecco' => 'main'],
        'pimms-cup' => ['cucumber' => 'afterTop', 'lemon' => 'afterTop', 'strawberry' => 'afterTop'],
        'ti-punch-highball' => ['coconut-water' => 'top'],
        'tonico-di-corte' => ['tonic' => 'lead', 'italicus-rosolio-di-bergamotto' => 'lead'],
        'verte-chaud' => ['hot-chocolate' => 'lead'],
        'irish-coffee' => ['coffee' => 'lead'],
        'keoke-coffee' => ['coffee' => 'afterTop'],
        'charles-dickens-punch' => ['lemon-juice' => 'afterTop', 'water' => 'afterTop'],
        'champagne-cocktail' => ['sugar' => 'lead', 'angostura-aromatic-bitters' => 'lead'],
        'pearl-diver' => ['gardenia-mix' => 'lead'],
        'zombie-spritz' => ['rose-wine' => 'top'],
        'snake-bit-sprout' => ['apple-cider' => 'top'],
        'porn-star-martini' => ['champagne' => 'side'],
        'beuser-angus-special' => ['orange-flower-water' => 'top'],
        'flor-de-pina' => ['pineapple-juice' => 'top', 'coconut-water' => 'top'],
        'jimmy-dean' => ['tea' => 'top'],
        'disgruntled-mai-tai' => ['underberg' => 'top'],
        'lite-treason' => ['simple-syrup' => 'top', 'cream' => 'float'],
        'koffie-van-brunt' => ['cream' => 'float'],
        'scorpion-reef' => ['angostura-aromatic-bitters' => 'afterStir'],
        'queens-park-swizzle' => ['peychauds-bitters' => 'afterStir', 'angostura-aromatic-bitters' => 'afterStir'],
        'skeleton-key' => ['angostura-aromatic-bitters' => 'afterTop'],
        'kir' => ['white-wine' => 'top'],
        'mulled-wine' => ['brandy' => 'afterTop'],
        'moscow-mule' => ['lime-juice' => 'afterTop'],
        'pistachio-martini' => ['pistachio-cream-liqueur' => 'late'],
        'wiz-fizz' => ['cream' => 'late', 'root-beer' => 'base'],
        'femme-fatale' => ['sparkling-wine' => 'base'],
        'bee-sting' => ['peychauds-bitters' => 'top'],
        'spiced-cranberry-orange-punch' => ['cranberry-juice' => 'top', 'orange-juice' => 'top'],
    ];

    private const array RINSES = [
        'remember-the-maine' => 'absinthe',
        '100-year-old-cigar' => 'absinthe', 'rapscallion' => 'pernod', 'sazerac' => 'absinthe',
        'sunflower-cocktail-recipe' => 'absinthe',
    ];

    private const array FIRST = [
        'sangria' => ['orange', 'apple', 'sugar'],
        'breakfast-martini' => ['marmalade', 'lemon-juice'],
        'apapacho-cafe' => ['bourbon-whiskey', 'sweet-vermouth', 'simple-syrup', 'coffee'],
        'canchanchara' => ['lime-juice', 'honey-syrup', 'water'],
        'merry-spritzmas' => ['fig-jam', 'lemon-juice'],
        'the-modern' => ['sugar', 'lemon-juice'],
        'rocket-power' => ['arugula'],
        'old-fashioned' => ['simple-syrup', 'angostura-aromatic-bitters', 'orange-bitters'],
        'mojito' => ['mint', 'sugar', 'lime-juice'],
        'mint-julep' => ['mint', 'simple-syrup'],
        'irish-coffee-2' => ['sugar', 'coffee'],
        'cynar-flip' => ['egg'],
        'bobby-heugels-tequila-sunrise' => ['creme-de-cassis', 'grenadine-syrup'],
        'new-fashioned' => ['sugar', 'grapefruit-bitters', 'cocchi-aperitivo-americano'],
        'juliet-romeo' => ['cucumber', 'salt'],
        'celery-gin-sour' => ['celery', 'lemon-juice', 'simple-syrup'],
        'french-pearl' => ['lime-juice', 'simple-syrup', 'mint'],
        'french-pearl-2' => ['lime-juice', 'simple-syrup', 'mint'],
        'gin-gin-mule' => ['lime-juice', 'simple-syrup', 'mint'],
        'mezcal-mule' => ['cucumber', 'agave-syrup'],
        'queens-park-swizzle' => ['mint', 'simple-syrup', 'lime-juice'],
        'smoke-follows-beauty' => ['cucumber', 'cilantro'],
        'picante-de-la-casa' => ['chilli-pepper'],
        'toby-cecchinis-gin-tonic' => ['gin', 'lime'],
        'whiskey-peach-smash' => ['peach', 'lemon', 'dry-curacao'],
        'wisconsin-old-fashioned' => ['simple-syrup', 'orange', 'cocktail-cherry'],
        'day-o-fashioned' => ['angostura-aromatic-bitters'],
        'bees-knees' => ['honey-syrup', 'lemon-juice', 'orange-juice'],
    ];

    /** @var list<array<string, mixed>> */
    private array $steps = [];

    /** @var list<string> */
    private array $notes = [];

    private readonly RecipeMethod $method;
    private readonly ?string $key;
    private readonly string $vessel;
    private readonly ?int $glassCapacity;

    public function __construct(private readonly Cocktail $recipe, private readonly Catalog $catalog)
    {
        $this->method = new RecipeMethod($recipe);
        $this->glassCapacity = $catalog->read('gear')['glasses'][$recipe->glass?->name]['capacity'] ?? null;
        $this->key = in_array('instructions', $recipe->knowledge_overrides['source_edits'] ?? [], true) ? null : $recipe->catalog_id;
        $this->vessel = in_array($this->key, ['old-salt', 'clarified-new-york-sour'], true) ? 'shaker' : match ($this->method->method) {
            'shake' => 'shaker',
            'stir' => 'mixing',
            'blend' => 'blender',
            default => 'glass',
        };
    }

    /** @return array<string, mixed> */
    public function compile(): array
    {
        $this->assessSupport();
        $manual = $this->recipe->knowledge_overrides['steps'] ?? null;
        $stale = $manual !== null && KnowledgeEdits::stepRows($this->recipe, $manual) === null;
        if ($manual !== null && !$stale) {
            $this->steps = $manual;
        } else {
            $this->assemble();
        }
        if ($stale) {
            $this->notes[] = '原料或用量已改变。已保留旧修订，当前步骤重新根据配方生成，请重新核对后保存。';
        }

        $tools = $this->tools();
        $techniques = $this->techniques();
        $insufficient = $this->method->insufficient && (!$manual || $stale);
        $simulation = $this->recipe->ingredients->isEmpty() ? 'manual' : ($this->notes || $insufficient ? 'assisted' : 'guided');

        return [
            'difficulty_profile' => Difficulty::evaluate($this->recipe, $this->method, $techniques, $tools, $this->steps),
            'techniques' => $techniques,
            'tools' => $tools,
            'simulation' => $simulation,
            'simulation_notes' => array_values(array_unique($this->notes)),
            'steps' => $this->steps,
            'steps_manual' => $manual !== null && !$stale,
            'steps_stale' => $stale,
        ];
    }

    private function assessSupport(): void
    {
        if ($this->method->insufficient) {
            $this->notes[] = '原文较简略，操作顺序为教学推断，请与原配方对照。';
        }
        if ($this->method->special) {
            $this->notes[] = '仅演练配方中的选料、计量与调制环节。加热、浸泡、澄清等特殊工艺应按原说明单独处理。';
        }
        if (!$this->recipe->glass_id) {
            $this->notes[] = '原配方未指定杯型，请按原文和成品体积选杯。';
        }
        if (!$this->recipe->cocktail_method_id) {
            $this->notes[] = '原配方没有指定调制方法，按说明推断操作。缺少稀释系数，不能据此重算酒精度。';
        }
        if ($this->method->has('rinse|spritz|atomiz|\bmist\b|spray|涮杯|喷雾')) {
            $this->notes[] = '涮杯或喷雾只演示加料顺序，残留量和香气无法定量。';
        }
        if ($this->method->has('two tins|\bthrow\b|\broll(?:ing)? (?:the (?!rim)|between)|pour back and forth|swizzl|抛接|滚调')) {
            $this->notes[] = '滚调、抛接或旋搅用移液和搅拌近似演示，请参看原文。';
        }
        $volume = 0.0;
        $ml = new UnitValueObject('ml');
        foreach ($this->recipe->ingredients as $line) {
            if (($caution = $this->sourceCaution($line)) !== null) {
                $this->notes[] = $caution;
            }
            if ($line->amount_max !== null || $line->amount <= 0 || in_array($line->units, ['topup', 'splash', 'part', 'parts', 'float', 'top', '1', 'strong', 'rinse', 'hand-whipped'], true)) {
                $this->notes[] = '补足、比例、区间或不定量保留原标记，操作时按原说明确认用量。';
            }
            if (!$line->optional && $line->getAmount()->units->isConvertable() && $line->ingredient->catalog_id !== 'crushed-ice') {
                $volume += $line->getAmount()->convertTo($ml)->amountMin;
            }
        }
        if ($volume > 500 || ($this->glassCapacity && $volume > $this->glassCapacity)) {
            $this->notes[] = '原料体积较大，请换大杯或按相同比例分份。原始用量保持不变。';
        }
        if ($this->key === 'pousse-cafe') {
            $this->notes[] = '正文只写前五种，原料表另列苦艾酒。演练按原料表保留六项，请先核对。';
        }
        if ($this->key === 'belleville') {
            $this->notes[] = '原料表中甜味美思有两条相同记录。演练逐行保留，实际操作前请核对原文及来源。';
        }
        if ($this->key === 'caribbean-parachute') {
            $this->notes[] = '先把汤力水倒入空杯，再分两次过滤。演练把两次过滤合并，原文要求中途等待泡沫消退。';
        }
        if ($this->key === 'cantaritos') {
            $this->notes[] = '正文要求葡萄柚汽水，原料表却列葡萄柚汁。保留原表计量，请确认饮料类型。';
        }
        if ($this->method->has('flam(?:e|ed|ing)|ignite|light a match|点燃|明火', true)) {
            $this->notes[] = '不模拟明火。装饰步骤只演示放置或挤压果皮。';
        }
        if (in_array($this->key, self::INCOMPLETE_LIST, true)) {
            $this->notes[] = '正文与原料表未完全对应，演练按原表计量。' . ($this->recipe->zh['tip'] ?? '请参照正文核对辅料与装饰。');
        }
        if (isset(self::SOURCE_NOTES[$this->key])) {
            $this->notes[] = self::SOURCE_NOTES[$this->key];
        }
        if (isset(self::GLASS_ALTERNATIVES[$this->key]) && $this->recipe->glass?->name === self::GLASS_ALTERNATIVES[$this->key][0]) {
            [$glass, $alternative] = self::GLASS_ALTERNATIVES[$this->key];
            $label = $this->catalog->read('gear')['glasses'][$glass]['name'];
            $this->notes[] = "步骤中提到{$alternative}，演练采用杯具栏的{$label}。请按分量和加冰情况选杯。";
        }
        if (isset(self::GLASS_NOTES[$this->key]) && $this->recipe->glass?->name === self::GLASS_NOTES[$this->key][0]) {
            $this->notes[] = self::GLASS_NOTES[$this->key][1];
        } elseif (!isset(self::GLASS_ALTERNATIVES[$this->key]) && !in_array($this->key, ['insanely-good-gin-tonic', 'fumata-bianca'], true)) {
            if ($this->recipe->glass?->name === 'Lowball' && $this->method->has('double (?:old[- ]fashioned|rocks) glass|双古典杯')) {
                $this->notes[] = '表列古典杯，原文提到双古典杯。请按酒液和冰的体积留足空间。';
            }
            if ($this->recipe->glass?->name === 'Highball' && $this->method->has('collins(?: or (?:highball|water))? glass|柯林斯杯')) {
                $this->notes[] = '表列高球杯，原文提到柯林斯杯。请按分量选杯，给冰和饮料留出空间。';
            }
        }
    }

    private function assemble(): void
    {
        $method = $this->method;
        if ($method->chill || $this->key === 'countermand') {
            $this->action('chill', 'glass', '先预冷成品杯，调制完成前倒净融水。');
        }
        if ($this->key === 'el-gibson') {
            $this->garnish();
        }
        if ($method->rim) {
            $sugar = $method->has('sugar(?:ed)? (?:on (?:half )?the )?rim|rim[^.;\n]{0,55}sugar|糖边|蘸糖', true);
            $rim = match (true) {
                $method->has('taj[ií]n', true) => 'Tajín 辣椒盐',
                $method->has('cinnamon and sugar', true) => '肉桂糖',
                $sugar => '糖',
                default => '盐',
            };
            $area = $method->has('half (?:the )?(?:salt )?rim|rim half|半圈|半边', true) ? '半圈杯沿' : '杯沿';
            $optional = $method->has('(?:rim|salt|sugar)[^.;\n]{0,25}optional|if using[^.;\n]{0,25}rim|可选.{0,4}杯口', true);
            $this->action('rim', 'glass', "润湿{$area}外侧，按原说明轻蘸{$rim}。", optional: $optional, caution: '避免颗粒掉进酒液。');
        }

        if ($method->method === 'layer') {
            foreach ($this->recipe->ingredients as $i => $line) {
                $this->add($line, 'glass', $i === 0 ? 'pour' : 'layer');
            }
            $this->decorate();
            return;
        }

        if (in_array($this->key, ['second-line-season', 'bloody-caesar'], true)) {
            $this->ice('glass');
            if ($this->key === 'second-line-season') {
                $this->action('garnish', 'glass', '沿杯壁排入 3 至 4 片苹果干。', tool: 'Straight tongs');
            }
        }
        $groups = $this->groupLines();
        foreach ($groups['base'] as $line) {
            $this->add($line, 'glass', 'top');
        }
        foreach ($groups['rinse'] as $line) {
            $this->add($line, 'glass', 'pour', '以少量原料涮杯，按原文处理多余液体。');
        }
        $direct = $this->vessel === 'glass';
        foreach ($groups['perfume'] as $line) {
            $this->add($line, 'glass', 'pour', '仅以香草示意熏杯，不模拟明火。');
        }
        $firstTarget = in_array($this->key, ['bobby-heugels-tequila-sunrise', 'apapacho-cafe'], true) ? 'glass' : $this->vessel;
        foreach ($groups['first'] as $line) {
            $this->add($line, $firstTarget);
        }
        if ($method->muddle && $groups['first']) {
            $description = match ($this->key) {
                'mint-julep' => '轻压薄荷与糖浆。原文中的糖和水在原料表中合为糖浆。',
                'st-regis-julep' => '用吧勺轻压薄荷叶，只需释放香气。',
                'charles-dickens-punch' => '仅取柠檬皮，与糖一起轻压并按说明静置浸香。随后单独量取柠檬汁。',
                'day-o-fashioned' => '按原说明另取橙皮，与苦精一起轻压。表内未列橙皮，不另计量。',
                'sitting-pretty' => '按原说明另取薄荷，与糖浆一起轻压。表内未列薄荷，不另计量。',
                'tom-macys-gimlet' => '将半颗青柠再切成四块，和糖浆一起捣压。表内未列青柠块，不另计量。',
                'wisconsin-old-fashioned' => '按原文捣压橙角、樱桃和糖浆，避免过度挤压橙皮。原文提及的苦精未在清单计量。',
                default => '按原说明轻压果肉、香草或糖，释放风味。',
            };
            $tool = $this->key === 'st-regis-julep' ? 'Bar spoon' : 'Muddler';
            $this->action('muddle', $firstTarget, $description, tool: $tool, caution: '处理香草时只需轻压，避免捣碎后带出苦味。');
        } elseif ($this->key === 'cynar-flip') {
            $this->dryShake();
        } elseif ($this->key === 'rocket-power' && $groups['first']) {
            $this->ice('shaker');
            $this->action('shake', 'shaker', '先将芝麻菜与冰单独摇和，再加入其他原料。', tool: 'Shaker', duration: 10);
        } elseif ($groups['first']) {
            $this->stir($firstTarget, match ($this->key) {
                'apapacho-cafe' => '在耐热杯中把热咖啡和前三项混匀，热液留在杯中，切勿入壶。',
                'irish-coffee-2' => '搅拌热咖啡，让方糖充分溶解。',
                'breakfast-martini' => '在壶底搅拌橙皮果酱和柠檬汁，至果酱溶解。',
                'sangria' => '把带皮橙块、苹果块与糖拌匀，室温静置 20 分钟再加酒。',
                'canchanchara' => '混匀蜂蜜、水与青柠汁，并沿杯底和杯壁抹开。',
                default => '先将容器中的原料混匀，再加入其余原料。',
            });
        }

        $stirThenIce = in_array($this->key, ['sour-strawberry-highball', 'wisconsin-old-fashioned', 'sangria', 'the-nutty-oaxacan', 'honey-nut-old-fashioned'], true);
        $iceAfter = $stirThenIce || in_array($this->key, ['crown-chelsea', 'cantaritos', 'seven-seas-swizzle', 'kiwi-swizzle', 'parisien-mojito', 'day-o-fashioned', 'new-fashioned', 'scorpion-reef', 'queens-park-swizzle', 'apple-pop', 'home-on-the-range', 'ti-punch-highball', 'insanely-good-gin-tonic', 'rainy-day-fund-2', 'fumata-bianca'], true) || $method->has('(?:add|pour|build)[^\n.]{0,100}(?:\.|\n)\s*(?:\d+\.\s*)?(?:add|fill[^.\n]{0,20}with) (?:crushed |cubed |cracked )?ice')
            && !$groups['first'];
        if ($this->key === 'st-regis-julep') {
            $this->ice('glass', portion: ['crushed', 54, '先加入两块敲裂的冰。']);
        } elseif (($direct && !$iceAfter && $method->hasIce && !in_array($this->key, ['spiced-cranberry-orange-punch', 'charles-dickens-punch'], true)) || $this->key === 'bobby-heugels-tequila-sunrise') {
            $this->ice('glass');
        }
        $preIced = !$direct && !$groups['ice'] && !$groups['first'] && (!$method->dry || $method->reverse)
            && $method->has('(?:mixing glass|shaker(?: tin)?|mixing tin) (?:three-quarters |halfway |half-full )?(?:filled |packed )?with (?:cracked |crushed |pebble )?ice\b|ice[- ]filled (?:mixing glass|shaker)|(?:装有|装满)(?:冰|冰块)的(?:摇酒壶|调酒杯)');
        if ($preIced) {
            $this->ice($this->vessel);
        }

        foreach ($groups['main'] as $line) {
            $this->add($line, $this->vessel);
        }
        if (!$direct) {
            $this->mix($groups['ice'], $groups['late'], $groups['receiving'], $preIced || $this->key === 'rocket-power');
        } elseif ($iceAfter) {
            if ($this->key === 'home-on-the-range') {
                $this->stir('glass', '加冰前先将原料搅匀。');
            }
            if ($stirThenIce) {
                $this->stir('glass', match ($this->key) {
                    'wisconsin-old-fashioned' => '加入白兰地或干邑后，先搅拌均匀。',
                    'honey-nut-old-fashioned', 'the-nutty-oaxacan' => '整批搅拌混匀，按原文装瓶冷冻。下一步模拟分杯上桌。',
                    'sangria' => '把酒液和柠檬片搅匀，按原文冷藏 1 至 4 小时，分杯时再加冰。',
                    default => '将龙舌兰酒和提前调好的草莓果醋糖浆稍加搅拌。',
                });
            }
            foreach ($groups['late'] as $line) {
                $this->add($line, 'glass', 'pour', '按原文用青核桃利口酒涮单独的成品杯，演练合并入本批次。');
            }
            $this->ice('glass');
        }

        $twice = in_array($this->key, ['apple-pop', 'ti-punch-highball', 'tonic-rickey'], true);
        $mixBeforeTop = ['michelada', 'spiced-cranberry-orange-punch', 'italicus-spritz', 'jungle-spritz', 'keystone-highball', 't-summer-night'];
        $lastStir = $twice || !$stirThenIce && !in_array($this->key, $mixBeforeTop, true) && $groups['top'] && ($method->has('(?:top|strain|champagne|soda|sparkling|tonic|cola|ginger (?:beer|ale))[^.。\n]{0,80}[.。\n,， ]+\s*(?:\d+\.\s*)?(?:light(?:ly)? |gently |then |and )?stir|轻搅|最后搅拌')
            || $direct && $method->has('\bstir|轻搅|搅拌') && !$method->has('(?:stir|搅拌)[\s\S]{0,100}(?:\btop (?:it |up )?with|\bsplash with|补足|再加)'));
        if ($direct && !$stirThenIce && (!$lastStir || $twice) && $method->has('\bstir|\bswizzle\b(?! glass)|搅拌|搅匀')) {
            $this->stir('glass', $this->key === 'mulled-wine' ? '用大容器演练搅拌溶糖。原文低温加热与香料浸出不在此模拟。' : null);
        }
        if ($this->key === 'gin-tonic') {
            $this->garnish();
        }
        if ($this->key === 'seven-seas-swizzle') {
            $this->ice('glass', portion: ['cube', 27, '旋搅冷却后，补入余下的一半冰。']);
        }
        if ($this->key === 'st-regis-julep') {
            $this->ice('glass', portion: ['crushed', 45, '加入碎冰至半杯，稍作静置，让杯身冷却。']);
        }
        if (in_array($this->key, self::CRUSHED_TOP, true)) {
            $this->ice('glass', portion: ['crushed', 45, '继续用碎冰补满，注意为装饰预留空间。']);
        }
        foreach ($groups['top'] as $line) {
            $caution = in_array($this->key, ['mojito', 'paloma', 'whisky-highball'], true) ? self::SOURCE_NOTES[$this->key] : null;
            $this->add($line, 'glass', 'top', $caution);
        }
        if ($this->key === 'rabbit-szn') {
            $this->ice('glass');
        } elseif ($this->key === 'apb-melrose-gin-tonic') {
            $this->ice('glass', portion: ['crushed', 45, '补入汤力水后，再加小粒冰。']);
        }
        if ($this->key === 'spiced-cranberry-orange-punch') {
            $this->ice('glass');
        }
        foreach ($groups['side'] as $line) {
            $this->add($line, 'mixing', 'pour', '借调酒杯模拟另附的烈酒杯，预冷香槟随主杯单独上桌。');
        }
        foreach ($groups['afterTop'] as $line) {
            $finish = match ($this->key) {
                'mulled-wine', 'barrel-finished-la-louisiane' => self::SOURCE_NOTES[$this->key],
                'alabama-slammer' => '过滤分杯后，每杯点入一振红石榴糖浆，也可按原文改用少量黑刺李金酒。',
                'bramble' => '沿碎冰画圈淋入，不再搅拌。',
                'more-supreme' => '在过滤后沿成品杯壁缓缓倒入。',
                'poached-pear', 'wildest-redhead' => '最后沿冰或杯壁慢淋，让颜色向杯底沉降，不再搅拌。',
                default => null,
            };
            $this->add($line, 'glass', $finish && $this->key !== 'mulled-wine' ? 'pour' : null, $finish);
        }
        if ($this->key === 'eggnog') {
            $this->stir('glass', '将单独打发好的蛋清轻柔拌入蛋奶液，按原文装瓶冷藏。');
        } elseif ($this->key === 'charles-dickens-punch') {
            $this->stir('glass', '加入柠檬汁和热水后再搅匀，按原文调味并分杯。');
        } elseif ($twice) {
            $this->action('stir', 'glass', '补入气泡饮料后轻搅一次。', tool: 'Bar spoon');
        } elseif ($lastStir && ($direct || $groups['top'])) {
            $this->stir('glass', $this->key === 'gin-tonic' ? '只轻搅一次，尽量保留气泡。' : '轻轻搅拌使上下层衔接，尽量保留气泡。');
        }
        foreach ($groups['afterStir'] as $line) {
            $this->add($line, 'glass', 'pour', $this->key === 'risorgimento-ditalia' ? self::SOURCE_NOTES[$this->key] : '搅匀之后在酒面点入，不再搅拌。');
        }
        foreach ($groups['float'] as $line) {
            $this->add($line, 'glass', 'layer', in_array($this->key, ['lite-treason', 'koffie-van-brunt'], true) ? '先按原说明把淡奶油打至浓稠且可流动。' : null);
        }
        $this->decorate();
    }

    /** @return array<string, list<CocktailIngredient>> */
    private function groupLines(): array
    {
        $groups = array_fill_keys(['first', 'lead', 'main', 'top', 'afterTop', 'afterStir', 'float', 'ice', 'rinse', 'late', 'base', 'receiving', 'side', 'perfume'], []);
        foreach ($this->recipe->ingredients as $line) {
            $key = $line->ingredient->catalog_id ?? '';
            $name = mb_strtolower($line->ingredient->name);
            $sparkling = in_array($key, self::SPARKLING, true)
                || ($line->ingredient->zh['vessel'] ?? null) === 'soda'
                || in_array('气泡', $line->ingredient->zh['flavor'] ?? [], true)
                || preg_match('~\b(?:sparkling|carbonated|fizzy)\b|起泡|气泡|含气~iu', $line->note ?? '')
                || preg_match('~\b(?:soda|sparkling|champagne|beer|prosecco|tonic|cola)\b|气泡|汽水|苏打水|汤力水|香槟|起泡酒|啤酒~u', $name);
            $role = self::ROLES[$this->key][$key] ?? match (true) {
                $key === 'crushed-ice' && $this->vessel !== 'glass' => 'ice',
                $this->vessel !== 'glass' && (
                    $this->key === 'white-russian-gus-sip-and-dip' && $key === 'cream'
                    || $this->key === 'scotch-and-coconut' && $key === 'coconut-water'
                    || $sparkling && in_array($this->key, ['caribbean-parachute', 'sitting-pretty', 'toby-cecchinis-gin-tonic'], true)
                ) => 'receiving',
                $this->key === 'bellini' && $sparkling => 'late',
                (self::RINSES[$this->key] ?? null) === $key || $line->units === 'rinse' => 'rinse',
                (self::FLOATS[$this->key] ?? null) === $key || $line->units === 'float' => 'float',
                !isset(self::FLOATS[$this->key]) && $this->method->has('(?:float|漂浮|分层)[^.;\n]{0,18}' . preg_quote($name, '~')) => 'float',
                $sparkling || in_array($line->units, ['topup', 'top'], true) => 'top',
                in_array($key, self::FIRST[$this->key] ?? [], true) => 'first',
                $this->method->muddle && $this->forMuddling($line) => 'first',
                default => 'main',
            };
            $groups[$role][] = $line;
        }

        if (in_array($this->key, ['champagne-cocktail', 'irish-coffee-2'], true)) {
            $group = $this->key === 'champagne-cocktail' ? 'lead' : 'first';
            usort($groups[$group], static fn ($a, $b) => ($b->ingredient->catalog_id === 'sugar') <=> ($a->ingredient->catalog_id === 'sugar'));
        }
        $groups['main'] = [...$groups['lead'], ...$groups['main']];

        if ($this->method->muddle && !$groups['first']) {
            // Some recipes mention fresh fruit in prose but omit it from the list.
            // Show the preparation as a separate operation; never invent a dose.
            $this->notes[] = '请对照正文确认捣压对象，原料表未明确列出会用到的果肉或香草。';
        }
        if ($groups['top'] && ($this->vessel === 'blender' || in_array($this->key, ['212', 'gin-gin-mule', 'mezcal-mule', 'cucumber-gimlet'], true))) {
            $this->notes[] = '为保留气泡，演练把气泡原料留到开壶或搅打结束后加入。请对照原说明。';
        }

        return $groups;
    }

    private function forMuddling(CocktailIngredient $line): bool
    {
        $key = $line->ingredient->catalog_id;
        if (isset(self::FIRST[$this->key])) {
            return in_array($key, self::FIRST[$this->key], true);
        }
        if ($this->method->has('(?:all (?:of )?(?:the )?ingredients|全部原料)[\s\S]{0,75}(?:muddl|捣压)')) {
            return true;
        }
        if (in_array($key, ['mint', 'lemon', 'lime', 'orange', 'ginger', 'cilantro', 'strawberry', 'cucumber', 'basil', 'sage', 'kiwi', 'chilli-pepper', 'sugar', 'grapefruit', 'peach', 'cocktail-cherry', 'grapes', 'blackberries', 'celery'], true)) {
            return true;
        }
        if ($this->method->has('mudd[^\n.]{0,80}(?:syrup|nectar)|(?:syrup|nectar)[^\n.]{0,50}muddl|糖浆.{0,10}捣压')) {
            return str_ends_with($key ?? '', '-syrup');
        }

        return (bool) preg_match('~薄荷|黄瓜|青柠角|柠檬角|姜片|草莓|罗勒|方糖~u', $line->ingredient->name);
    }

    /**
     * @param list<CocktailIngredient> $ice
     * @param list<CocktailIngredient> $late
     * @param list<CocktailIngredient> $receiving
     */
    private function mix(array $ice, array $late, array $receiving, bool $preIced): void
    {
        $method = $this->method;
        $vessel = $this->vessel;
        if ($this->key === 'tequila-spritz') {
            $this->action('dryShake', 'shaker', '用摇酒壶模拟原文 750 毫升瓶，四项基底无冰摇匀。', tool: 'Shaker', caution: '汤力水留到出杯时再加，切勿密闭摇和。');
            $this->ice('glass', portion: ['cube', 27, '按原文装瓶冷冻后分杯。每杯装半杯方冰，这里用一块示意。']);
            $this->garnish();
            $this->transfer('shaker', 'glass', 'transfer', '每杯加入一份冷却后的基底。演练用大容器合并展示 5 至 7 杯的调制量。');
            return;
        }
        if ($this->key === 'old-salt') {
            $this->ice('glass');
            $this->action('transfer', 'glass', '保持摇酒壶敞开，不摇和，将混合液直接倒入装有冰块的杯中。', 'shaker', 'Shaker');
            return;
        }
        if ($this->key === 'clarified-new-york-sour' && $late) {
            $this->stir('shaker', '借用敞开的壶，将波本、柠檬汁和糖浆混匀。不要加冰或摇和。');
            foreach ($late as $milk) {
                $this->add($milk, 'mixing');
            }
            $this->transfer('shaker', 'mixing', 'transfer', '将预混液倒在牛奶上，按原文静置 30 分钟使其凝结。');
            $this->ice('glass', portion: ['block', 65, '上桌前在成品杯中放一块大冰。']);
            $this->action('strain', 'glass', '用咖啡滤纸澄清，必要时用同一张滤纸再滤。将澄清后的酒液倒在冰上。', 'mixing', caution: '这里只演练酒液转移。普通滤冰器不能用于这一步。');
            return;
        }
        if ($vessel === 'shaker' && !in_array($this->key, ['bees-knees', 'the-modern', 'merry-spritzmas'], true) && $method->has('stir[^.;\n]{0,40}(?:dissolve|sugar)|搅拌.{0,6}溶解')) {
            $this->stir('shaker', '先搅匀糖与果汁，再加冰。');
        }
        if ($vessel === 'shaker' && $method->dry && (!$method->reverse || $this->key === 'wiz-fizz') && $this->key !== 'cynar-flip') {
            $this->dryShake();
            foreach ($late as $line) {
                $this->add($line, $vessel);
                $this->dryShake();
            }
            $late = [];
        }
        if ($ice) {
            foreach ($ice as $line) {
                $this->add($line, $vessel, 'ice');
            }
        } elseif (!$preIced && (($vessel === 'shaker' && $method->wet) || ($vessel !== 'shaker' && $method->hasIce))
            && !in_array($this->key, ['clarified-new-york-sour', 'toby-cecchinis-gin-tonic'], true)) {
            $this->ice($vessel, portion: $this->key === 'electric-current-fizz'
                ? ['cube', 8, '先取一小片冰，按原说明摇至融化。此处只近似演示少量用冰。']
                : null);
        }
        $openShaker = in_array($this->key, ['lone-ranger', 'jungle-cruise'], true);
        if (!$openShaker) {
            foreach ($late as $line) {
                $this->add($line, $vessel, $this->key === 'bellini' ? 'top' : null);
            }
        }

        if ($vessel === 'blender') {
            $this->action('blend', $vessel, '合上搅拌机盖，按原配方搅打至目标质地。', tool: 'Blender', duration: $method->duration('blend'));
        } elseif ($vessel === 'mixing' && $this->key !== 'toby-cecchinis-gin-tonic') {
            if ($this->key === 'belleville') {
                $this->action('express', 'mixing', '先把柠檬皮对准调酒杯挤出精油，再放入皮一起搅拌。', tool: 'Y Peeler');
            }
            $this->stir($vessel);
        } elseif ($method->wet) {
            if ($this->key === 'electric-current-fizz') {
                $this->action('shake', $vessel, '先用一小块冰摇至融化，帮助蛋清乳化。', tool: 'Shaker');
                $this->ice('shaker');
            }
            $description = $this->key === 'wiz-fizz' ? '加冰，扣紧摇酒壶，按原文摇和 30 至 40 秒。' : '扣紧摇酒壶，加冰后往复摇和，直到酒液冷却。';
            $this->action('shake', $vessel, $description, tool: 'Shaker', duration: $this->key === 'rocket-power' ? null : $method->duration('shake'), caution: '气泡饮料应留到开壶后再加。');
            if ($openShaker) {
                foreach ($late as $line) {
                    $this->add($line, 'shaker', 'top', $this->key === 'lone-ranger'
                        ? '开壶后才加入起泡桃红葡萄酒，保持敞口，不再摇和。'
                        : '开壶后才加入起泡酒，保持敞口，不再摇和。');
                }
            }
        }
        if ($method->reverse) {
            $this->transfer($vessel, 'mixing', $method->double && $this->key !== 'pistachio-martini' ? 'doubleStrain' : 'strain');
            $this->transfer('mixing', $vessel, 'transfer', '倒掉壶中的冰，把滤出的酒液倒回空壶。');
            $this->dryShake(afterStrain: true);
        }
        $glassIce = ['toby-cecchinis-gin-tonic', 'alchemystique', 'baltimore-southside', 'gin-it', 'smoky-embrace', 'split-decision', 'white-russian-gus-sip-and-dip', 'getaway-car'];
        if ($this->key === 'snake-bit-sprout') {
            $this->ice('glass', portion: ['block', 260, '原文要求成品杯中放四块大冰，请按杯具容量为后续碎冰和苹果酒留出空间。']);
        } elseif (($method->freshIce && !in_array($this->key, ['bobby-heugels-tequila-sunrise', 'disgruntled-mai-tai', 'second-line-season', 'bloody-caesar', 'pearl-diver', 'sitting-pretty', 'cane-tables-royal-hawaiian', 'pinky-gonzales'], true)) || in_array($this->key, $glassIce, true)) {
            $this->ice('glass', $method->has('if served [^.\n]{0,30}on the rocks|if (?:desired|preferred)[^.\n]{0,18}ice'));
        }
        foreach ($receiving as $line) {
            $this->add($line, 'glass', match ($line->ingredient->catalog_id) {
                'cream' => 'pour',
                'coconut-water' => 'ice',
                default => 'top',
            });
        }
        if ($this->key === 'sitting-pretty') {
            $this->ice('glass');
        }
        $transfer = match (true) {
            $this->key === 'pistachio-martini' => 'doubleStrain',
            $method->reverse => $method->has('(?:minute|second)s?\.?\s*(?:\d+\.\s*)?strain') ? 'strain' : 'transfer',
            $method->double => 'doubleStrain',
            $method->strain => 'strain',
            default => 'transfer',
        };
        $description = match ($this->key) {
            'bloody-mary' => '将调酒杯中的酒液和冰倒入高球杯。若按原文不加冰上桌，请选古典杯。',
            'pearl-diver' => '用中目滤网滤入珍珠潜水员杯，轻压滤出的固形物，尽量取出酒液。',
            'toby-cecchinis-gin-tonic' => '将青柠金酒过滤，沿吧勺背缓缓倒在汤力水表面，保持浮层，饮用前再轻轻搅匀。',
            'white-russian-gus-sip-and-dip' => '将调好的基底轻缓倒在杯底的奶泡上。',
            default => null,
        };
        if ($this->key === 'the-mahatma') {
            $this->action('express', 'glass', '将橙皮精油挤入预冷的空杯，弃去果皮，再过滤酒液。', tool: 'Y Peeler');
        }
        $this->transfer($vessel, 'glass', $transfer, $description);
        if ($this->key === 'ward-eight') {
            $this->ice('glass', portion: ['cube', 27, '过滤后加一块冰。原文还要求少许气泡水，未列入原料表。']);
        }
        if ($this->key === 'maria-mole') {
            $this->ice('glass', true, ['block', 65, '仅在选用古典杯时加一块大冰。若用鸡尾酒杯则提前预冷，跳过这一步。']);
        }
        if ($this->key === 'sitting-pretty') {
            $this->stir('glass', '过滤后快速轻搅，尽量保留气泡。');
        }
        if (in_array($this->key, ['pearl-diver', 'disgruntled-mai-tai', 'snake-bit-sprout', 'shannon-tebays-paloma', 'lost-lake', 'cane-tables-royal-hawaiian', 'sno-cone', 'painkiller-na', 'pinky-gonzales', 'hurricane-2'], true)) {
            $this->ice('glass');
        }
    }

    /** @param array{string, int, ?string}|null $portion */
    private function ice(string $target, bool $optional = false, ?array $portion = null): void
    {
        $reserve = (float) $this->recipe->volume_ml + (in_array($this->key, self::CRUSHED_TOP, true) ? 45 : 0);
        [$kind, $ml, $note] = $portion ?? PracticeIce::portion($this->method, $this->key, $target, $this->glassCapacity, $reserve);
        $label = ['cube' => '方冰', 'block' => '大方冰', 'sphere' => '冰球', 'crushed' => '碎冰'][$kind];
        $description = $note ?? '向' . self::VESSELS[$target] . '加入' . $label . '。';
        $this->action('ice', $target, $description, tool: $kind === 'crushed' ? 'Ice scoop' : 'Ice tongs', optional: $optional);
        $this->steps[array_key_last($this->steps)]['ice_kind'] = $kind;
        $this->steps[array_key_last($this->steps)]['ice_ml'] = $ml;
    }

    private function dryShake(bool $afterStrain = false): void
    {
        $duration = match ($this->key) {
            'wiz-fizz' => $afterStrain ? 60 : null,
            'trasatlantico-fizz' => 10,
            default => $this->method->duration('dryShake'),
        };
        $this->action('dryShake', 'shaker', '确认壶内无冰，扣紧后干摇，使酒液充分乳化。', tool: 'Shaker', duration: $duration, optional: $this->method->has('if using an? egg'));
    }

    private function stir(string $vessel, ?string $description = null): void
    {
        $description ??= match ($this->key) {
            'spiced-cranberry-orange-punch' => '先将香料糖水与蔓越莓基底拌匀。按原说明加热并冷却后，再加入其余饮料。',
            'bloody-caesar' => '原文在两只调酒杯间往返滚调，这里以轻柔搅拌近似演练。',
            default => '让吧勺沿杯壁平顺旋转，轻轻搅匀酒液。',
        };
        $this->action('stir', $vessel, $description, tool: 'Bar spoon', duration: $this->method->heated ? null : $this->method->duration('stir'));
    }

    private function sourceCaution(CocktailIngredient $line): ?string
    {
        if ($line->ingredient->catalog_id === null && ($line->ingredient->zh['strength_unverified'] ?? false)) {
            return '导入的原料缺少酒精度，请在原料详情中核对瓶标后补充。';
        }
        if ((float) $line->amount !== 1.0) {
            return null;
        }

        return match (true) {
            $line->ingredient->catalog_id === 'espresso' && $line->units === 'strong'
                => '原表写作 1 strong，未给出咖啡体积。这一份不计入液量和酒精度估算，实作时请按实际萃取量记录。',
            $line->ingredient->catalog_id === 'cream' && $line->units === 'hand-whipped'
                => '原表写作 1 hand-whipped，未给出体积。将淡奶油打至柔软流动，沿勺背加入，实作时按实际用量记录。',
            $line->ingredient->catalog_id === 'egg-white' && $line->units === '1'
                => '原表数量和单位都写作 1，无法可靠换算。请核对原方用量，并选用巴氏杀菌蛋清。',
            $line->ingredient->catalog_id === 'egg-white' && in_array($line->units, ['drop', 'drops'], true)
                => '原表的蛋清用量写作 1 滴，单位存疑。演练保留原标记，不换算为整颗。使用前请核对来源并选用巴氏杀菌蛋清。',
            $line->ingredient->catalog_id === 'egg-white' && $line->units === 'ml'
                => '原表蛋清只写 1 毫升，实际用量请核对来源。宜选用巴氏杀菌蛋清。',
            $line->ingredient->catalog_id === 'crushed-ice' && $line->units === 'ml'
                => '原表碎冰只写 1 毫升，实际用量请核对来源。冰量仅作示意。',
            default => null,
        };
    }

    private function add(CocktailIngredient $line, string $target, ?string $action = null, ?string $caution = null): void
    {
        $amount = $line->getAmount();
        $unit = $amount->units;
        $ml = $unit->isConvertable() ? $amount->convertTo(new UnitValueObject('ml'))->amountMin : null;
        $action ??= $ml !== null && $ml > 0 && $ml <= 60 ? 'measure' : 'pour';
        $name = $line->ingredient->zh['name'] ?? $line->ingredient->name;
        $key = $line->ingredient->catalog_id;
        $unitZh = $this->catalog->read('terms')['units'][$line->units] ?? $line->units;
        $quantity = (string) $line->amount . ($line->amount_max !== null ? '–' . $line->amount_max : '') . ' ' . $unitZh;
        if ($line->amount <= 0 || in_array($line->units, ['topup', 'splash', 'top', 'float', 'rinse'], true)) {
            $quantity = '';
        }
        $phrase = $quantity === '' ? "{$name}（按原说明用量）" : ' ' . $quantity . ' ' . $name;
        $phrase = match ($key . '/' . $line->units) {
            'espresso/strong' => " {$line->amount} 份{$name}（体积未标）",
            'cream/hand-whipped' => " {$line->amount} 份手打{$name}（体积未标）",
            'egg-white/1' => "{$name}（原表数量 {$line->amount}，单位待核）",
            default => $phrase,
        };
        $vessel = self::VESSELS[$target];
        [$description, $tool] = match ($action) {
            'measure' => ["用量酒器量取{$phrase}。", 'Jigger'],
            'top' => [match ($this->key) {
                'gin-tonic' => "将{$phrase}沿吧勺背轻轻注入杯中，尽量保留气泡。",
                'lone-ranger', 'jungle-cruise' => "打开摇酒壶，沿壶壁缓缓加入{$phrase}，不要再盖壶或摇和。",
                default => "沿杯壁缓缓加入{$phrase}。",
            }, 'Bar spoon'],
            'layer' => ["沿吧勺背缓慢注入{$phrase}，保留浮层。", 'Bar spoon'],
            'ice' => $key === 'coconut-water'
                ? ["将{$phrase}提前冻成冰块，放入成品杯。", 'Ice tongs']
                : ["向{$vessel}加入{$phrase}。", 'Ice scoop'],
            default => ["向{$vessel}加入{$phrase}。", $unit->isBarspoon() ? 'Bar spoon' : null],
        };
        $note = match (true) {
            $this->key === 'electric-current-fizz' && $key === 'egg' => '按表记作一枚鸡蛋。蛋清入壶，蛋黄另杯调味。',
            $this->key === 'disgruntled-mai-tai' && $key === 'underberg' => '原文要求将开封的苦酒瓶瓶口朝下插在碎冰中。',
            $this->key === 'jimmy-dean' && $key === 'mint' => '先用手指轻揉薄荷叶。',
            $this->key === 'lite-treason' && $key === 'simple-syrup' => '这是用于预调奶油的可选糖浆。演练以加入酒面近似表示。',
            default => $this->recipe->zh['ingredient_notes'][$key] ?? $line->note,
        };
        $this->action(
            $action,
            $action === 'measure' ? 'jigger' : $target,
            $description,
            tool: $tool,
            optional: (bool) $line->optional,
            caution: $caution ?? $this->sourceCaution($line) ?? $note,
            line: $line,
            alternatives: $action === 'measure' ? ['pour'] : [],
        );
        if ($action === 'measure') {
            $this->action('transfer', $target, "将量好的{$name}倒入{$vessel}。", 'jigger', 'Jigger', optional: (bool) $line->optional);
        }
    }

    private function transfer(string $source, string $target, string $action, ?string $description = null): void
    {
        $to = self::VESSELS[$target];
        $from = self::VESSELS[$source];
        [$verb, $tool] = match ($action) {
            'doubleStrain' => ['同时用滤冰器和细滤网双重过滤', 'Mesh Strainer'],
            'strain' => [$this->method->hasIce && !$this->method->reverse ? '挡住冰块，将酒液过滤' : '将酒液过滤', $source === 'mixing' ? 'Julep Strainer' : 'Hawthorne Strainer'],
            default => ['从' . $from . '倒', null],
        };
        $this->action($action, $target, $description ?? "{$verb}至{$to}。", $source, $tool);
    }

    private function garnish(): void
    {
        $text = $this->recipe->zh['garnish'] ?? $this->recipe->garnish ?? '';
        $description = $text === '' ? '按原配方添加装饰。' : '装饰：' . $text;
        $this->action('garnish', 'glass', $description, tool: 'Straight tongs', optional: $this->method->has('garnish (?:is )?optional|可选装饰', true) || str_contains($this->method->garnish, '(optional)'));
    }

    private function decorate(): void
    {
        if ($this->key === 'martini') {
            $this->action('express', 'glass', '将柠檬皮外侧朝向酒面，轻挤释放精油。也可改用青橄榄装饰。', tool: 'Y Peeler', alternatives: ['garnish']);
            $this->action('finish', 'glass', '核对杯中原料与配方，展示成品。');
            return;
        }
        $oilOnly = in_array($this->key, [
            'ce-soir', 'countermand', 'french-martini', 'grand-armys-amaretto-sour', 'hell-or-high-water', 'obituary',
            'on-the-avenue', 'pousse-cafe', 'step-into-liquid', 'valkyrie', 'white-mezcal-negroni', 'yellow',
        ], true) && !in_array('garnish', $this->recipe->knowledge_overrides['source_edits'] ?? [], true);
        if ($oilOnly) {
            $this->action('express', 'glass', '将果皮外侧朝向酒面挤油，不把果皮留在杯中。' . ($this->recipe->zh['garnish'] ?? ''), tool: 'Y Peeler');
        } elseif ($this->method->express && !in_array($this->key, ['the-mahatma', 'belleville'], true)) {
            $this->action('express', 'glass', '将柑橘皮外侧朝向酒面，轻挤释放精油。', tool: 'Y Peeler');
        }
        $garnish = match ($this->key) {
            'second-line-season' => '在酒面刨少许肉豆蔻。',
            'ginger-baker' => '静置 10 秒，待泡沫稳定后在表面刨上姜饼屑或肉豆蔻。',
            'scorpion-reef' => '在酒面撒少许五香粉。',
            'bloody-caesar' => '插入芹菜梗、黄瓜条和青柠角。',
            'electric-current-fizz' => '将预留的调味蛋黄装入烈酒杯，随主杯一同呈上。',
            'michelada' => '将青柠角挤汁后放入杯中。',
            default => null,
        };
        if ($garnish) {
            $this->action('garnish', 'glass', $garnish, tool: 'Straight tongs');
        } elseif (!$oilOnly && !in_array($this->key, ['gin-tonic', 'el-gibson', 'tequila-spritz'], true) && ($this->method->garnish !== '' || $this->method->has('\bgarnish with|装饰'))) {
            if (!$this->method->rim || !preg_match('~^(?:half )?(?:salt|sugar) rim(?: \(optional\))?\.?$~u', $this->method->garnish)) {
                $this->garnish();
            }
        }
        $this->action('finish', 'glass', '核对杯中原料与配方，展示成品。');
    }

    /** @param list<string> $alternatives */
    private function action(
        string $action,
        string $target,
        string $description,
        ?string $source = null,
        ?string $tool = null,
        ?int $duration = null,
        bool $optional = false,
        ?string $caution = null,
        ?CocktailIngredient $line = null,
        array $alternatives = [],
    ): void {
        $this->steps[] = [
            'step' => count($this->steps) + 1,
            'action' => $action,
            'ingredient_id' => $line?->ingredient_id,
            'amount' => $line?->amount,
            'amount_max' => $line?->amount_max,
            'units' => $line?->units,
            'source' => $source,
            'target' => $target,
            'tool' => $tool,
            'duration' => $duration,
            'description_zh' => $description,
            'caution' => $caution,
            'optional' => $optional,
            'alternatives' => $alternatives,
        ];
    }

    /** @return list<string> */
    private function tools(): array
    {
        $tools = $this->recipe->utensils->pluck('name')->all();
        foreach ($this->steps as $step) {
            if ($step['tool']) {
                $tools[] = $step['tool'];
            }
            if ($step['target'] === 'mixing') {
                $tools[] = 'Mixing glass';
            }
            if ($step['action'] === 'doubleStrain') {
                $tools[] = $step['source'] === 'mixing' ? 'Julep Strainer' : 'Hawthorne Strainer';
            }
        }

        return array_values(array_unique($tools));
    }

    /** @return list<string> */
    private function techniques(): array
    {
        $techniques = array_intersect(['mixing', 'shaker', 'blender'], array_column($this->steps, 'target')) ? [] : ['build'];
        foreach ($this->steps as $step) {
            if (!in_array($step['action'], ['pour', 'transfer', 'finish'], true)) {
                $techniques[] = $step['action'];
            }
        }
        if (in_array('doubleStrain', $techniques, true)) {
            $techniques[] = 'strain';
        }
        if (in_array('dryShake', $techniques, true) && in_array('shake', $techniques, true)
            && array_search('dryShake', $techniques, true) > array_search('shake', $techniques, true)) {
            $techniques[] = 'reverseDryShake';
        }
        if ($this->key === 'winter-lady' || $this->method->froth || (in_array('shake', $techniques, true)
            && $this->recipe->ingredients->contains('ingredient.catalog_id', 'espresso'))) {
            $techniques[] = 'foam';
        }
        if ($this->key === 'white-russian-gus-sip-and-dip' || $this->key === 'toby-cecchinis-gin-tonic') {
            $techniques[] = 'layer';
        }
        // Dissolving sugar and pressing fresh juice are useful training topics
        // even when they don't require a separate multi-stage preparation.
        $fresh = '\bfresh(?:ly)?[- ](?:squeezed|pressed|juiced|extracted|brewed)|鲜榨|现榨|现煮';
        if ($this->method->special || $this->method->separatePrep
            || $this->method->has($fresh . '|\bdissolve (?:the )?(?:sugar|honey)|溶解糖|化开糖')
            || $this->recipe->ingredients->contains(static fn ($line) => preg_match("~$fresh~iu", $line->note ?? ''))) {
            $techniques[] = 'prep';
        }
        if (!$techniques) {
            $techniques[] = 'measure';
        }

        return array_values(array_unique($techniques));
    }
}

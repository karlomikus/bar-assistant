<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

/** Practice displacement only. Ice listed as an ingredient always bypasses this model. */
final class PracticeIce
{
    /** @return array{string, int, ?string} Shape, approximate displacement in ml, teaching note. */
    public static function portion(RecipeMethod $method, ?string $key, string $target, ?int $capacity, float $reserve): array
    {
        $specified = match ($target . '/' . $key) {
            'shaker/bahama-mama' => ['cube', 135, '原文指定五块方冰。'],
            'shaker/yacht-rock' => ['cube', 81, '原文指定三块方冰。'],
            'shaker/elusive-dreams' => ['block', 65, '用一块大方冰摇和。'],
            'shaker/apapacho-cafe' => ['cube', 27, '只用一块冰摇冷奶油。'],
            'shaker/jungle-cruise' => ['crushed', 54, '先敲碎两块方冰，快速短摇至听不见冰块碰撞声，再开壶。'],
            'shaker/disgruntled-mai-tai' => ['cube', 27, '原文用几小块冰摇至融化。演练只近似表示少量用冰，不强制完全融化。'],
            'shaker/lost-lake', 'glass/lost-lake' => self::packed('crushed', 240, '此处用一杯碎冰，按八液盎司估计。'),
            'shaker/jasmine' => self::packed('cube', 750 * 0.75, '先将摇酒壶装冰至四分之三满。'),
            'shaker/nice-by-way-of-antibes' => self::packed('cube', 750 * 0.5, '先将摇酒壶装冰至半满。'),
            'shaker/second-line-season' => ['cube', 108, '摇酒壶用普通方冰，成品杯已预先装好小粒冰。'],
            'blender/frozen-margarita' => self::packed('crushed', 390, '用十三液盎司双古典杯盛满小粒冰，全部倒入搅拌机。'),
            'blender/blue-hawaii' => self::packed('crushed', 120, '原文四盎司碎冰。'),
            'glass/blue-hawaii' => self::packed('crushed', 240, '原文另放八盎司碎冰。'),
            'blender/monks-respite', 'blender/monks-respite-2' => self::packed('crushed', 300, '原文十盎司碎冰。'),
            'blender/zombie' => ['crushed', 45, '原文按重量称取 170 克敲裂冰。练习只用一份碎冰示意，不把克数当作毫升。'],
            'glass/ti-punch-highball' => ['cube', 108, '按原文放四块方冰。'],
            'glass/ti-punch' => ['cube', 54, '原文用两到三块冰搅至融化。演练选两块，不强制完全融化。'],
            'glass/old-fashioned-romance' => ['block', 65, '原文为一至三块大冰，演练选一块。'],
            'glass/spiced-cranberry-orange-punch' => ['block', 520, '冰环按原文的替代方案，用八块大冰示意。'],
            'glass/delta-t', 'glass/pasion' => ['block', 65, '原文为长条冰柱，演练借用大方冰示意。'],
            'glass/navy-grog' => ['block', 65, '原文用包住吸管的冰锥，练习以一块大冰示意。'],
            'glass/apb-melrose-gin-tonic' => ['cube', 27, '先放新冰，补汤力水后再加小粒冰。'],
            'glass/snake-bit-sprout' => ['crushed', 45, '在成品杯的大冰上再补一层碎冰。'],
            'mixing/sazerac' => ['cube', 108, '原文的碎冰只用来预冷成品杯，倒净后再过滤入杯。'],
            'shaker/getaway-car' => self::packed('crushed', 750 * 0.5, '先将摇酒壶装小粒冰至半满。'),
            'glass/getaway-car' => ['crushed', 90, '原文要求僵尸杯装至半满，杯容未标，演练用两份小粒冰示意。'],
            'shaker/artichoke-hold', 'shaker/zombie-apocalypse' => ['cube', 27, '原文只需少量冰。'],
            default => null,
        };
        if ($specified !== null) {
            return $specified;
        }

        $text = $method->text;
        if ($target !== 'glass') {
            // Serving over crushed ice does not imply shaking with crushed ice.
            $text = preg_split('~\b(?:strain(?:ed|ing)?|serve|pour (?:into|over)|dump into|top with)\b|滤入|滤出|过滤|倒入成品杯~u', $text, 2)[0];
        }
        $crushed = preg_match('~(?:crushed|pebbled?|nugget|shaved|chipped) (?:or (?:pebbled?|crushed) )?ice|碎冰|小粒冰~u', $text) === 1;
        if (preg_match('~\bsphere\b|ice ball\b|冰球~u', $text)) {
            return ['sphere', 78, '演练选用一颗冰球。'];
        }
        if (preg_match('~(?:large(?:[- ]format)?|big) (?:piece of ice|ice|rock\b|block|cube)|block ice|大冰|大方冰~u', $text)) {
            return ['block', 65, null];
        }
        if ($target === 'shaker' && preg_match('~\bwhip[- ](?:shak\w*|with)\b|鞭摇~u', $text)) {
            return [$crushed ? 'crushed' : 'cube', $crushed ? 45 : 27, '原文用少量冰快速短摇，按原说明控制融冰程度。'];
        }
        if ($target === 'blender' && preg_match('~\bblend\b[^.\n]*\bwith ice\b|加冰搅打~u', $text)) {
            // A single cube can melt completely before the blender makes a slush.
            // Estimate a practice portion only for an unquantified "blend with ice".
            $room = min($reserve, ($capacity ?? 1200) * 0.9 - $reserve, 1200 - $reserve);
            $cubes = max(1, (int) floor($room / 27));

            return ['cube', 27 * $cubes, '向搅拌机加入方冰。原文未注明冰量，演练按预计酒液体积和杯内余量估算，用 ' . $cubes . ' 块方冰。'];
        }
        // Distinguish "filled with ice" from "shake with ice". An unstrained
        // pour also needs space for the working ice in the serving glass.
        $working = match ($target) {
            'shaker' => ['(?:shaker(?: tin)?|mixing tin)', '摇酒壶', 750],
            'mixing' => ['mixing glass', '调酒杯', 600],
            default => null,
        };
        if ($working !== null) {
            [$name, $label, $size] = $working;
            $full = preg_match('~\bice[- ]filled (?:cocktail |boston )?' . $name . '\b|\b' . $name . ' (?:packed|filled) with (?:crushed |pebble )?ice\b|\bfill (?:the |a )?(?:cocktail )?' . $name . '(?: to the top)? with (?:crushed |pebble )?ice\b|' . $label . '[中里内]?(?:加满|装满)(?:碎|方)?冰|(?:加满|装满)(?:碎|方)?冰(?:块)?的' . $label . '~u', $method->text);
            if ($full) {
                $room = min($size * 0.6, $size * 0.9 - $reserve);
                $note = "原文要求{$label}装满冰，演练扣除冰块间空隙并为酒液留出空间。";
                if (!$method->strain && $capacity) {
                    $room = min($room, $capacity * 0.9 - $reserve);
                    $note .= '连冰倒出时，冰量还要按成品杯余量调整。';
                }

                return self::fit($crushed, $room, $note);
            }
        }
        if ($target === 'glass' && $capacity) {
            // Distinguish a filled serving glass from an ice-filled shaker or mixing glass.
            $serving = preg_replace('~\b(?:(?:cocktail )?shaker(?: tin)?|mixing (?:glass|tin)|blender)\b~u', ';', $text);
            $vessel = '(?:glass(?:es)?|mug|cup|flute|collins|lowball|highball|tumbler|snifter|goblet)';
            $full = preg_match('~\b(?:lots|plenty) of ice\b|\bice[- ]filled (?:[\w-]+ ){0,3}' . $vessel . '\b|\b' . $vessel . ' (?:half[- ])?(?:filled|packed) (?:halfway )?with (?:[\w-]+ )?ice\b|\b(?:fill|pack) (?:[\w-]+ ){0,6}with (?:[\w-]+ )?ice\b(?![^.\n]{0,14}shake)|(?:杯中|杯内|杯里|杯子|杯先)(?:加满|装满|填满|放满|放入大量)(?:方|碎|小粒)?冰~u', $serving);
            if ($full) {
                // Reserve the native recipe volume, any later top-up of ice and 10% headspace.
                $fraction = preg_match('~\bhalf(?:way)?[- ]fill|filled halfway~u', $serving) ? 0.5 : (str_contains($serving, 'two-thirds full with ice') ? 2 / 3 : 1);
                $room = min($capacity * $fraction * 0.6, $capacity * 0.9 - $reserve, 1200);
                $kind = $crushed ? '碎冰' : '方冰';

                return self::fit($crushed, $room, '按原文给成品杯加' . $kind . '。演练按杯型估算冰量，为酒液和装饰留出空间。');
            }
        }
        // Reverse dry shaking strains out the wet shake ice before the second shake.
        $filtered = in_array($target, ['shaker', 'mixing'], true) && ($method->strain || $method->reverse);

        return $crushed ? ['crushed', $filtered ? 90 : 45, null] : ['cube', $filtered ? 108 : 27, null];
    }

    /** @return array{string, int, string} */
    private static function fit(bool $crushed, float $room, string $note): array
    {
        return $crushed
            ? ['crushed', max(45, 5 * (int) floor($room / 5)), $note]
            : ['cube', max(27, 27 * (int) floor($room / 27)), $note];
    }

    /** @return array{string, int, string} */
    private static function packed(string $kind, float $bulkMl, string $description): array
    {
        // Training assumption only. Empty spaces between pieces don't displace liquid.
        $ml = $bulkMl * 0.6;
        $displacement = $kind === 'cube' ? 27 * (int) round($ml / 27, 0, PHP_ROUND_HALF_DOWN) : (int) round($ml);

        return [$kind, $displacement, $description . '练习扣除冰块间空隙，按堆积体积约六成估算占位。'];
    }
}

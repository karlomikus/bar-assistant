<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Kami\Cocktail\Models\Cocktail;

final class Difficulty
{
    public const string VERSION = '2026.12.1';

    /**
     * @param list<string> $techniques
     * @param list<string> $tools
     * @param list<array<string, mixed>> $steps
     * @return array{score:int, level:int, reasons:list<string>, version:string, manual:bool, insufficient:bool}
     */
    public static function evaluate(Cocktail $recipe, RecipeMethod $method, array $techniques, array $tools, array $steps): array
    {
        $score = 0;
        $reasons = [];
        $add = static function (int $points, string $reason) use (&$score, &$reasons): void {
            $score += $points;
            $reasons[] = $reason . '（+' . $points . '）';
        };
        $has = static fn (string $name): bool => in_array($name, $techniques, true);

        if ($has('shake')) {
            $add(3, '摇和时同时控制降温、稀释和混合');
        }
        if ($has('stir') && in_array('Mixing glass', $tools, true)) {
            $add(1, '用调酒杯搅拌，控制清澈度和稀释');
        }
        if ($has('blend')) {
            $add(3, '控制碎冰与搅打质地');
        }
        if ($has('muddle')) {
            $add(3, '捣压力度会影响萃取和苦涩感');
        }
        if ($has('doubleStrain')) {
            $add(2, '同时使用滤冰器和细滤网');
        } elseif ($has('strain')) {
            $add(1, '滤出酒液并控制碎冰');
        }
        if ($has('reverseDryShake')) {
            $add(5, '先湿摇，再滤冰并反向干摇');
        } elseif ($has('dryShake')) {
            $add($has('shake') ? 5 : 3, $has('shake') ? '分两阶段干摇与湿摇' : '无冰干摇控制质地');
        } elseif ($method->froth) {
            $add(1, '控制起泡与酒体');
        }
        if ($has('layer')) {
            $layers = count(array_filter($steps, static fn ($step): bool => $step['action'] === 'layer'));
            $add($layers >= 2 ? 8 : 4, $layers >= 2 ? '多层酒液需控制顺序和流速' : '沿吧勺控制漂浮层');
        }
        if ($has('chill')) {
            $add(1, '单独预冷杯具');
        }
        if ($has('rim')) {
            $add(1, '控制杯口装饰的范围和厚度');
        }
        if ($method->special) {
            $add(4, '涉及单独预处理、特殊器具或多阶段工艺');
            if ($method->has('barrel|coffee filter|curdle|separate the eggs|澄清|分离蛋白|桶陈')) {
                $add(4, '需控制熟成、澄清或分步打发的结果');
            }
        } elseif ($method->separatePrep) {
            $add(2, '需先调匀辅料或单独处理原料');
        }
        if ($method->has('skewer|dehydrat|carv(?:e|ing)|ice cone|chocolate (?:shell|rim)|flam(?:e|ing)|雕刻|脱水|装饰签', true)) {
            $add(2, '装饰需额外加工或组装');
        }

        $precision = $recipe->ingredients->filter(static fn ($line): bool => !$line->optional && (
            (float) $line->amount !== floor((float) $line->amount)
            || $line->amount_max !== null
            || in_array($line->units, ['drop', 'drops', 'dash', 'dashes', 'pinch'], true)
        ))->count();
        if ($precision >= 2) {
            $add(1, '多项分数量取、微量配比或用量区间');
        }
        $active = array_filter($steps, static fn (array $step): bool => !$step['optional']
            && !in_array($step['action'], ['measure', 'pour', 'garnish', 'finish'], true)
            && $step['source'] !== 'jigger');
        if (count($active) >= 6) {
            $add(1, '多个独立工序需要顺序衔接');
        }
        if (count(array_diff($tools, ['Jigger', 'Ice tongs', 'Straight tongs'])) >= 4) {
            $add(1, '需协调多种器具');
        }
        if (!$reasons) {
            $reasons[] = '以基础量取、直调或简单装饰为主';
        }
        if ($method->insufficient) {
            $reasons[] = '原说明过简，建议核对原文并手动修订';
        }

        $override = $recipe->knowledge_overrides['difficulty'] ?? null;
        if ($override !== null) {
            $reasons[] = '本酒吧已人工修订最终等级，仍保留自动评分';
        }

        return [
            'score' => $score,
            'level' => $override ?? ($score >= 8 ? 3 : ($score >= 3 ? 2 : 1)),
            'reasons' => $reasons,
            'version' => self::VERSION,
            'manual' => $override !== null,
            'insufficient' => $method->insufficient,
        ];
    }
}

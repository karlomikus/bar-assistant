<?php

declare(strict_types=1);

namespace Kami\Cocktail\GenAI;

use LogicException;
use InvalidArgumentException;

final class ImageStyleCatalog
{
    private const string DEFAULT_IDENTIFIER = 'editorial';

    /** @var list<array{identifier: string, prompts: list<string>}> */
    private const array DEFINITIONS = [
        [
            'identifier' => 'editorial',
            'prompts' => [
                'Premium editorial cocktail photography with realistic lighting and accurate liquid color. Bright soft natural side lighting creates gentle highlights on the glass and a subtle shadow on the table surface.',
                'Premium editorial cocktail photography with realistic lighting and accurate liquid color. Set on a dark polished marble bar top against a deep charcoal background, cool slate-gray and muted copper color palette, a single soft rim light from behind creates a glowing edge on the glass, subtle soft falloff shadow.',
                'Premium editorial cocktail photography with realistic lighting and accurate liquid color. Bright sunlit terrace scene, warm golden-hour side light, pale terracotta and cream color palette, linen napkin and rustic wooden table surface with soft dappled shadows.',
                'Premium editorial cocktail photography with realistic lighting and accurate liquid color. Clean seamless studio backdrop in a muted pastel gradient of soft sage green to warm beige, large diffused key light with gentle fill, crisp product-shot composition with generous negative space above the glass.',
            ],
        ],
        [
            'identifier' => 'vintage',
            'prompts' => [
                'Vintage copperplate engraving illustration style, pure black ink against a subtle warm ivory cotton paper background with faint, delicate paper grain, keeping high contrast for the black linework. Form, reflections, and glass facets are defined with crisp parallel lines, fine contour hatching, and open white highlights instead of solid gray shading. Includes intricate ornamental filigree and classic serif/script lettering integrated into the surface, reminiscent of 19th-century spirits labels and banknote engraving, clean vector-like ink precision.',
                'Antique newspaper woodcut illustration style, coarse black ink linework on aged ochre-tinted newsprint paper with visible fiber speckle and slight ink bleed, heavy cross-hatching and stippled shading, faded sepia color palette of aged brown and cream, decorative double-rule border frame around the composition, evocative of late 19th-century newspaper advertisements.',
                'Vintage gouache travel-poster illustration style, smooth flat color blocking in a muted retro palette of dusty teal, mustard yellow, brick red and cream, bold simplified shapes with a soft grainy texture, the cocktail centered as the hero on a plain two-tone background, mid-century graphic composition with generous negative space.',
                'Vintage airbrushed lithograph illustration style, smooth tonal gradients in a warm palette of sepia, olive green and dusty rose on aged beige paper, soft vignette darkening toward the edges, elegant deco ornament accents in muted gold, 1920s menu-card illustration aesthetic.',
            ],
        ],
        [
            'identifier' => 'moody',
            'prompts' => [
                'Editorial cocktail photography, moody low-key studio lighting, directional shadows, high-angle close-up, shallow depth of field. Minimalist monochromatic set with textured woven linen surfaces, prefer general color balance of the main cocktail color. Thin-walled glassware, subtle condensation, fine film grain, intimate upscale bar aesthetic.',
                'Editorial cocktail photography, moody candlelit ambiance, warm amber and honey color scheme, deep brown and oxblood background, a single candle as key light creating warm specular highlights on the glass, heavy shadows, faint smoke drifting through the light beam, dark walnut bar surface, shallow depth of field.',
                'Editorial cocktail photography, moody low-key lighting with a deep teal and midnight-blue color scheme, cool cyan rim light tracing the glass edges against a near-black background, subtle haze in the air, dark slate bar surface with scattered droplets, dramatic contrast, cinematic night-bar atmosphere.',
                'Editorial cocktail photography, moody chiaroscuro lighting on a raw concrete background, restrained color palette of graphite gray and charcoal with the cocktail color as the only vivid accent, single hard spotlight from above, long dramatic shadows, fine film grain, speakeasy atmosphere.',
            ],
        ],
        [
            'identifier' => 'illustration',
            'prompts' => [
                'Minimalist editorial vector illustration, clean geometric shapes with delicate thin hairline outlines, translucent overlapping gradient mesh and frosted glass light refraction effects, soft diffused color transitions, subtle light speckles and glowing highlights, delicate light gradient background, pale translucent washes with minimal texture, clean and uncluttered, modern Scandinavian graphic design aesthetic, flat yet luminous, no heavy shadows, no photorealism, no text.',
                'Bold flat vector illustration with a warm sunset gradient background from coral orange to dusty pink, thick confident shapes with minimal outlines, the cocktail rendered in layered translucent geometric planes, subtle grain texture overlay, long soft shadow beneath the glass, playful mid-century modern poster aesthetic, no text.',
                'Duotone risograph-style illustration, deep indigo and bright fluorescent pink ink layers with visible misregistration and halftone dot texture, cream paper background, simplified geometric glass shapes, scattered abstract confetti-like accents around the glass, energetic zine-like graphic aesthetic, no text.',
                'Minimalist botanical vector illustration, muted earth-tone palette of olive green, terracotta and warm ivory, the cocktail surrounded by tasteful stylized herb sprigs and citrus slices, soft paper texture background, thin elegant linework, gentle flat shading, refined apothecary-label aesthetic, no text.',
            ],
        ],
    ];

    /** @return list<ImageStyle> */
    public static function all(): array
    {
        $styles = [];
        $identifiers = [];

        foreach (self::DEFINITIONS as $definition) {
            $style = new ImageStyle($definition['identifier'], $definition['prompts']);

            if (isset($identifiers[$style->identifier])) {
                throw new LogicException("Duplicate image style identifier: {$style->identifier}");
            }

            $styles[] = $style;
            $identifiers[$style->identifier] = true;
        }

        return $styles;
    }

    /** @return list<string> */
    public static function identifiers(): array
    {
        return array_map(
            static fn (ImageStyle $style): string => $style->identifier,
            self::all(),
        );
    }

    public static function resolve(string $identifier): ?ImageStyle
    {
        foreach (self::all() as $style) {
            if ($style->identifier === $identifier) {
                return $style;
            }
        }

        return null;
    }

    public static function require(string $identifier): ImageStyle
    {
        return self::resolve($identifier)
            ?? throw new InvalidArgumentException("Unknown image style identifier: {$identifier}");
    }

    public static function defaultStyle(): ImageStyle
    {
        return self::require(self::DEFAULT_IDENTIFIER);
    }
}

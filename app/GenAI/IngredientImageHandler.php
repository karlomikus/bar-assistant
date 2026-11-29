<?php

declare(strict_types=1);

namespace Kami\Cocktail\GenAI;

use Kami\Cocktail\GenAI\DTO\IngredientImageRequest;
use Kami\Cocktail\GenAI\DTO\ImagePromptConfiguration;

final readonly class IngredientImageHandler
{
    public function __construct(private IngredientImageRequest $request)
    {
    }

    public function __invoke(): ImagePromptConfiguration
    {
        $categoryContext = $this->request->category !== null && $this->request->category !== ''
            ? "Category: {$this->request->category}"
            : 'Category: infer the most plausible category from the ingredient name.';
        $parentContext = $this->request->parentIngredientName !== null && $this->request->parentIngredientName !== ''
            ? "Parent ingredient: {$this->request->parentIngredientName}"
            : '';
        $descriptionContext = $this->request->description !== null && $this->request->description !== ''
            ? "Description: {$this->request->description}"
            : '';
        $styleContext = $this->request->style !== null && $this->request->style !== ''
            ? "Visual style: {$this->request->style}"
            : 'Visual style: premium editorial product photography with realistic lighting and accurate colors.';

        $prompt = <<<PROMPT
            Create a single high-quality, photorealistic image of the ingredient described below.

            Subject: {$this->request->ingredientName}
            {$categoryContext}
            {$parentContext}
            {$descriptionContext}
            {$styleContext}

            Background requirements:
            - The image MUST have a fully transparent background (alpha channel), with no backdrop, surface, floor, or background shadow
            - Only the ingredient subject itself should be visible

            Depiction rules:
            - If this ingredient describes a whole category or family of ingredients rather than one specific product (for example, "aperitifs", "amaro", "fruits", "citrus", "herbs", "liqueurs"), depict a small representative group instead of a single item: for bottle-based categories, show at most 3 plain bottles side by side, each with a natural cork stopper and a distinctly different liquid color or opacity suggesting variety within that category; for non-bottled categories, show 2 to 4 different typical ingredients of that category arranged together. Do not add a label, text, branding, or change the bottle shape.
            - If this ingredient is an infusion (a spirit, liqueur, or syrup infused with fruits, herbs, spices, or other ingredients), render a plain cylindrical clear glass bottle with a natural cork stopper containing the liquid, and place the infused ingredients themselves inside the bottle, visible through the glass and submerged or suspended in the liquid. Use the ingredient name, category, parent ingredient, and description above to determine what the infused ingredients look like. Do not add a label, text, branding, or change the bottle shape.
            - If this ingredient is a syrup, juice, cordial, or similar liquid made by processing a base ingredient (fruit, cane, nuts, flowers, herbs, etc.), render a plain cylindrical clear glass bottle with a natural cork stopper, filled with liquid whose color, opacity, and character suggest this specific ingredient, and place the fresh base ingredient it is made from standing beside the bottle on the same plane (for example, whole citrus fruits next to citrus juice, cane stalks next to cane syrup, almonds next to orgeat). If a parent ingredient is listed above, depict it as the base ingredient beside the bottle; otherwise infer the most plausible base ingredient from the name, category, and description. Do not add a label, text, branding, or change the bottle shape.
            - Otherwise, if this ingredient is typically sold in a bottle (spirits, liqueurs, bitters, wines, etc.), render a plain cylindrical clear glass bottle with a natural cork stopper. Fill or partially fill it with liquid whose color, opacity, and character suggest this specific ingredient. Do not add a label, text, branding, or change the bottle shape.
            - If this ingredient is NOT typically sold in a bottle (fresh produce, herbs, garnishes, sugars, spices, etc.), depict the ingredient itself as accurately as possible: its real appearance, texture, and typical form. If it is commonly held in a container, use the most plausible one (small glass jar, bowl, pile, leaves) without any branding or text.
        PROMPT;

        return new ImagePromptConfiguration(trim($prompt));
    }
}

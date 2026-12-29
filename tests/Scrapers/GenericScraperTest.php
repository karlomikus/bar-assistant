<?php

declare(strict_types=1);

namespace Tests\Scrapers;

use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Tests\Infrastructure\ScraperFixture;
use Kami\Cocktail\Scraper\Sites\TuxedoNo2;
use Kami\Cocktail\Scraper\Sites\HausAlpenz;
use Kami\Cocktail\Scraper\Sites\LiberAndCo;
use Kami\Cocktail\Scraper\Sites\PunchDrink;
use Kami\Cocktail\Scraper\Sites\CocktailParty;
use Kami\Cocktail\Scraper\Sites\TheCocktailDB;
use PHPUnit\Framework\Attributes\DataProvider;
use Kami\Cocktail\Scraper\Sites\ImbibeMagazine;
use Kami\Cocktail\Scraper\Sites\MakeMeACocktail;
use Kami\Cocktail\Scraper\Sites\KindredCocktails;
use Kami\Cocktail\Scraper\Sites\SteveTheBartender;
use Kami\Cocktail\Scraper\Sites\CocktailsDistilled;
use Kami\Cocktail\Scraper\Sites\EricsCocktailGuide;

class GenericScraperTest extends TestCase
{
    #[DataProvider('provideFixtures')]
    public function testScrapeContent(string $url, string $class): void
    {
        $fixtureName = basename(str_replace('\\', '/', $class));
        $fixtureContent = file_get_contents(__DIR__ . '/../fixtures/sites/' . $fixtureName . '.html');

        $this->assertNotFalse($fixtureContent, 'Fixture content not found for ' . $class);

        if ($class === TheCocktailDB::class) {
            // This scraper follows the page id to its JSON endpoint.
            ScraperFixture::fake('www.thecocktaildb.com', [
                'https://www.thecocktaildb.com/api/json/v1/1/lookup.php?i=11003' => Http::response(['drinks' => [[
                    'strDrink' => 'Negroni', 'strInstructions' => 'Stir into glass over ice, garnish and serve.',
                    'strTags' => 'IBA,Classic', 'strGlass' => 'Old-fashioned glass',
                    'strIngredient1' => 'Gin', 'strIngredient2' => 'Campari', 'strIngredient3' => 'Sweet Vermouth', 'strIngredient4' => null,
                    'strMeasure1' => '1 oz ', 'strMeasure2' => '1 oz ', 'strMeasure3' => '1 oz ',
                    'strDrinkThumb' => 'https://www.thecocktaildb.com/negroni.jpg', 'strImageAttribution' => null,
                ]]]),
            ]);
        }
        $scraper = new $class($url, $fixtureContent);
        $result = $scraper->toArray();

        // Ensure that the result contains the expected structure for dynamic fields
        data_set($result, 'schema.images', []);

        $expected = json_decode(file_get_contents(__DIR__ . '/../fixtures/sites/' . $fixtureName . '.json'), true);
        $this->assertNotFalse($fixtureContent, 'Expected content not found for ' . $fixtureName);

        $this->assertEquals($expected, $result);
    }

    /**
     * @return array<array<string>>
     */
    public static function provideFixtures(): array
    {
        return [
            ['https://punchdrink.com/recipes/negroni', PunchDrink::class],
            ['https://www.ericscocktailguide.com/recipes/negroni', EricsCocktailGuide::class],
            ['https://cocktailpartyapp.com/drinks/negroni/', CocktailParty::class],
            ['https://imbibemagazine.com/recipe/negroni-recipe/', ImbibeMagazine::class],
            ['https://cocktailsdistilled.com/recipe/kingston-negroni/', CocktailsDistilled::class],
            ['https://alpenz.com/recipe-pHi4g8Upgz.html', HausAlpenz::class],
            ['https://kindredcocktails.com/cocktail/negroni', KindredCocktails::class],
            ['https://www.liberandcompany.com/products/strawberry-negroni', LiberAndCo::class],
            ['https://makemeacocktail.com/cocktail/6781/negroni', MakeMeACocktail::class],
            ['https://tuxedono2.com/negroni-cocktail-recipe', TuxedoNo2::class],
            ['https://www.thecocktaildb.com/drink/11003-Negroni', TheCocktailDB::class],
            ['https://stevethebartender.com.au/negroni-cocktail-recipe/', SteveTheBartender::class],
        ];
    }
}

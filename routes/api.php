<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Kami\Cocktail\Http\Controllers\Public;
use Kami\Cocktail\Http\Controllers\BarController;
use Kami\Cocktail\Http\Controllers\PATController;
use Kami\Cocktail\Http\Controllers\TagController;
use Kami\Cocktail\Http\Controllers\AuthController;
use Kami\Cocktail\Http\Controllers\MenuController;
use Kami\Cocktail\Http\Controllers\NoteController;
use Kami\Cocktail\Http\Controllers\GlassController;
use Kami\Cocktail\Http\Controllers\ImageController;
use Kami\Cocktail\Http\Controllers\StatsController;
use Kami\Cocktail\Http\Controllers\ExportController;
use Kami\Cocktail\Http\Controllers\ImportController;
use Kami\Cocktail\Http\Controllers\MemberController;
use Kami\Cocktail\Http\Controllers\RatingController;
use Kami\Cocktail\Http\Controllers\ReviewController;
use Kami\Cocktail\Http\Controllers\ServerController;
use Kami\Cocktail\Http\Controllers\ProfileController;
use Kami\Cocktail\Http\Controllers\SSOAuthController;
use Kami\Cocktail\Http\Controllers\CocktailController;
use Kami\Cocktail\Http\Controllers\GenerateController;
use Kami\Cocktail\Http\Controllers\UtensilsController;
use Laravel\Paddle\Http\Controllers\WebhookController;
use Kami\Cocktail\Http\Controllers\CalculatorController;
use Kami\Cocktail\Http\Controllers\CollectionController;
use Kami\Cocktail\Http\Controllers\IngredientController;
use Kami\Cocktail\Http\Controllers\RecommenderController;
use Kami\Cocktail\Http\Middleware\AiProviderIsConfigured;
use Kami\Cocktail\Http\Controllers\BarInventoryController;
use Kami\Cocktail\Http\Controllers\ShoppingListController;
use Kami\Cocktail\Http\Controllers\SubscriptionController;
use Kami\Cocktail\Http\Controllers\PriceCategoryController;
use Kami\Cocktail\Http\Middleware\EnsureRequestHasBarQuery;
use Kami\Cocktail\Http\Controllers\CocktailMethodController;
use Kami\Cocktail\Http\Middleware\EnsureUserIsNotAnonymized;
use Kami\Cocktail\Http\Controllers\MemberInventoryController;
use Kami\Cocktail\Http\Controllers\TasteDescriptorController;
use Kami\Cocktail\Http\Controllers\CocktailWorkshopController;
use Kami\Cocktail\Http\Controllers\IngredientRatingController;
use Kami\Cocktail\Http\Controllers\IngredientReviewController;
use Kami\Cocktail\Http\Middleware\AiImageProviderIsConfigured;
use Kami\Cocktail\Http\Middleware\AiClassificationProviderIsConfigured;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

$apiMiddleware = ['auth:sanctum', EnsureUserIsNotAnonymized::class];

// Add middleware for email verification if configured
if (config('bar-assistant.mail_require_confirmation') === true) {
    $apiMiddleware[] = 'verified';
}

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'authenticate'])->name('auth.login')->middleware('throttle:login');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('forgot-password', [AuthController::class, 'passwordForgot'])->middleware('throttle:forgot-password');
    Route::post('reset-password', [AuthController::class, 'passwordReset']);
    Route::get('verify/{id}/{hash}', [AuthController::class, 'confirmAccount']);
    Route::get('sso/{provider}/redirect', [SSOAuthController::class, 'redirect']);
    Route::get('sso/{provider}/callback', [SSOAuthController::class, 'callback']);
    Route::get('sso/providers', [SSOAuthController::class, 'list']);
});

Route::prefix('server')->group(function () {
    Route::get('/version', [ServerController::class, 'version']);
    Route::get('/openapi', [ServerController::class, 'openApi'])->name('openapi-spec');
});

Route::prefix('images')->group(function () {
    Route::get('/{id}/thumb', [ImageController::class, 'thumb'])->name('images.thumb');
});

Route::prefix('exports')->group(function () {
    Route::get('/{id}/download', [ExportController::class, 'download'])->name('exports.download');
});

if (config('cashier.webhook_secret')) {
    Route::post('/billing/webhook', WebhookController::class);
} else {
    Route::post('/billing/webhook', function () {
        abort(403, 'Paddle webhook secret is not configured. Set the PADDLE_WEBHOOK_SECRET environment variable.');
    });
}

Route::prefix('public')->group(function () {
    Route::get('/links/cocktails/{publicId}', [Public\CocktailController::class, 'showPublicLinkCocktail']);
    Route::get('/bars/{barId}', [Public\BarController::class, 'show']);
    Route::get('/bars/{barId}/cocktails', [Public\CocktailController::class, 'index']);
    Route::get('/bars/{barId}/cocktails/{slug}', [Public\CocktailController::class, 'show'])->name('public.cocktails.show');
    Route::get('/bars/{barId}/menu', [Public\MenuController::class, 'show']);
});

// Private API routes
Route::middleware($apiMiddleware)->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout')->middleware(['ability:*']);

    Route::get('/profile', [ProfileController::class, 'show'])->middleware(['ability:*'])->name('profile.show');
    Route::post('/profile', [ProfileController::class, 'update'])->middleware(['ability:*']);
    Route::post('/profile/change-password', [ProfileController::class, 'changePassword'])->middleware(['ability:*']);
    Route::delete('/profile', [ProfileController::class, 'delete'])->middleware(['ability:*']);
    Route::delete('/profile/sso/{provider}', [ProfileController::class, 'deleteSSOProvider'])->middleware(['ability:*']);

    Route::prefix('ingredients')->group(function () {
        Route::get('/', [IngredientController::class, 'index'])->middleware([EnsureRequestHasBarQuery::class, 'ability:ingredients.read']);
        Route::post('/', [IngredientController::class, 'store'])->middleware([EnsureRequestHasBarQuery::class, 'ability:ingredients.write']);
        Route::get('/{idOrSlug}', [IngredientController::class, 'show'])->name('ingredients.show')->middleware(['ability:ingredients.read']);
        Route::put('/{id}', [IngredientController::class, 'update'])->middleware(['ability:ingredients.write']);
        Route::delete('/{id}', [IngredientController::class, 'delete'])->middleware(['ability:ingredients.write']);
        Route::get('/{idOrSlug}/extra', [IngredientController::class, 'extra'])->middleware(['ability:ingredients.read']);
        Route::get('/{idOrSlug}/cocktails', [IngredientController::class, 'cocktails'])->middleware(['ability:ingredients.read']);
        Route::get('/{idOrSlug}/substitutes', [IngredientController::class, 'substitutes'])->middleware(['ability:ingredients.read']);
        Route::get('/{idOrSlug}/tree', [IngredientController::class, 'tree'])->middleware(['ability:ingredients.read']);
        Route::get('/{idOrSlug}/similar', [IngredientController::class, 'similar'])->name('ingredients.similar')->middleware(['ability:ingredients.read']);

        Route::prefix('/{id}/reviews')->middleware([EnsureRequestHasBarQuery::class])->group(function () {
            Route::get('/', [IngredientReviewController::class, 'index'])->name('ingredient-reviews.index')->middleware(['ability:ingredients.read']);
            Route::post('/', [IngredientReviewController::class, 'store'])->name('ingredient-reviews.store')->middleware(['ability:ingredients.write']);
            Route::put('/{reviewId}', [IngredientReviewController::class, 'update'])->name('ingredient-reviews.update')->middleware(['ability:ingredients.write']);
            Route::delete('/{reviewId}', [IngredientReviewController::class, 'destroy'])->name('ingredient-reviews.destroy')->middleware(['ability:ingredients.write']);
        });

        Route::prefix('/{id}/ratings')->middleware([EnsureRequestHasBarQuery::class])->group(function () {
            Route::post('/', [IngredientRatingController::class, 'rate'])->name('ingredient-ratings.rate')->middleware(['ability:ingredients.write']);
            Route::delete('/', [IngredientRatingController::class, 'unrate'])->name('ingredient-ratings.unrate')->middleware(['ability:ingredients.write']);
        });
    });

    Route::get('/taste-descriptors', [TasteDescriptorController::class, 'index'])->middleware([EnsureRequestHasBarQuery::class, 'ability:ingredients.read']);

    Route::prefix('cocktails')->group(function () {
        Route::get('/', [CocktailController::class, 'index'])->name('cocktails.index')->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.read']);

        // Register workshop routes before the /{idOrSlug} wildcard routes
        Route::prefix('workshops')->group(function () {
            Route::get('/', [CocktailWorkshopController::class, 'index'])->name('workshops.index')->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.read']);
            Route::post('/analyze', [CocktailWorkshopController::class, 'analyze'])->name('workshops.analyze')->middleware([EnsureRequestHasBarQuery::class, 'abilities:cocktails.read,ingredients.read']);
            Route::post('/', [CocktailWorkshopController::class, 'store'])->name('workshops.store')->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.write']);
            Route::get('/{id}', [CocktailWorkshopController::class, 'show'])->name('workshops.show')->middleware(['ability:cocktails.read']);
            Route::put('/{id}', [CocktailWorkshopController::class, 'update'])->name('workshops.update')->middleware(['ability:cocktails.write']);
            Route::delete('/{id}', [CocktailWorkshopController::class, 'delete'])->name('workshops.delete')->middleware(['ability:cocktails.write']);
            Route::post('/{id}/iterations', [CocktailWorkshopController::class, 'storeIteration'])->name('workshops.iterations.store')->middleware(['ability:cocktails.write']);
            Route::put('/{id}/iterations/{iterationId}', [CocktailWorkshopController::class, 'updateIteration'])->name('workshops.iterations.update')->middleware(['ability:cocktails.write']);
            Route::delete('/{id}/iterations/{iterationId}', [CocktailWorkshopController::class, 'deleteIteration'])->name('workshops.iterations.delete')->middleware(['ability:cocktails.write']);
            Route::post('/{id}/promote', [CocktailWorkshopController::class, 'promote'])->name('workshops.promote')->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.write']);
        });

        Route::get('/{idOrSlug}', [CocktailController::class, 'show'])->name('cocktails.show')->middleware(['ability:cocktails.read']);
        Route::get('/{idOrSlug}/share', [CocktailController::class, 'share'])->name('cocktails.share')->middleware(['ability:cocktails.read']);
        Route::post('/{id}/toggle-favorite', [CocktailController::class, 'toggleFavorite'])->name('cocktails.favorite');
        Route::post('/', [CocktailController::class, 'store'])->name('cocktails.store')->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.write']);
        Route::delete('/{id}', [CocktailController::class, 'delete'])->name('cocktails.delete')->middleware(['ability:cocktails.write']);
        Route::put('/{id}', [CocktailController::class, 'update'])->name('cocktails.update')->middleware(['ability:cocktails.write']);
        Route::post('/{idOrSlug}/public-link', [CocktailController::class, 'makePublic'])->name('cocktails.make-public')->middleware(['ability:cocktails.write']);
        Route::delete('/{idOrSlug}/public-link', [CocktailController::class, 'makePrivate'])->name('cocktails.make-private')->middleware(['ability:cocktails.write']);
        Route::get('/{idOrSlug}/similar', [CocktailController::class, 'similar'])->name('cocktails.similar')->middleware(['ability:cocktails.read']);
        Route::post('/{idOrSlug}/copy', [CocktailController::class, 'copy'])->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.write']);
        Route::get('/{idOrSlug}/prices', [CocktailController::class, 'prices'])->middleware(['ability:cocktails.read']);

        Route::prefix('/{id}/ratings')->middleware(['ability:cocktails.write'])->group(function () {
            Route::post('/', [RatingController::class, 'rateCocktail'])->name('ratings.rate-cocktail');
            Route::delete('/', [RatingController::class, 'deleteCocktailRating'])->name('ratings.unrate-cocktail');
        });

        Route::prefix('/{id}/reviews')->middleware([EnsureRequestHasBarQuery::class])->group(function () {
            Route::get('/', [ReviewController::class, 'index'])->name('reviews.index')->middleware(['ability:cocktails.read']);
            Route::post('/', [ReviewController::class, 'store'])->name('reviews.store')->middleware(['ability:cocktails.write']);
            Route::delete('/{reviewId}', [ReviewController::class, 'destroy'])->name('reviews.destroy')->middleware(['ability:cocktails.write']);
        });
    });

    Route::prefix('images')->middleware(['ability:*'])->group(function () {
        Route::get('/{id}', [ImageController::class, 'show']);
        Route::post('/', [ImageController::class, 'store']);
        Route::delete('/{id}', [ImageController::class, 'delete']);
    });

    Route::prefix('glasses')->middleware(['ability:*'])->group(function () {
        Route::get('/', [GlassController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [GlassController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [GlassController::class, 'show'])->name('glasses.show');
        Route::put('/{id}', [GlassController::class, 'update']);
        Route::delete('/{id}', [GlassController::class, 'delete']);
    });

    Route::prefix('utensils')->middleware(['ability:*'])->group(function () {
        Route::get('/', [UtensilsController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [UtensilsController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [UtensilsController::class, 'show'])->name('utensils.show');
        Route::put('/{id}', [UtensilsController::class, 'update']);
        Route::delete('/{id}', [UtensilsController::class, 'delete']);
    });

    Route::prefix('tags')->middleware(['ability:*'])->group(function () {
        Route::get('/', [TagController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [TagController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [TagController::class, 'show'])->name('tags.show');
        Route::put('/{id}', [TagController::class, 'update']);
        Route::delete('/{id}', [TagController::class, 'delete']);
    });

    Route::prefix('members')->middleware(['ability:*'])->group(function () {
        Route::get('/', [MemberController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [MemberController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [MemberController::class, 'show'])->middleware(EnsureRequestHasBarQuery::class)->name('users.show');
        Route::put('/{id}', [MemberController::class, 'update'])->middleware(EnsureRequestHasBarQuery::class);
        Route::delete('/{id}', [MemberController::class, 'delete'])->middleware(EnsureRequestHasBarQuery::class);

        Route::prefix('/{id}/inventories')->middleware(['ability:*', EnsureRequestHasBarQuery::class])->group(function () {
            Route::get('/', [MemberInventoryController::class, 'inventories']);
            Route::post('/', [MemberInventoryController::class, 'storeInventory']);
            Route::patch('/{inventoryId}', [MemberInventoryController::class, 'updateInventoryName']);
            Route::delete('/{inventoryId}', [MemberInventoryController::class, 'deleteInventory']);
            Route::get('/{inventoryId}/ingredients', [MemberInventoryController::class, 'inventoryIngredients']);
            Route::post('/{inventoryId}/ingredients/batch-store', [MemberInventoryController::class, 'batchStoreInventoryIngredients']);
            Route::post('/{inventoryId}/ingredients/batch-delete', [MemberInventoryController::class, 'batchDeleteInventoryIngredients']);
            Route::get('/{inventoryId}/cocktails', [MemberInventoryController::class, 'inventoryCocktails']);
            Route::get('/{inventoryId}/recommend', [MemberInventoryController::class, 'inventoryRecommend'])->middleware(['ability:ingredients.read']);
        });

        Route::get('/{id}/cocktail-favorites', [MemberInventoryController::class, 'favorites'])->middleware(EnsureRequestHasBarQuery::class);

        Route::prefix('{id}/shopping-list')->middleware(['ability:*'])->group(function () {
            Route::get('/', [ShoppingListController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
            Route::get('/share', [ShoppingListController::class, 'share'])->middleware(EnsureRequestHasBarQuery::class);
            Route::post('/batch-store', [ShoppingListController::class, 'batchStore'])->middleware(EnsureRequestHasBarQuery::class);
            Route::post('/batch-delete', [ShoppingListController::class, 'batchDelete'])->middleware(EnsureRequestHasBarQuery::class);
        });
    });

    Route::prefix('cocktail-methods')->middleware(['ability:*'])->group(function () {
        Route::get('/', [CocktailMethodController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [CocktailMethodController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [CocktailMethodController::class, 'show'])->name('cocktail-methods.show');
        Route::put('/{id}', [CocktailMethodController::class, 'update']);
        Route::delete('/{id}', [CocktailMethodController::class, 'delete']);
    });

    Route::prefix('notes')->middleware(['ability:*'])->group(function () {
        Route::get('/', [NoteController::class, 'index']);
        Route::post('/', [NoteController::class, 'store']);
        Route::get('/{id}', [NoteController::class, 'show'])->name('notes.show');
        Route::delete('/{id}', [NoteController::class, 'delete']);
    });

    Route::prefix('collections')->middleware(['ability:*'])->group(function () {
        Route::get('/', [CollectionController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [CollectionController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [CollectionController::class, 'show'])->name('collection.show');
        Route::put('/{id}', [CollectionController::class, 'update']);
        Route::delete('/{id}', [CollectionController::class, 'delete']);
        Route::put('/{id}/cocktails', [CollectionController::class, 'sync']);
    });

    Route::prefix('import')->middleware(['throttle:importing'])->group(function () {
        Route::post('/scrape', [ImportController::class, 'scrape'])->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.import'])->name('import.scrape');
        Route::post('/cocktail', [ImportController::class, 'cocktail'])->middleware([EnsureRequestHasBarQuery::class, 'ability:cocktails.import'])->name('import.cocktail');
        Route::post('/file', [ImportController::class, 'file'])->middleware([EnsureRequestHasBarQuery::class, 'ability:*'])->name('import.file');
        Route::post('/ingredients', [ImportController::class, 'ingredients'])->middleware([EnsureRequestHasBarQuery::class, 'ability:*'])->name('import.ingredients');
    });

    Route::prefix('bars')->group(function () {
        Route::get('/', [BarController::class, 'index'])->middleware(['ability:bars.read']);
        Route::post('/', [BarController::class, 'store'])->middleware(['ability:bars.write']);
        Route::post('/join', [BarController::class, 'join'])->middleware(['throttle:bar-join', 'ability:*']);
        Route::get('/{id}', [BarController::class, 'show'])->name('bars.show')->middleware(['ability:bars.read']);
        Route::put('/{id}', [BarController::class, 'update'])->middleware(['ability:bars.write']);
        Route::delete('/{id}', [BarController::class, 'delete'])->middleware(['ability:*']);
        Route::post('/{id}/status', [BarController::class, 'toggleBarStatus'])->middleware(['ability:*']);
        Route::post('/{id}/transfer', [BarController::class, 'transfer'])->middleware(['ability:*']);
        Route::get('/{id}/collections', [CollectionController::class, 'shared'])->middleware(['ability:bars.read']);
        Route::get('/{id}/members', [BarController::class, 'members'])->middleware(['ability:bars.read']);
        Route::post('/{id}/optimize', [BarController::class, 'optimize'])->name('bars.optimize')->middleware(['throttle:bar-optimization', 'ability:bars.read']);
        Route::post('/{id}/sync-datapack', [BarController::class, 'syncDatapack'])->name('bars.sync-datapack')->middleware(['throttle:bar-optimization', 'ability:bars.write']);

        Route::prefix('/{id}/inventory')->middleware(['ability:*'])->group(function () {
            Route::get('/ingredients', [BarInventoryController::class, 'inventoryIngredients'])->middleware(['ability:*']);
            Route::get('/ingredients/recommend', [BarInventoryController::class, 'recommendBarIngredients'])->middleware(['ability:bars.read']);
            Route::post('/ingredients/batch-store', [BarInventoryController::class, 'batchStoreBarIngredients'])->middleware(['ability:*']);
            Route::post('/ingredients/batch-delete', [BarInventoryController::class, 'batchDeleteBarIngredients'])->middleware(['ability:*']);
            Route::get('/cocktails', [BarInventoryController::class, 'barCocktails'])->middleware(['ability:bars.read']);
            Route::get('/ingredients/{idOrSlug}/extra', [BarInventoryController::class, 'extra'])->middleware(['ability:*']);
        });

        Route::prefix('/{id}/stats')->middleware(['ability:*'])->group(function () {
            Route::get('/totals', [StatsController::class, 'totals'])->middleware(['ability:bars.read']);
            Route::get('/taste', [StatsController::class, 'taste'])->middleware(['ability:bars.read']);
            Route::get('/ingredient-distribution', [StatsController::class, 'ingredientDistribution'])->middleware(['ability:bars.read']);
            Route::get('/top', [StatsController::class, 'top'])->middleware(['ability:bars.read']);
        });
    });

    Route::prefix('billing')->middleware(['ability:*'])->group(function () {
        Route::get('/subscription', [SubscriptionController::class, 'subscription']);
        Route::post('/subscription', [SubscriptionController::class, 'updateSubscription']);
    });

    Route::prefix('menu')->group(function () {
        Route::get('/', [MenuController::class, 'index'])->middleware([EnsureRequestHasBarQuery::class, 'ability:menu.read,menu.write']);
        Route::post('/', [MenuController::class, 'update'])->middleware([EnsureRequestHasBarQuery::class, 'ability:menu.write']);
        Route::get('/export', [MenuController::class, 'export'])->middleware([EnsureRequestHasBarQuery::class, 'ability:menu.read,menu.write']);
    });

    Route::prefix('tokens')->middleware(['ability:*'])->group(function () {
        Route::get('/', [PATController::class, 'index']);
        Route::post('/', [PATController::class, 'store']);
        Route::delete('/{id}', [PATController::class, 'delete']);
    });

    Route::prefix('exports')->middleware(['ability:*'])->group(function () {
        Route::get('/', [ExportController::class, 'index']);
        Route::post('/', [ExportController::class, 'store'])->middleware(['throttle:exports']);
        Route::delete('/{id}', [ExportController::class, 'delete']);
        Route::post('/{id}/download', [ExportController::class, 'generateDownloadLink']);
    });

    Route::prefix('price-categories')->middleware(['ability:*'])->group(function () {
        Route::get('/', [PriceCategoryController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [PriceCategoryController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [PriceCategoryController::class, 'show'])->name('price-categories.show');
        Route::put('/{id}', [PriceCategoryController::class, 'update']);
        Route::delete('/{id}', [PriceCategoryController::class, 'delete']);
    });

    Route::prefix('calculators')->middleware(['ability:*'])->group(function () {
        Route::get('/', [CalculatorController::class, 'index'])->middleware(EnsureRequestHasBarQuery::class);
        Route::post('/', [CalculatorController::class, 'store'])->middleware(EnsureRequestHasBarQuery::class);
        Route::get('/{id}', [CalculatorController::class, 'show'])->name('calculators.show');
        Route::put('/{id}', [CalculatorController::class, 'update']);
        Route::delete('/{id}', [CalculatorController::class, 'delete']);
        Route::post('/{id}/solve', [CalculatorController::class, 'solve']);
    });

    Route::prefix('recommender')->middleware(['ability:*'])->group(function () {
        Route::get('/cocktails', [RecommenderController::class, 'cocktails'])->middleware(EnsureRequestHasBarQuery::class);
    });

    Route::prefix('generate')->middleware(EnsureRequestHasBarQuery::class)->group(function () {
        Route::middleware(['ability:*', AiProviderIsConfigured::class])->group(function () {
            Route::post('/ingredient', [GenerateController::class, 'completeIngredient']);
            Route::post('/cocktail-tags', [GenerateController::class, 'completeCocktailTags']);
            Route::post('/cocktail-recipe-from-text', [GenerateController::class, 'cocktailRecipeFromText']);
            Route::post('/shelf-from-photo', [GenerateController::class, 'shelfFromPhoto']);
        });

        Route::post('/ingredient-taste-descriptors', [GenerateController::class, 'completeIngredientTasteDescriptors'])
            ->middleware(['ability:*', AiClassificationProviderIsConfigured::class]);

        Route::middleware(['ability:*', AiProviderIsConfigured::class, AiImageProviderIsConfigured::class])->group(function () {
            Route::post('/cocktail-image', [GenerateController::class, 'generateCocktailImage']);
            Route::post('/ingredient-image', [GenerateController::class, 'generateIngredientImage']);
        });
    });
});

Route::fallback(fn () => response()->json([
    'type' => 'api_error',
    'message' => 'Endpoint not found.'
], 404));

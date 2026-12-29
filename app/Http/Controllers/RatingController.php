<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\Cocktail;
use BarAssistant\Domain\Rating\RateableType;
use Kami\Cocktail\Http\Requests\RatingRequest;
use BarAssistant\Application\Rating\RatingService;
use BarAssistant\Application\Rating\DTO\RateRequest;

class RatingController extends Controller
{
    #[OA\Operation\Post(path: '/cocktails/{id}/ratings', tags: ['Ratings'], operationId: 'rateCocktail', description: 'Rate a single cocktail', summary: 'Rate cocktail', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(type: 'object', properties: [
                new OA\Property(property: 'rating', schema: new OA\Schema(type: 'number', description: 'Rating value on a 0.5 step (1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0)')),
            ]),
        ]
    ))]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotFoundResponse]
    #[BAO\NotAuthorizedResponse]
    public function rateCocktail(RatingService $ratingService, RatingRequest $request, int $id): Response
    {
        $cocktail = Cocktail::findOrFail($id);

        if ($request->user()->cannot('rate', $cocktail)) {
            abort(403);
        }

        $barMembership = $request->user()->getBarMembership($cocktail->bar_id);
        if ($barMembership === null) {
            abort(403);
        }

        $ratingService->rate(new RateRequest(
            barMembershipId: $barMembership->id,
            rateableId: $cocktail->id,
            type: RateableType::Cocktail,
            value: (float) $request->post('rating'),
        ));

        return new Response(null, 204);
    }

    #[OA\Operation\Delete(path: '/cocktails/{id}/ratings', tags: ['Ratings'], operationId: 'deleteRating', description: 'Delete current user cocktail rating', summary: 'Delete cocktail rating', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function deleteCocktailRating(RatingService $ratingService, Request $request, int $id): Response
    {
        $cocktail = Cocktail::findOrFail($id);

        if ($request->user()->cannot('rate', $cocktail)) {
            abort(403);
        }

        $barMembership = $request->user()->getBarMembership($cocktail->bar_id);
        if ($barMembership === null) {
            abort(403);
        }

        $ratingService->removeRating($barMembership->id, $cocktail->id, RateableType::Cocktail);

        return new Response(null, 204);
    }
}

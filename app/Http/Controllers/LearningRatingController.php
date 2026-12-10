<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RateLearningPostRequest;
use App\Models\LearningPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

final class LearningRatingController extends Controller
{
    public function update(RateLearningPostRequest $request, LearningPost $learningPost): JsonResponse
    {
        $data = $request->validated();
        $rating = $request->user()->ratings()->updateOrCreate(
            ['learning_post_id' => $learningPost->id],
            ['value' => $data['value'], 'reason' => $data['reason'] ?? null, 'note' => $data['note'] ?? null],
        );

        return response()->json(['value' => $rating->value->value, 'reason' => $rating->reason?->value, 'note' => $rating->note]);
    }

    public function destroy(Request $request, LearningPost $learningPost): Response
    {
        Gate::authorize('rate', $learningPost);
        $request->user()->ratings()->where('learning_post_id', $learningPost->id)->delete();

        return response()->noContent();
    }
}

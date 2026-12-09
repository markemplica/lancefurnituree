<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatMessageRequest;
use App\Models\ChatMessage;
use App\Models\FurnitureProduct;
use App\Models\Recommendation;
use App\Services\GeminiService;
use App\Services\ChatPreferenceFilter;
use App\Services\ChatProductCardCount;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    private const DAILY_MESSAGE_LIMIT = 100;
    private const DAILY_MESSAGE_DECAY_SECONDS = 86400;

    public function store(ChatMessageRequest $request, Recommendation $recommendation, GeminiService $gemini, ChatPreferenceFilter $filters, RecommendationService $ranking)
    {
        abort_unless($recommendation->user_id === $request->user()->id, 403);
        $data = $request->validated();
        $requestedCount = ChatProductCardCount::fromMessage($data['message']);
        $cardLimit = $requestedCount ?? 3;
        $rankingLimit = $requestedCount ?? 8;
        $user = $request->user();
        $rateLimitKey = 'chat-daily:'.$user->id;
        if (RateLimiter::tooManyAttempts($rateLimitKey, self::DAILY_MESSAGE_LIMIT)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => "You have reached today's chat limit. Try again tomorrow."], 429);
            }

            return back()->withErrors(['message' => "You have reached today's chat limit. Try again tomorrow."]);
        }
        RateLimiter::hit($rateLimitKey, self::DAILY_MESSAGE_DECAY_SECONDS);

        $userMessage = ChatMessage::create(['user_id' => $user->id, 'recommendation_id' => $recommendation->id, 'role' => 'user', 'message' => $data['message']]);
        $history = $recommendation->messages()
            ->where('user_id', $user->id)
            ->where('id', '!=', $userMessage->id)
            ->latest('id')
            ->limit(8)
            ->get(['role', 'message'])
            ->reverse()
            ->map(fn (ChatMessage $message) => ['role' => $message->role, 'message' => $message->message])
            ->values()
            ->all();
        $filter = $filters->parse($data['message'], $recommendation->preference);
        if (isset($filter['needs_clarification'])) {
            $answer = ['used' => false, 'source' => 'catalog-rule', 'text' => $filter['needs_clarification']];
        } elseif ($filter) {
            DB::transaction(function () use ($recommendation, $request, $filter, $ranking, $rankingLimit) {
                $preference = $recommendation->preference()->lockForUpdate()->firstOrFail();
                $preference->update($filter['updates']);
                $ranking->generate($request->user(), $preference, $recommendation->roomImage, $filter['updates']['furniture_type'] ?? $recommendation->furniture_type, $recommendation, $rankingLimit);
            });
            $criteriaSearch = ($filter['criteria_search'] ?? false) === true;
            $count = $criteriaSearch
                ? FurnitureProduct::query()->active()->ofRecommendationType($recommendation->furniture_type)->matchingPreference($recommendation->preference)->count()
                : $recommendation->items()->count();
            if ($criteriaSearch) {
                $text = 'Applied catalog filters: '.$filter['criteria_description'].'. '
                    .($count ? 'Found '.$count.' exact active catalog '.($count === 1 ? 'match.' : 'matches.') : 'No active catalog product matches every specified criterion.');
                $missing = $filter['missing_criteria'] ?? [];
                if ($missing !== []) {
                    $missingLabels = array_map(fn (string $field) => $field === 'wood' ? 'wood type' : $field, $missing);
                    $missingText = count($missingLabels) === 1
                        ? 'Which '.$missingLabels[0].' do you prefer?'
                        : 'Which '.implode(', ', array_slice($missingLabels, 0, -1)).' and '.end($missingLabels).' do you prefer?';
                    $anyChoices = implode(', ', array_map(fn (string $field) => '"any '.$field.'"', $missing));
                    $text .= ' '.$missingText.' You can say '.$anyChoices.' to leave those filters open.';
                }
                $answer = ['used' => false, 'source' => 'catalog-rule', 'text' => $text];
            } else {
                $answer = ['used' => false, 'source' => 'catalog-rule', 'text' => 'Updated your saved preferences and ranked matches: '.$filter['description'].'. '
                    .($count ? $count.' matching products found.' : 'No products match all your current filters. Change your budget or say "any wood", "any style", or "any finish" to broaden your choices.')];
            }
            if (! $count && ! $criteriaSearch) {
                $suggestions = $ranking->closestSuggestions($recommendation->preference, $recommendation->furniture_type, $cardLimit);
                $answer['text'] .= $suggestions->isEmpty()
                    ? ' There are no active alternatives for your selected furniture type.'
                    : ' Closest alternatives (not exact matches): '.$suggestions->map(fn ($row) => $row['product']->name.' — PHP '.number_format($row['product']->price, 2).' ('.implode('; ', $row['differences']).')')->implode('. ').'. Your filters have not been relaxed.';
            }
        } else {
            $activeMatchCount = $recommendation->items()
                ->whereHas('product', fn ($products) => $products->active()->matchingPreference($recommendation->preference))
                ->count();
            if ($requestedCount !== null && $requestedCount > $activeMatchCount) {
                $recommendation = $ranking->generate(
                    $user,
                    $recommendation->preference,
                    $recommendation->roomImage,
                    $recommendation->furniture_type,
                    $recommendation,
                    $requestedCount,
                );
            }
            $recommendation->setRelation('items', $recommendation->items()
                ->whereHas('product', fn ($products) => $products->active()->matchingPreference($recommendation->preference))
                ->with('product')
                ->get());
            $answer = $gemini->chat($recommendation, $data['message'], $history);
        }
        $source = $answer['source'] ?? ($answer['used'] ? \App\Services\AiProvider::name() : 'local-fallback');
        if ($source !== \App\Services\AiProvider::name()) {
            $answer['text'] = $gemini->localizeChatAnswer($answer['text'], $data['message'], $history);
        }
        $assistantMessage = ChatMessage::create(['user_id' => $request->user()->id, 'recommendation_id' => $recommendation->id, 'role' => 'assistant', 'message' => $answer['text'], 'gemini_used' => $answer['used'], 'ai_source' => $source]);

        $notice = match ($source) {
            'local-fallback' => 'AI is temporarily unavailable. FurniCraft replied using local catalog guidance.',
            'catalog-rule' => 'FurniCraft replied using current catalog listings. Physical availability still needs confirmation with Lance Furniture Shop.',
            default => 'FurniCraft replied to your question.',
        };
        $notice = $gemini->localizeChatAnswer($notice, $data['message'], $history);

        $showProductCards = ! isset($filter['needs_clarification'])
            && (! empty($filter['updates']) || $this->shouldShowProductCards($data['message']));
        $cardProducts = collect();
        $cardsAreAlternatives = false;
        if ($showProductCards) {
            $cardProducts = $recommendation->items()
                ->whereHas('product', fn ($products) => $products->active()->matchingPreference($recommendation->preference))
                ->with('product')
                ->get()
                ->pluck('product')
                ->take($cardLimit)
                ->values();

            if ($cardProducts->isEmpty() && ! ($filter['strict_search'] ?? false)) {
                $cardProducts = $ranking->closestSuggestions($recommendation->preference, $recommendation->furniture_type, $cardLimit)
                    ->pluck('product')
                    ->take($cardLimit)
                    ->values();
                $cardsAreAlternatives = $cardProducts->isNotEmpty();
            }
        }

        // Re-fetch by ID so cards always reflect current active catalog records.
        $cardProductIds = $cardProducts->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
        $activeProducts = FurnitureProduct::active()->whereIn('id', $cardProductIds)->get()->keyBy('id');
        $cardProductIds = collect($cardProductIds)->filter(fn ($id) => $activeProducts->has($id))->values()->all();
        $cardProducts = collect($cardProductIds)->map(fn ($id) => $activeProducts->get($id))->filter()->values();
        $assistantMessage->update([
            'product_ids' => $cardProductIds,
            'product_cards_are_alternatives' => $cardsAreAlternatives,
            'show_product_cards' => $showProductCards && $cardProductIds !== [],
        ]);
        $productCards = $cardProducts->map(fn (FurnitureProduct $product) => [
            'name' => $product->name,
            'category' => $product->category,
            'image' => $product->image_url,
            'image_fallback' => asset('images/furniture/default.svg'),
            'detail_url' => route('catalog.show', $product),
            'reservation_url' => route('catalog.show', ['furnitureProduct' => $product, 'reserve' => 1]),
            'price' => 'PHP '.number_format((float) $product->price, 2),
            'wood' => $product->wood_type ?: 'Not specified',
            'finish' => $product->varnish_finish ?: 'Not specified',
            'dimensions' => number_format((float) $product->width_cm, 1).' × '.number_format((float) $product->depth_cm, 1).' × '.number_format((float) $product->height_cm, 1).' cm',
            'dimensions_estimated' => (bool) $product->dimensions_estimated,
        ])->values();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $answer['text'],
                'source' => $source,
                'notice' => $notice,
                'preferences_updated' => (bool) $filter && ! isset($filter['needs_clarification']),
                'feedback_url' => route('recommendations.chat.feedback', [$recommendation, $assistantMessage]),
                'product_cards' => $productCards,
                'product_cards_are_alternatives' => $cardsAreAlternatives,
                'show_product_cards' => $showProductCards && $productCards->isNotEmpty(),
            ]);
        }

        if (isset($filter['needs_clarification'])) {
            return back()->with('success', $answer['text']);
        }

        return redirect()->route('recommendations.show', $recommendation)->with('success', $filter ? 'Preferences, ranked matches, and closest suggestions updated.' : $notice);
    }

    public function feedback(Request $request, Recommendation $recommendation, ChatMessage $chatMessage)
    {
        abort_unless($recommendation->user_id === $request->user()->id, 403);
        abort_unless($chatMessage->recommendation_id === $recommendation->id && $chatMessage->user_id === $request->user()->id, 404);
        abort_unless($chatMessage->role === 'assistant', 404);

        $data = $request->validate(['helpful' => ['required', 'boolean']]);
        $chatMessage->update(['feedback_helpful' => (bool) $data['helpful']]);

        return response()->json(['saved' => true, 'helpful' => (bool) $data['helpful']]);
    }

    private function shouldShowProductCards(string $message): bool
    {
        $text = mb_strtolower(trim($message));
        $questionAboutHelp = (bool) preg_match('/^(?:how|paano)\b/u', $text);
        $productAction = (bool) preg_match('/\b(show|list|display|find|search|recommend|suggest|compare|comparison|browse|alternatives?|options?|choices?|product cards?|furniture cards?|tell me about|how much|price|prices|cost|costs|dimensions?|sizes?|specifications?|details?|materials?|finish|wood|magkano|hanap|maghanap|ipakita|ikumpara|paghambingin|rekomenda)\b/u', $text);

        if ($questionAboutHelp) {
            return $productAction;
        }

        if ($productAction) return true;

        $productInquiry = (bool) preg_match('/\b(do you have|available|availability|in stock|what (?:furniture|products?|items?) do you (?:sell|offer|have)|may available|meron bang|mayroon bang)\b/u', $text);
        $productReference = (bool) preg_match('/\b(products?|furniture|items?|pieces?|options?|choices?|catalog|door|set|bed|table|chair|cabinet|console|sofa|sala|dining|gmelina|mahogany|tanguile|narra)\b/u', $text);

        return $productInquiry && $productReference;
    }
}

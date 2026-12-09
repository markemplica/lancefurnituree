<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\CustomerPreference;
use App\Models\FurnitureProduct;
use App\Models\Recommendation;
use App\Models\RecommendationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_compare_prompt_returns_catalog_details_without_calling_ai(): void
    {
        Http::fake();
        $user = User::factory()->create();
        [$recommendation, $first, $second] = $this->recommendationWithProducts($user);

        $this->actingAs($user)->postJson(route('recommendations.chat', $recommendation), ['message' => 'Compare my top matches'])
            ->assertOk()
            ->assertJsonPath('source', 'catalog-rule')
            ->assertSeeText($first->name)
            ->assertSeeText($second->name)
            ->assertSeeText('PHP 22,000.00')
            ->assertSeeText('140 cm')
            ->assertSeeText('75 cm');

        Http::assertNothingSent();
    }

    public function test_ai_follow_up_receives_only_recent_messages_from_the_same_recommendation(): void
    {
        config(['services.gemini.key' => 'test-only-key', 'services.gemini.model' => 'gemini-test']);
        Http::fakeSequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'The Compact Dining Table is one current match.']]]]]])
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'The Compact Dining Table has a natural finish.']]]]]]);

        $user = User::factory()->create();
        [$recommendation] = $this->recommendationWithProducts($user);
        $otherRecommendation = Recommendation::create([
            'user_id' => $user->id,
            'customer_preference_id' => $recommendation->customer_preference_id,
            'furniture_type' => 'Chair',
            'summary' => 'A separate recommendation.',
        ]);
        ChatMessage::create(['user_id' => $user->id, 'recommendation_id' => $otherRecommendation->id, 'role' => 'assistant', 'message' => 'PRIVATE_OTHER_RECOMMENDATION_MARKER']);

        $this->actingAs($user)->postJson(route('recommendations.chat', $recommendation), ['message' => 'Tell me about these matches'])->assertOk();
        $this->postJson(route('recommendations.chat', $recommendation), ['message' => 'What about that one?'])->assertOk();
        $this->postJson(route('recommendations.chat', $recommendation), ['message' => 'Magkano ito?'])
            ->assertOk()->assertJsonPath('source', 'catalog-rule')->assertSeeText('PHP 22,000.00');

        $this->assertSame(2, Http::recorded()->count());
        Http::assertSent(fn (ClientRequest $request) => str_contains((string) data_get($request->data(), 'contents.0.parts.0.text'), 'Tell me about these matches')
            && str_contains((string) data_get($request->data(), 'contents.0.parts.0.text'), 'The Compact Dining Table is one current match.')
            && ! str_contains((string) data_get($request->data(), 'contents.0.parts.0.text'), 'PRIVATE_OTHER_RECOMMENDATION_MARKER'));

        $lastRequest = Http::recorded()->last()[0];
        $lastPrompt = (string) data_get($lastRequest->data(), 'contents.0.parts.0.text');
        $this->assertStringContainsString('What about that one?', $lastPrompt);
        $this->assertStringContainsString('The Compact Dining Table is one current match.', $lastPrompt);
        $this->assertStringNotContainsString('PRIVATE_OTHER_RECOMMENDATION_MARKER', $lastPrompt);
    }

    public function test_customer_can_rate_only_their_own_assistant_reply(): void
    {
        $user = User::factory()->create();
        [$recommendation] = $this->recommendationWithProducts($user);
        $assistant = ChatMessage::create(['user_id' => $user->id, 'recommendation_id' => $recommendation->id, 'role' => 'assistant', 'message' => 'A grounded answer.']);
        $customerMessage = ChatMessage::create(['user_id' => $user->id, 'recommendation_id' => $recommendation->id, 'role' => 'user', 'message' => 'Compare these.']);

        $this->actingAs($user)->postJson(route('recommendations.chat.feedback', [$recommendation, $assistant]), ['helpful' => true])
            ->assertOk()->assertJson(['saved' => true, 'helpful' => true]);
        $this->assertTrue($assistant->fresh()->feedback_helpful);

        $this->postJson(route('recommendations.chat.feedback', [$recommendation, $customerMessage]), ['helpful' => false])->assertNotFound();
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)->postJson(route('recommendations.chat.feedback', [$recommendation, $assistant]), ['helpful' => false])->assertForbidden();
        $this->assertTrue($assistant->fresh()->feedback_helpful);
    }

    public function test_questions_about_filter_changes_are_clarified_without_updating_preferences(): void
    {
        $preference = new CustomerPreference(['budget_max' => 30000, 'wood_type' => 'Gmelina']);
        $parser = app(\App\Services\ChatPreferenceFilter::class);

        $budget = $parser->parse('Would under 20k work?', $preference);
        $material = $parser->parse('Gusto ko Mahogany?', $preference);

        $this->assertArrayHasKey('needs_clarification', $budget);
        $this->assertArrayNotHasKey('updates', $budget);
        $this->assertArrayHasKey('needs_clarification', $material);
        $this->assertArrayNotHasKey('updates', $material);
        $this->assertSame('Gmelina', $preference->wood_type);
        $this->assertSame(30000, (int) $preference->budget_max);
    }

    private function recommendationWithProducts(User $user, string $furnitureType = 'Table'): array
    {
        $preference = $user->preference()->create([
            'furniture_type' => $furnitureType,
            'budget_min' => 0,
            'budget_max' => 50000,
        ]);
        $recommendation = Recommendation::create([
            'user_id' => $user->id,
            'customer_preference_id' => $preference->id,
            'furniture_type' => $furnitureType,
            'summary' => 'Local test recommendation.',
        ]);
        $products = [
            $this->product('Compact Dining Table', 'compact-dining-table', $furnitureType, 22000),
            $this->product('Classic Dining Table', 'classic-dining-table', $furnitureType, 28000),
        ];
        foreach ($products as $index => $product) {
            RecommendationItem::create([
                'recommendation_id' => $recommendation->id,
                'furniture_product_id' => $product->id,
                'position' => $index + 1,
                'explanation' => 'Matches the saved style preference.',
                'total_score' => 90 - $index,
            ]);
        }

        return [$recommendation->load('items.product'), ...$products];
    }

    private function product(string $name, string $slug, string $category, int $price): FurnitureProduct
    {
        return FurnitureProduct::create([
            'name' => $name,
            'slug' => $slug,
            'category' => $category,
            'description' => 'Test catalog furniture.',
            'wood_type' => 'Gmelina',
            'varnish_finish' => 'Natural',
            'style' => 'Modern',
            'price' => $price,
            'width_cm' => 140,
            'depth_cm' => 80,
            'height_cm' => 75,
            'tags' => ['table'],
            'status' => 'active',
        ]);
    }
}

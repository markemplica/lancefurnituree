<aside class="recommendation-chat-widget" data-chat-widget>
    <section class="recommendation-chat-panel chat-panel" data-chat-panel id="recommendation-chat-panel" aria-labelledby="recommendation-chat-title" role="dialog" hidden>
        <header class="recommendation-chat-head chat-head">
            <div class="recommendation-chat-drag-handle" data-chat-drag-handle tabindex="0" aria-label="Move chat window using arrow keys or by dragging this header" title="Drag to move chat">
                <h2 id="recommendation-chat-title">FurniCraft CB</h2>
            </div>
            <div class="recommendation-chat-controls" aria-label="Chat window controls">
                <button class="recommendation-chat-close" type="button" data-chat-close aria-label="Close chat">×</button>
            </div>
        </header>
        <div class="recommendation-chat-resize-handles" aria-label="Resize chat window">
            <button type="button" data-chat-resize="nw" aria-label="Resize from top left corner" title="Drag to resize"></button>
            <button type="button" data-chat-resize="n" aria-label="Resize from top edge" title="Drag to resize"></button>
            <button type="button" data-chat-resize="ne" aria-label="Resize from top right corner" title="Drag to resize"></button>
            <button type="button" data-chat-resize="e" aria-label="Resize from right edge" title="Drag to resize"></button>
            <button type="button" data-chat-resize="sw" aria-label="Resize from bottom left corner" title="Drag to resize"></button>
            <button type="button" data-chat-resize="s" aria-label="Resize from bottom edge" title="Drag to resize"></button>
            <button type="button" data-chat-resize="se" aria-label="Resize from bottom right corner" title="Drag to resize"></button>
            <button type="button" data-chat-resize="w" aria-label="Resize from left edge" title="Drag to resize"></button>
        </div>
        <div class="chat-log" data-chat-log aria-live="polite" aria-relevant="additions text">
            @forelse($recommendation->messages as $message)
                <div class="chat-message {{ $message->role }}" @if($message->role === 'assistant') data-chat-reply data-feedback-url="{{ route('recommendations.chat.feedback', [$recommendation, $message]) }}" @endif><strong>{{ $message->role === 'user' ? 'You' : 'FurniCraft' }}</strong>@if($message->role === 'assistant')<small class="d-block text-muted">{{ match($message->ai_source) { 'gemini' => 'AI-assisted response', 'catalog-rule' => 'Current catalog answer', 'local-fallback' => 'Local catalog fallback', default => $message->gemini_used ? 'AI-assisted response' : 'Local response' } }}</small>@endif<div>{{ $message->message }}</div>@if($message->role === 'assistant' && $message->show_product_cards)@include('recommendations._chat-product-cards', ['message' => $message])@endif @if($message->role === 'assistant')<div class="chat-reply-feedback" role="group" aria-label="Rate this reply"><span data-feedback-status>{{ $message->feedback_helpful === null ? 'Was this helpful?' : 'Thanks for your feedback.' }}</span><button type="button" data-chat-feedback="1" aria-label="This reply was helpful" aria-pressed="{{ $message->feedback_helpful === true ? 'true' : 'false' }}">Helpful</button><button type="button" data-chat-feedback="0" aria-label="This reply was not helpful" aria-pressed="{{ $message->feedback_helpful === false ? 'true' : 'false' }}">Not helpful</button></div>@endif</div>
            @empty
                <p class="chat-empty">Ask about products, compare your top matches, check prices, or ask how to view a room preview.</p>
            @endforelse
        </div>
        <form class="chat-compose recommendation-chat-compose" method="POST" action="{{ route('recommendations.chat',$recommendation) }}" data-chat-form>
            @csrf
            <div class="chat-starter-prompts" aria-label="Suggested questions">
                <button type="button" data-chat-starter="Compare my top two matches">Compare top two</button>
                <button type="button" data-chat-starter="What are the prices of my top matches?">Check prices</button>
                <button type="button" data-chat-starter="How can I preview this in my room?">Room preview</button>
            </div>
            <label class="visually-hidden" for="recommendation-chat-message">Your question</label>
            <textarea class="form-control" id="recommendation-chat-message" name="message" rows="2" maxlength="1000" placeholder="Ask about a product or preference" required aria-describedby="recommendation-chat-hint">{{ old('message') }}</textarea>
            <div class="recommendation-chat-compose-footer"><small id="recommendation-chat-hint"><a href="{{ route('privacy-policy') }}">Privacy policy</a></small><button class="btn btn-primary" type="submit">Ask FurniCraft</button></div>
        </form>
    </section>
    <button class="recommendation-chat-launcher" type="button" data-chat-toggle aria-label="Ask FurniCraft" aria-controls="recommendation-chat-panel" aria-expanded="false">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-5.5A7.5 7.5 0 1 1 20 11.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 11.5h8M8 14.5h5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
        <span>Ask FurniCraft</span>
    </button>
</aside>

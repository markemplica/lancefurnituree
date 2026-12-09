<?php

namespace App\Services;

use App\Models\CustomerPreference;
use App\Models\FurnitureProduct;
use Illuminate\Support\Facades\Cache;

class ChatPreferenceFilter
{
    public function parse(string $message, CustomerPreference $preference): array
    {
        if ($criteriaSearch = $this->parseCriteriaSearch($message, $preference)) {
            return $criteriaSearch;
        }

        $text = mb_strtolower(trim($message));
        $updates = [];
        $labels = [];
        // Negations and comparisons are questions, not permission to select a material.
        if (preg_match('/\b(not|don.t|without|hindi|ayaw|versus|vs)\b/u', $text)) return [];
        if (preg_match('/^(?:why|how|ano|bakit|paano)\b/u', $text)) return [];

        $question = preg_match('/\?|^(?:what|why|how|is|are|can|could|would|do|does|may|meron|mayroon|ano|magkano|bakit|paano)\b/u', $text);
        $ambiguousChange = preg_match('/\b(below|under|less than|up to|maximum|max|budget|hanggang|any\s+(?:wood|material|style|finish)|show|use|choose|prefer|want|gusto|palitan|gawin|hanap|looking for|only|lang)\b/u', $text);
        if ($question && $ambiguousChange && preg_match('/\b(below|under|less than|up to|maximum|max|budget|hanggang)\b/u', $text)) {
            return ['needs_clarification' => 'Would you like me to set that as your maximum budget? Reply with a clear request, such as "set my budget to PHP 20,000".'];
        }
        if ($question && $ambiguousChange && preg_match('/\b(any\s+(?:wood|material|style|finish)|show|use|choose|prefer|want|gusto|palitan|gawin|hanap|looking for|only|lang)\b/u', $text)) {
            return ['needs_clarification' => 'Do you want me to change your saved preferences? Tell me which filter to change, for example "use Mahogany wood" or "any style".'];
        }

        if (preg_match('/\b(below|under|less than|up to|maximum|max|budget|hanggang)\s*(?:(?:of|ko|is|ay|na|lang)\s*)*[:=]?\s*(php\s*|₱\s*)?([0-9]+(?:,[0-9]{3})*(?:\.[0-9]+)?)\s*(k|thousand)?\b/u', $text, $match)) {
            $amount = (float) str_replace(',', '', $match[3]);
            $short = empty($match[2]) && empty($match[4]) && $amount > 0 && $amount < 1000;
            if ($short) {
                $rawAmount = str_replace(',', '', $match[3]);
                $decimalPlaces = str_contains($rawAmount, '.') ? strlen(substr(strrchr($rawAmount, '.'), 1)) : 0;
                $amountLabel = number_format($amount, $decimalPlaces, '.', ',');
                $thousandsLabel = number_format($amount * 1000, $decimalPlaces, '.', ',');

                return ['needs_clarification' => 'Did you mean PHP '.$amountLabel.' or PHP '.$thousandsLabel.'? Include "k" or "PHP", for example "under '.$amountLabel.'k" or "under PHP '.$amountLabel.'".'];
            }
            if (! empty($match[4])) $amount *= 1000;
            $exclusive = in_array($match[1], ['below', 'under', 'less than'], true);
            if ($amount > 0 && $amount <= 100000000) {
                $updates['budget_max'] = round($amount - ($exclusive ? 0.01 : 0), 2);
                if ((float) $preference->budget_min >= $updates['budget_max']) $updates['budget_min'] = 0;
                $labels[] = ($exclusive ? 'below' : 'up to').' PHP '.number_format($amount, 2);
            }
        }

        $changeRequest = ! $question && preg_match('/\b(show|use|choose|prefer|want|gusto|palitan|gawin|hanap|looking for|only|lang)\b/u', $text);
        $catalogValues = Cache::remember('chat-preference-filter:active-values:v1', now()->addMinutes(10), fn () => collect(['style', 'wood_type', 'varnish_finish'])
            ->mapWithKeys(fn (string $field) => [$field => FurnitureProduct::active()->distinct()->pluck($field)->all()])
            ->all());

        foreach (['wood_type' => 'wood', 'style' => 'style', 'varnish_finish' => 'finish', 'furniture_type' => 'type'] as $field => $label) {
            if ($field !== 'furniture_type' && preg_match('/\bany\s+'.($field === 'wood_type' ? '(?:wood|material)' : $label).'\b/u', $text)) {
                $updates[$field] = null;
                $labels[] = 'any '.$label;
                continue;
            }
            $values = ($field === 'furniture_type' ? FurnitureProduct::recommendationTypes() : collect($catalogValues[$field]))->filter()
                ->sortByDesc(fn ($value) => mb_strlen($value));
            foreach ($values as $value) {
                $quoted = preg_quote(mb_strtolower($value), '/');
                if ($field === 'wood_type' && preg_match('/(?:\bfinish\s*[:=]?\s*'.$quoted.'\b|\b'.$quoted.'\s+finish\b)/u', $text)) continue;
                // A bare value or a selection phrase changes the filter; questions keep it unchanged.
                $selection = ! $question && (preg_match('/^(?:only\s+)?'.$quoted.'(?:\s+(?:only|lang|na lang))?[.!]?$/u', $text)
                    || preg_match('/\b(?:show|use|choose|prefer|gusto|only)\s+(?:me\s+)?'.$quoted.'\b/u', $text)
                    || preg_match('/\b'.$quoted.'\s+(?:only|lang|na lang)\b/u', $text)
                    || ($changeRequest && preg_match('/(?<![\pL\pN])'.$quoted.'(?![\pL\pN])/u', $text))
                    || preg_match('/^(?:'.$label.'\s*[:=]?\s*'.$quoted.'|'.$quoted.'\s+'.$label.')[.!]?$/u', $text));
                if ($selection) {
                    // Mahogany alone means wood; finish changes require an explicit finish label.
                    if ($field === 'varnish_finish' && array_key_exists('wood_type', $updates) && ! str_contains($text, 'finish')) continue;
                    $updates[$field] = $value;
                    $labels[] = $label.': '.$value;
                    break;
                }
            }
        }
        return $updates ? ['updates' => $updates, 'description' => implode('; ', $labels)] : [];
    }

    private function parseCriteriaSearch(string $message, CustomerPreference $preference): ?array
    {
        $text = mb_strtolower(trim($message));
        if ($text === '' || preg_match('/\b(not|don.t|without|hindi|ayaw|versus|vs)\b/u', $text)) {
            return null;
        }

        $startsWithQuestion = (bool) preg_match('/^(?:what|which|where|when|why|how|is|are|can|could|would|do|does|may|meron|mayroon|ano|magkano|bakit|paano)\b/u', $text);
        $questionMark = str_contains($text, '?');
        $strongLookup = (bool) preg_match('/\b(show|see|find|get|search|looking for|look for|recommend|suggest|hanap|maghanap|ipakita)\b/u', $text);
        $catalogOptions = FurnitureProduct::catalogFilterOptions();
        $matches = [];
        $matchValue = static function (string $value) use ($text): bool {
            $value = mb_strtolower(trim($value));
            if ($value === '') return false;
            return (bool) preg_match('/(?<![\pL\pN])'.preg_quote($value, '/').'(?![\pL\pN])/u', $text);
        };
        $matchingOptions = static function ($values) use ($matchValue) {
            $found = collect($values)->map(fn ($value) => trim((string) $value))
                ->filter(fn ($value) => $value !== '' && $matchValue($value))
                ->unique(fn ($value) => mb_strtolower($value))
                ->sortByDesc(fn ($value) => mb_strlen($value));

            return $found->reject(function (string $candidate) use ($found): bool {
                return $found->contains(fn (string $other) => mb_strlen($other) > mb_strlen($candidate)
                    && preg_match('/(?<![\pL\pN])'.preg_quote(mb_strtolower($candidate), '/').'(?![\pL\pN])/u', mb_strtolower($other)) === 1);
            })->values();
        };

        $ambiguous = [];
        $typeMatches = $matchingOptions(FurnitureProduct::recommendationTypes());
        if ($typeMatches->isNotEmpty()) $matches['furniture_type'] = $typeMatches->first();
        if ($typeMatches->count() > 1) $ambiguous['furniture_type'] = $typeMatches->all();

        foreach ([
            'style' => $catalogOptions['styles'],
            'wood_type' => $catalogOptions['woods'],
            'varnish_finish' => $catalogOptions['finishes'],
        ] as $field => $values) {
            $fieldMatches = $matchingOptions($values);
            if ($fieldMatches->isNotEmpty()) $matches[$field] = $fieldMatches->first();
            if ($fieldMatches->count() > 1) $ambiguous[$field] = $fieldMatches->all();
        }

        $budgetPattern = '/\b(below|under|less than|up to|maximum|max|budget|hanggang)\s*(?:(?:of|ko|is|ay|na|lang)\s*)*[:=]?\s*(php\s*|₱\s*)?([0-9]+(?:,[0-9]{3})*(?:\.[0-9]+)?)\s*(k|thousand)?\b/u';
        $hasBudget = preg_match($budgetPattern, $text, $budgetMatch) === 1;
        $hasBudgetCue = (bool) preg_match('/\b(below|under|less than|up to|maximum|max|budget|hanggang)\b/u', $text);
        $anyCriteriaCount = preg_match_all('/\bany\s+(?:wood|material|style|finish)\b/u', $text);
        $criteriaCount = count($matches) + ($hasBudget ? 1 : 0) + $anyCriteriaCount;
        $question = $startsWithQuestion || ($questionMark && $criteriaCount < 2);
        $typeOnlyPhrase = isset($matches['furniture_type']) && (bool) preg_match(
            '/^(?:the\s+)?'.preg_quote(mb_strtolower($matches['furniture_type']), '/').'(?:\s+please)?[.!]?$/u',
            $text,
        );
        $criteriaPhrase = ! $question && ($typeOnlyPhrase || $criteriaCount >= 2);
        $searchRequest = $criteriaCount > 0 && ($strongLookup || $criteriaPhrase);

        if (! $searchRequest) return null;

        if ($ambiguous !== []) {
            $labels = ['furniture_type' => 'furniture type', 'style' => 'style', 'wood_type' => 'wood type', 'varnish_finish' => 'finish'];
            $field = array_key_first($ambiguous);
            return ['needs_clarification' => 'I found multiple '.$labels[$field].' options: '.implode(' and ', $ambiguous[$field]).'. Which one should I use?'];
        }

        $fieldLabels = ['furniture_type' => 'Type', 'style' => 'Style', 'wood_type' => 'Wood', 'varnish_finish' => 'Finish'];
        $recognized = collect($matches)->map(fn ($value, $field) => ($fieldLabels[$field] ?? $field).': '.$value)->implode('; ');
        $recognizedPrefix = $recognized !== '' ? 'I understood these criteria: '.$recognized.'. ' : '';
        if ($hasBudgetCue && ! $hasBudget) {
            return ['needs_clarification' => $recognizedPrefix.'What maximum budget should I use? Please include an amount, for example PHP 15,000.'];
        }

        $updates = [];
        $explicitAny = [];
        if (isset($matches['furniture_type'])) $updates['furniture_type'] = $matches['furniture_type'];
        foreach (['style' => 'style', 'wood_type' => 'wood', 'varnish_finish' => 'finish'] as $field => $label) {
            $anyPattern = $field === 'wood_type' ? '/\bany\s+(?:wood|material)\b/u' : '/\bany\s+'.preg_quote($label, '/').'\b/u';
            if (preg_match($anyPattern, $text)) {
                $updates[$field] = null;
                $explicitAny[$field] = true;
            } elseif (isset($matches[$field])) {
                $updates[$field] = $matches[$field];
            }
        }

        $budgetDescription = null;
        if ($hasBudget) {
            $amount = (float) str_replace(',', '', $budgetMatch[3]);
            $currencySpecified = ! empty($budgetMatch[2]) || ! empty($budgetMatch[4]);
            if (! $currencySpecified && $amount > 0 && $amount < 1000) {
                $rawAmount = str_replace(',', '', $budgetMatch[3]);
                $decimalPlaces = str_contains($rawAmount, '.') ? strlen(substr(strrchr($rawAmount, '.'), 1)) : 0;
                $amountLabel = number_format($amount, $decimalPlaces, '.', ',');
                $thousandsLabel = number_format($amount * 1000, $decimalPlaces, '.', ',');
                return ['needs_clarification' => $recognizedPrefix.'Did you mean PHP '.$amountLabel.' or PHP '.$thousandsLabel.'? Include "k" or "PHP", for example "under '.$amountLabel.'k" or "under PHP '.$amountLabel.'".'];
            }
            if (! empty($budgetMatch[4])) $amount *= 1000;
            if ($amount > 0 && $amount <= 100000000) {
                $exclusive = in_array($budgetMatch[1], ['below', 'under', 'less than'], true);
                $updates['budget_max'] = round($amount - ($exclusive ? 0.01 : 0), 2);
                if ((float) $preference->budget_min >= $updates['budget_max']) $updates['budget_min'] = 0;
                $budgetDescription = ($exclusive ? 'below ' : 'up to ').'PHP '.number_format($amount, 2);
            }
        }

        if ($updates === []) return null;

        $effective = fn (string $field) => array_key_exists($field, $updates) ? $updates[$field] : $preference->{$field};
        $description = [];
        if (filled($effective('furniture_type'))) $description[] = 'Type: '.$effective('furniture_type');
        foreach (['style' => 'Style', 'wood_type' => 'Wood', 'varnish_finish' => 'Finish'] as $field => $label) {
            if (filled($effective($field))) {
                $description[] = $label.': '.$effective($field);
            } elseif (isset($explicitAny[$field])) {
                $description[] = $label.': any';
            }
        }
        if ($budgetDescription !== null) {
            $description[] = 'Budget: '.$budgetDescription;
        } elseif (filled($preference->budget_max)) {
            $minimum = (float) $preference->budget_min;
            $maximum = (float) $preference->budget_max;
            $description[] = 'Budget: PHP '.number_format($minimum, 2).'–'.number_format($maximum, 2);
        }

        $missing = [];
        foreach (['style' => 'style', 'wood_type' => 'wood', 'varnish_finish' => 'finish'] as $field => $label) {
            if (! array_key_exists($field, $updates) && blank($preference->{$field})) $missing[] = $label;
        }

        return [
            'updates' => $updates,
            'description' => implode('; ', $description),
            'criteria_search' => true,
            'criteria_description' => implode('; ', $description),
            'missing_criteria' => $missing,
            'strict_search' => true,
        ];
    }
}

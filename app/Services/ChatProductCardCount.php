<?php

namespace App\Services;

class ChatProductCardCount
{
    private const NUMBER_WORDS = [
        'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5,
        'six' => 6, 'seven' => 7, 'eight' => 8, 'nine' => 9, 'ten' => 10,
        'eleven' => 11, 'twelve' => 12, 'thirteen' => 13, 'fourteen' => 14,
        'fifteen' => 15, 'sixteen' => 16, 'seventeen' => 17, 'eighteen' => 18,
        'nineteen' => 19, 'twenty' => 20,
        'isa' => 1, 'dalawa' => 2, 'tatlo' => 3, 'apat' => 4, 'lima' => 5,
        'anim' => 6, 'pito' => 7, 'walo' => 8, 'siyam' => 9, 'sampu' => 10,
    ];

    public static function fromMessage(string $message): ?int
    {
        $numberWords = array_keys(self::NUMBER_WORDS);
        usort($numberWords, fn (string $left, string $right) => strlen($right) <=> strlen($left));
        $number = '(?:[0-9]+(?:,[0-9]{3})*|'.implode('|', array_map(fn (string $word) => preg_quote($word, '/'), $numberWords)).')';
        $countNoun = '(?:na\s+)?(?:options?|choices?|products?|matches|items?|cards?|pieces?|sets?|doors?|chairs?|tables?|beds?|cabinets?|furniture|more)';
        $patterns = [
            '/\btop\s+(?<count>'.$number.')\b(?![\d,])/iu',
            '/\b(?<count>'.$number.')\s+'.$countNoun.'\b/iu',
            '/\b(?:show|give|list|compare|recommend|suggest|display|want|need|request|gusto|piliin|ipakita|bigyan|ihambing|ikumpara)\b(?:\s+(?:me|my|the|top|mga|ang|ng|mo|ako|ko|po|sa|please)){0,4}\s+(?<count>'.$number.')\b(?![\d,])(?=\s*(?:$|[.!?]|'.$countNoun.'\b))/iu',
        ];

        foreach ($patterns as $pattern) {
            if (! preg_match($pattern, trim($message), $match)) {
                continue;
            }

            $value = mb_strtolower(str_replace(',', '', $match['count']));
            $count = is_numeric($value) ? (int) $value : (self::NUMBER_WORDS[$value] ?? null);
            if ($count !== null && $count > 0) {
                return min($count, 1000);
            }
        }

        return null;
    }
}

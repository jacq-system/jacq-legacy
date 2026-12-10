<?php

namespace Jacq\Services;

/** Conservative parsing and comparison of ordered hybrid parent names. */
class HybridFormula
{
    public static function parse(string $name): ?array
    {
        $parts = preg_split('/\s+[xX]\s+|\s*×\s*/u', trim($name));
        if ($parts === false || count($parts) < 2 || count($parts) > 3) {
            return null;
        }
        $parts = array_map(static fn($part) => trim(preg_replace('/\s+/u', ' ', $part)), $parts);
        // A named hybrid such as "Salix x fragilis" is not a parent formula.
        if (!preg_match('/^(\p{Lu}[\p{L}-]*)\s+\p{Ll}/u', $parts[0], $first)) {
            return null;
        }
        foreach ($parts as $index => $part) {
            if ($part === '') {
                return null;
            }
            if ($index > 0 && preg_match('/^\p{Ll}/u', $part)) {
                $parts[$index] = $first[1] . ' ' . $part;
            }
        }
        return $parts;
    }

    /** Each parent must match one of its full or author-free local names. */
    public static function matches(array $parts, array $parentNames): bool
    {
        if (count($parts) !== count($parentNames)) {
            return false;
        }
        foreach ($parts as $index => $part) {
            $names = array_map(static fn($name) => trim(preg_replace('/\s+/u', ' ', $name)), $parentNames[$index]);
            if (!in_array($part, $names, true)) {
                return false;
            }
        }
        return true;
    }
}

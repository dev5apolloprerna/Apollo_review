<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * City / State / Country / GST number of a customer (signup, reseller "Add customer", billing details).
 * India: State from the list of Indian states and union territories; a GST number must match it.
 * Any other country: State and City are typed freely and there is no GST number (GSTIN is Indian only).
 * For GST on invoices, a customer outside India has place of supply "96 – Other Country" (see GstCalculator).
 */
final class Location
{
    /** GST state code used for customers outside India (GST portal: 96 = Foreign Country). */
    public const FOREIGN_STATE_CODE = '96';

    public static function isIndia(?string $country): bool
    {
        $c = strtolower(trim((string) $country));

        return $c === '' || in_array($c, ['india', 'bharat', 'in', 'ind'], true);
    }

    /** Country as saved: "India" for empty / India, otherwise the typed name (first letters in capitals). */
    public static function country(?string $country): string
    {
        return self::isIndia($country) ? 'India' : mb_convert_case(trim((string) $country), MB_CASE_TITLE);
    }

    /** Validation rules for city, state, country and gstin (all optional, as at signup). */
    public static function rules(Request $request): array
    {
        if (! self::isIndia($request->input('country'))) {
            return [
                'city' => 'nullable|string|max:100',
                'state' => 'nullable|string|max:100',
                'country' => 'nullable|string|max:80',
                'gstin' => ['nullable', fn ($a, $v, $fail) => $v ? $fail('A GST number is only for businesses in India. Leave it empty for another country.') : null],
            ];
        }

        return [
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|in:'.implode(',', Gstin::STATES),
            'country' => 'nullable|string|max:80',
            'gstin' => ['nullable', 'string', 'size:15', function ($a, $v, $fail) use ($request) {
                $code = $request->filled('state') ? array_search($request->input('state'), Gstin::STATES, true) : null;
                if (! Gstin::isValid($v, $code ?: null)) {
                    $fail($code ? 'This GST number is not valid or does not match the selected state.' : 'This GST number is not valid.');
                }
            }],
        ];
    }
}

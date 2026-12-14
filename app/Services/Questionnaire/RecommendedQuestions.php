<?php

namespace App\Services\Questionnaire;

use App\Models\BusinessProfile;

/**
 * "Add recommended questions": ready-made rating follow-up questions that fit the business's industry / category.
 *
 * The business's industry name, its own industry text, its category, its description and its products & services
 * are matched against the presets below (restaurant, salon, clinic, hotel, …). The best match decides the answer
 * options for the Good, Average and Poor questions, so a dental clinic gets "Gentle, painless treatment" and a
 * restaurant gets "Tasty food" — never one generic list for everybody. When nothing matches, balanced general
 * options are used. Options are always balanced and never push the customer toward a rating.
 */
class RecommendedQuestions
{
    /**
     * key => [keywords, liked (good), better (average), wrong (poor)]
     *
     * @var array<string,array{0:list<string>,1:list<string>,2:list<string>,3:list<string>}>
     */
    public const PRESETS = [
        'dental' => [['dental', 'dentist', 'teeth', 'tooth', 'orthodont', 'implant', 'smile'],
            ['Gentle, painless treatment', 'Doctor explained everything clearly', 'Clean & hygienic clinic', 'Friendly staff', 'On-time appointment', 'Fair & transparent charges'],
            ['Shorter waiting time', 'Clearer treatment explanation', 'More transparent charges', 'Better appointment scheduling', 'Friendlier front desk', 'Better follow-up care'],
            ['Long waiting time', 'Treatment not explained', 'Discomfort during treatment', 'Hygiene concerns', 'Charges higher than told', 'Rude staff behaviour']],
        'health' => [['hospital', 'clinic', 'health', 'medical', 'doctor', 'physio', 'diagnostic', 'pathology', 'lab', 'pharmacy', 'ayurved', 'homeopath', 'eye', 'skin', 'derma', 'pediatric', 'nursing'],
            ['Caring doctor', 'Clear explanation', 'Helpful nursing staff', 'Clean facility', 'Short waiting time', 'Smooth billing'],
            ['Shorter waiting time', 'Clearer communication', 'Better staff support', 'Cleaner facility', 'Faster reports', 'Easier billing'],
            ['Long waiting time', 'Poor communication', 'Unhelpful staff', 'Cleanliness issues', 'Billing problems', 'Delay in reports']],
        'restaurant' => [['restaurant', 'food', 'dine', 'dining', 'kitchen', 'dhaba', 'biryani', 'pizza', 'thali', 'caterer', 'catering', 'bakery', 'sweet', 'cafe', 'café', 'coffee', ' tea ', 'juice', 'ice cream', ' bar ', 'lounge', 'cloud kitchen'],
            ['Tasty food', 'Quick service', 'Friendly staff', 'Nice ambience', 'Value for money', 'Clean & hygienic'],
            ['Better taste', 'Faster service', 'More attentive staff', 'Better portion size', 'Better pricing', 'Cleaner seating area'],
            ['Food was not fresh / tasty', 'Slow service', 'Wrong order', 'Rude staff', 'Overpriced', 'Hygiene issues']],
        'hotel' => [['hotel', 'resort', 'stay', 'homestay', 'guest house', 'lodge', ' inn ', 'hostel', 'villa', 'banquet'],
            ['Clean, comfortable room', 'Smooth check-in', 'Helpful staff', 'Good food', 'Great location', 'Value for money'],
            ['Cleaner rooms', 'Faster check-in', 'Better amenities', 'Better breakfast', 'More responsive staff', 'Better value'],
            ['Room not clean', 'Slow check-in', 'Amenities not working', 'Noise / disturbance', 'Unhelpful staff', 'Overpriced']],
        'salon' => [['salon', 'spa', 'beauty', 'parlour', 'parlor', 'hair', 'makeup', 'nail', 'barber', 'grooming', 'bridal', 'skin care', 'massage'],
            ['Skilled stylist', 'Exactly the look I wanted', 'Hygienic tools & setup', 'Relaxing ambience', 'On-time appointment', 'Value for money'],
            ['Shorter waiting time', 'Better consultation', 'Better hygiene', 'More relaxing ambience', 'Better pricing', 'Better quality products'],
            ['Not the result I asked for', 'Long waiting time', 'Hygiene concerns', 'Rushed service', 'Overpriced', 'Rude staff']],
        'fitness' => [['gym', 'fitness', 'yoga', 'crossfit', 'zumba', 'dance', 'martial', 'sports', 'swimming', 'pilates'],
            ['Knowledgeable trainers', 'Good equipment', 'Clean facility', 'Motivating atmosphere', 'Flexible timings', 'Value for money'],
            ['More personal attention', 'Better equipment', 'Cleaner changing rooms', 'Less crowded', 'Better pricing', 'More batch timings'],
            ['Trainers not attentive', 'Equipment not working', 'Cleanliness issues', 'Too crowded', 'Overpriced', 'Rude staff']],
        'retail' => [['retail', 'store', 'shop', 'mart', 'supermarket', 'boutique', 'showroom', 'jewel', 'electronics', ' mobile', 'furniture', 'garment', 'clothing', 'fashion', 'footwear', 'optical', 'grocery', 'hardware', 'book'],
            ['Wide product range', 'Helpful staff', 'Fair prices', 'Good product quality', 'Quick billing', 'Easy exchange'],
            ['More product variety', 'Better staff guidance', 'Better pricing', 'Faster billing', 'Better stock availability', 'Easier exchange'],
            ['Product not available', 'Poor product quality', 'Unhelpful staff', 'Overpriced', 'Long billing queue', 'Exchange / return issue']],
        'automobile' => [['auto', ' car ', 'car wash', 'cars', 'bike', 'vehicle', 'garage', 'motor', 'tyre', 'tire', 'service center', 'service centre', 'workshop', 'two wheeler', 'four wheeler', 'dealer'],
            ['Quality of work', 'Vehicle delivered on time', 'Transparent pricing', 'Helpful service advisor', 'Work explained clearly', 'Vehicle returned clean'],
            ['Faster delivery', 'Clearer cost estimate', 'Better communication', 'Better workmanship', 'Better pricing', 'Cleaner vehicle on delivery'],
            ['Issue not fixed', 'Delayed delivery', 'Bill higher than estimate', 'Poor communication', 'Vehicle returned dirty', 'Unhelpful staff']],
        'education' => [['school', 'college', 'education', 'institute', 'academy', 'coaching', 'tuition', 'classes', 'training', 'university', 'preschool', 'learning', 'tutor'],
            ['Quality teaching', 'Supportive faculty', 'Good study material', 'Doubt solving', 'Regular progress updates', 'Good infrastructure'],
            ['More personal attention', 'Better study material', 'More doubt sessions', 'Better communication', 'Better infrastructure', 'Better fee structure'],
            ['Teaching not effective', 'Faculty not supportive', 'Poor study material', 'Poor communication', 'Infrastructure issues', 'High fees']],
        'real_estate' => [['real estate', 'property', 'builder', 'developer', 'realty', 'housing', 'apartment', 'construction', 'broker', 'interior'],
            ['Transparent dealing', 'Helpful sales team', 'Good construction quality', 'Smooth documentation', 'Good location', 'On-time possession'],
            ['Clearer communication', 'Faster documentation', 'Better after-sales support', 'More transparent pricing', 'Better construction quality', 'Timely updates'],
            ['Delay in possession', 'Hidden charges', 'Poor construction quality', 'Documentation problems', 'Poor communication', 'Pushy sales team']],
        'software' => [['software', ' it ', ' it-', 'technology', 'web ', 'website', 'mobile app', 'digital', 'saas', 'development', 'computer', 'marketing agency', 'seo'],
            ['Technical expertise', 'Delivered on time', 'Clear communication', 'Quick support', 'Understood our needs', 'Value for money'],
            ['Faster delivery', 'Clearer updates', 'Quicker support', 'Better documentation', 'Better pricing', 'Fewer bugs'],
            ['Missed deadlines', 'Poor communication', 'Bugs / quality issues', 'Slow support', 'Requirements misunderstood', 'Overpriced']],
        'manufacturing' => [['manufactur', 'factory', 'wholesale', 'supplier', 'distributor', 'exporter', 'trading', 'b2b'],
            ['Product quality', 'On-time delivery', 'Responsive team', 'Competitive pricing', 'Good packaging', 'After-sales support'],
            ['Faster delivery', 'Better communication', 'More consistent quality', 'Better pricing', 'Better packaging', 'Quicker support'],
            ['Quality issues', 'Delayed delivery', 'Poor communication', 'Damaged packaging', 'Wrong items supplied', 'Slow after-sales support']],
        'professional' => [['professional', 'consult', 'chartered', ' ca ', 'accountant', 'tax', 'legal', 'lawyer', 'advocate', 'insurance', 'finance', 'loan', 'bank', 'travel', 'agency', 'event', 'photograph', 'studio', 'courier', 'logistics'],
            ['Expert advice', 'Clear communication', 'Work done on time', 'Transparent fees', 'Professional approach', 'Easy process'],
            ['Faster turnaround', 'Clearer updates', 'More transparent fees', 'Easier process', 'More availability', 'Better follow-up'],
            ['Delayed work', 'Poor communication', 'Hidden charges', 'Complicated process', 'Unprofessional behaviour', 'Mistakes in work']],
        'general' => [[],
            ['Friendly staff', 'Quality of service / product', 'Quick service', 'Value for money', 'Cleanliness', 'Overall experience'],
            ['Shorter waiting time', 'Better staff support', 'Better quality', 'Better pricing', 'Cleaner place', 'Clearer communication'],
            ['Long waiting time', 'Staff behaviour', 'Quality of service / product', 'Pricing', 'Cleanliness', 'Communication']],
    ];

    /** Which preset fits this business best (most keyword hits across industry, category, description and services). */
    public static function presetKey(?BusinessProfile $profile): string
    {
        if (! $profile) {
            return 'general';
        }
        // Strongest signals first, so "Dental Clinics" counts more than one word in the description.
        $strong = ' '.mb_strtolower(implode(' ', array_filter([
            $profile->industry?->slug, $profile->industry?->name, $profile->custom_industry, $profile->category,
        ]))).' ';
        $weak = ' '.mb_strtolower(implode(' ', array_filter([
            $profile->description,
            implode(' ', $profile->relationLoaded('productsServices') ? $profile->productsServices->pluck('name')->all()
                : $profile->productsServices()->where('is_active', true)->pluck('name')->all()),
        ]))).' ';
        $best = 'general';
        $bestScore = 0;
        foreach (self::PRESETS as $key => [$keywords]) {
            $score = 0;
            foreach ($keywords as $kw) {
                $score += substr_count($strong, $kw) * 3 + substr_count($weak, $kw);
            }
            if ($score > $bestScore) {
                [$best, $bestScore] = [$key, $score];
            }
        }

        return $best;
    }

    /**
     * Follow-up questions for Good, Average and Poor ratings, worded for this business.
     *
     * @return list<array<string,mixed>>
     */
    public static function for(?BusinessProfile $profile): array
    {
        [, $liked, $better, $wrong] = self::PRESETS[self::presetKey($profile)];
        $name = $profile?->name ? trim($profile->name) : null;
        $visit = $name ? " at {$name}" : '';

        return [
            ['title' => "Glad you had a good experience{$visit}! What did you like the most?", 'type' => 'multi_select', 'show_for' => ['good'], 'allow_other' => true,
                'options' => $liked],
            ['title' => 'What would have made it a 5-star experience?', 'type' => 'multi_select', 'show_for' => ['average'], 'allow_other' => true,
                'options' => $better],
            ['title' => 'Sorry about that. What went wrong?', 'type' => 'multi_select', 'show_for' => ['poor'], 'allow_other' => true,
                'options' => $wrong],
            ['title' => 'Please tell us a little more so we can improve', 'type' => 'long_text', 'show_for' => ['poor', 'average'],
                'placeholder' => 'What happened and what should we do better?'],
        ];
    }

    /** Topic hints given to the AI question generator when the business has no review template. */
    public static function topics(?BusinessProfile $profile): array
    {
        [, $liked, $better, $wrong] = self::PRESETS[self::presetKey($profile)];

        return ['good' => $liked, 'average' => $better, 'poor' => $wrong];
    }
}

<?php

namespace Database\Seeders;

use App\Models\Industry;
use App\Models\QuestionTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class IndustrySeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            ['Dental Clinics', '🦷', ['Dental Cleaning', 'Root Canal Treatment', 'Dental Implants', 'Teeth Whitening', 'Braces & Aligners', 'Tooth Extraction'], 'Use dental terminology; never ask about medical history or outcomes.'],
            ['Hospitals and Clinics', '🏥', ['OPD Consultation', 'Diagnostics', 'Pharmacy', 'In-patient Care', 'Emergency'], 'Avoid any health or personal data. Ask about staff, waiting time, cleanliness and communication.'],
            ['Restaurants', '🍽️', ['Dine-in', 'Takeaway', 'Home Delivery'], 'Ask about food taste, service, ambience, value and hygiene.'],
            ['Cafes', '☕', ['Coffee', 'Snacks', 'Desserts', 'Seating & Wi-Fi'], ''],
            ['Hotels', '🏨', ['Room Stay', 'Restaurant', 'Banquet', 'Front Desk'], 'Ask about room, cleanliness, check-in, staff and amenities.'],
            ['Salons', '💇', ['Haircut', 'Hair Colour', 'Facial', 'Manicure & Pedicure', 'Bridal Makeup'], ''],
            ['Retail Stores', '🛍️', ['In-store Shopping', 'Billing', 'Product Range', 'Returns & Exchange'], ''],
            ['Automobile Service Centers', '🚗', ['General Service', 'Repairs', 'Body Work', 'Car Wash', 'Insurance Claims'], ''],
            ['Manufacturers', '🏭', ['Product Quality', 'Order Fulfilment', 'After-sales Support'], 'B2B buyers; ask about quality, delivery timelines, communication.'],
            ['Software Companies', '💻', ['Implementation', 'Custom Development', 'Support & Maintenance', 'Training'], ''],
            ['Real Estate Companies', '🏢', ['Site Visit', 'Booking Process', 'Documentation', 'Possession & Handover'], ''],
            ['Educational Institutes', '🎓', ['Classroom Teaching', 'Online Classes', 'Admissions', 'Study Material'], 'Never request student personal data.'],
            ['Professional Services', '💼', ['Consultation', 'Documentation', 'Advisory', 'Compliance Filing'], ''],
            ['Other Businesses', '⭐', ['Product', 'Service'], ''],
        ];
        foreach ($industries as $i => [$name, $icon, $services, $ctx]) {
            $industry = Industry::firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'icon' => $icon, 'default_services' => $services, 'default_products' => [], 'ai_context' => $ctx ?: null,
                'description' => "Collect genuine feedback from your customers and help them share it on Google — built for ".strtolower($name).'.',
                'supported_languages' => ['en', 'hi', 'gu'], 'sort_order' => $i,
            ]);
            QuestionTemplate::firstOrCreate(['industry_id' => $industry->id, 'name' => $name.' — standard'], ['version' => 1, 'language' => 'en', 'questions' => [
                ['question' => 'Which service did you use today?', 'type' => 'single_select', 'options' => array_slice($services, 0, 6), 'required' => true, 'allow_other' => true],
                ['question' => 'How was your overall experience?', 'type' => 'star_rating', 'options' => [], 'required' => true, 'allow_other' => false],
                ['question' => 'How would you describe our staff?', 'type' => 'single_select', 'options' => ['Very helpful', 'Helpful', 'Average', 'Unhelpful'], 'required' => false, 'allow_other' => false],
                // Rating-based follow-ups: asked only when the overall rating above is good (4–5★) or poor/average (1–3★).
                ['question' => 'What did you like the most?', 'type' => 'multi_select', 'options' => ['Quality', 'Staff behaviour', 'Pricing', 'Cleanliness', 'Speed'], 'required' => false, 'allow_other' => true, 'show_for' => ['good']],
                ['question' => 'What should we improve?', 'type' => 'multi_select', 'options' => ['Waiting time', 'Staff behaviour', 'Quality', 'Pricing', 'Cleanliness'], 'required' => false, 'allow_other' => true, 'show_for' => ['poor', 'average']],
                ['question' => 'Anything else you would like to tell us?', 'type' => 'short_text', 'options' => [], 'required' => false, 'allow_other' => false],
            ]]);
        }
    }
}

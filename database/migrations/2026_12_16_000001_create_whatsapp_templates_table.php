<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp messages businesses send to their clients with the review link.
 * The three starter messages are created as "pending": nobody can send them until an admin approves them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('language', 5)->default('en');
            $table->text('body');
            $table->string('status', 20)->default('pending')->index(); // pending, approved
            $table->foreignId('approved_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        $bodies = [
            'en' => "Hello {{customer_name}},\n\nThank you for choosing {{business_name}}. We would like to hear about your experience with us, good or bad.\n\nPlease share your feedback here. It takes about a minute:\n{{review_link}}\n\nIf you do not want messages like this, reply STOP.",
            'hi' => "नमस्ते {{customer_name}},\n\n{{business_name}} को चुनने के लिए धन्यवाद। आपका अनुभव अच्छा रहा हो या नहीं, हम उसके बारे में जानना चाहते हैं।\n\nकृपया यहाँ अपना फ़ीडबैक दें। इसमें लगभग एक मिनट लगेगा:\n{{review_link}}\n\nऐसे मैसेज नहीं चाहिए तो STOP लिखकर भेजें।",
            'gu' => "નમસ્તે {{customer_name}},\n\n{{business_name}} પસંદ કરવા બદલ આભાર. તમારો અનુભવ સારો રહ્યો હોય કે નહીં, અમે તેના વિશે જાણવા માંગીએ છીએ.\n\nકૃપા કરીને અહીં તમારો ફીડબેક આપો. લગભગ એક મિનિટ લાગશે:\n{{review_link}}\n\nઆવા મેસેજ ન જોઈતા હોય તો STOP લખીને મોકલો.",
        ];
        foreach ($bodies as $language => $body) {
            DB::table('whatsapp_templates')->insert([
                'name' => 'Review request', 'language' => $language, 'body' => $body, 'status' => 'pending',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};

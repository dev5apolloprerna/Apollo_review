<?php

namespace App\View;

/** UI strings for the public QR experience in English, Hindi and Gujarati (extend by adding a locale key). */
class QrStrings
{
    public static function all(): array
    {
        return [
            'en' => [
                'welcome' => 'Welcome! We would love to hear about your experience.', 'start' => 'Start Feedback', 'direct' => 'Write directly on Google',
                'choose_item' => 'What did you experience today?', 'skip' => 'Skip', 'next' => 'Next', 'back' => 'Back', 'other' => 'Other',
                'other_ph' => 'Please specify', 'comments' => 'Anything else you would like to add? (optional)', 'comments_ph' => 'Your comments',
                'generate' => 'Generate My Review with AI', 'write_own' => 'Write My Own Review', 'generating' => 'Writing your draft…',
                'preview' => 'Your review draft', 'preview_help' => 'Edit anything you like — this is your review, in your words.',
                'regenerate' => 'Regenerate', 'copy' => 'Copy Review', 'copy_go' => 'Copy & Continue to Google', 'copied' => 'Copied!',
                'google_steps' => 'On Google: paste your review, choose your own star rating and tap Post.', 'manual_copy' => 'Copy the text above manually, then continue to Google.',
                'thanks' => 'Thank you for your feedback!', 'no_ai' => 'AI drafting is not available right now — you can write your own review.',
                'required' => 'Please answer this question.', 'privacy' => 'Your answers are sent to an AI service only to help draft your review. Avoid sharing personal or sensitive details.',
                'closed' => 'This feedback form is not accepting responses right now.', 'yes' => 'Yes', 'no' => 'No', 'partially' => 'Partially',
                'like' => 'Like', 'dislike' => 'Dislike', 'neutral' => 'Neutral', 'select' => 'Select…',
            ],
            'hi' => [
                'welcome' => 'स्वागत है! हम आपके अनुभव के बारे में जानना चाहेंगे।', 'start' => 'फ़ीडबैक शुरू करें', 'direct' => 'सीधे Google पर लिखें',
                'choose_item' => 'आज आपने किस सेवा/उत्पाद का अनुभव लिया?', 'skip' => 'छोड़ें', 'next' => 'आगे', 'back' => 'पीछे', 'other' => 'अन्य',
                'other_ph' => 'कृपया बताएँ', 'comments' => 'क्या आप कुछ और जोड़ना चाहेंगे? (वैकल्पिक)', 'comments_ph' => 'आपकी टिप्पणी',
                'generate' => 'AI से मेरा रिव्यू बनाएँ', 'write_own' => 'मैं खुद रिव्यू लिखूँगा', 'generating' => 'आपका ड्राफ़्ट तैयार हो रहा है…',
                'preview' => 'आपका रिव्यू ड्राफ़्ट', 'preview_help' => 'आप जो चाहें बदल सकते हैं — यह आपका रिव्यू है, आपके शब्दों में।',
                'regenerate' => 'फिर से बनाएँ', 'copy' => 'रिव्यू कॉपी करें', 'copy_go' => 'कॉपी करें और Google पर जाएँ', 'copied' => 'कॉपी हो गया!',
                'google_steps' => 'Google पर: अपना रिव्यू पेस्ट करें, अपनी स्टार रेटिंग खुद चुनें और Post दबाएँ।', 'manual_copy' => 'ऊपर का टेक्स्ट स्वयं कॉपी करें, फिर Google पर जाएँ।',
                'thanks' => 'आपके फ़ीडबैक के लिए धन्यवाद!', 'no_ai' => 'AI ड्राफ़्टिंग अभी उपलब्ध नहीं है — आप अपना रिव्यू खुद लिख सकते हैं।',
                'required' => 'कृपया इस प्रश्न का उत्तर दें।', 'privacy' => 'आपके उत्तर केवल रिव्यू ड्राफ़्ट बनाने के लिए AI सेवा को भेजे जाते हैं। निजी या संवेदनशील जानकारी साझा न करें।',
                'closed' => 'यह फ़ीडबैक फ़ॉर्म अभी उपलब्ध नहीं है।', 'yes' => 'हाँ', 'no' => 'नहीं', 'partially' => 'आंशिक रूप से',
                'like' => 'पसंद', 'dislike' => 'नापसंद', 'neutral' => 'सामान्य', 'select' => 'चुनें…',
            ],
            'gu' => [
                'welcome' => 'સ્વાગત છે! અમે તમારા અનુભવ વિશે જાણવા માંગીએ છીએ.', 'start' => 'પ્રતિસાદ શરૂ કરો', 'direct' => 'સીધું Google પર લખો',
                'choose_item' => 'આજે તમે કઈ સેવા/પ્રોડક્ટનો અનુભવ કર્યો?', 'skip' => 'છોડો', 'next' => 'આગળ', 'back' => 'પાછળ', 'other' => 'અન્ય',
                'other_ph' => 'કૃપા કરીને જણાવો', 'comments' => 'શું તમે બીજું કંઈ ઉમેરવા માંગો છો? (વૈકલ્પિક)', 'comments_ph' => 'તમારી ટિપ્પણી',
                'generate' => 'AI વડે મારો રિવ્યૂ બનાવો', 'write_own' => 'હું જાતે રિવ્યૂ લખીશ', 'generating' => 'તમારો ડ્રાફ્ટ તૈયાર થઈ રહ્યો છે…',
                'preview' => 'તમારો રિવ્યૂ ડ્રાફ્ટ', 'preview_help' => 'તમે ઈચ્છો તે બદલી શકો છો — આ તમારો રિવ્યૂ છે, તમારા શબ્દોમાં.',
                'regenerate' => 'ફરી બનાવો', 'copy' => 'રિવ્યૂ કૉપિ કરો', 'copy_go' => 'કૉપિ કરો અને Google પર જાઓ', 'copied' => 'કૉપિ થઈ ગયું!',
                'google_steps' => 'Google પર: તમારો રિવ્યૂ પેસ્ટ કરો, તમારું સ્ટાર રેટિંગ જાતે પસંદ કરો અને Post દબાવો.', 'manual_copy' => 'ઉપરનું લખાણ જાતે કૉપિ કરો, પછી Google પર જાઓ.',
                'thanks' => 'તમારા પ્રતિસાદ બદલ આભાર!', 'no_ai' => 'AI ડ્રાફ્ટિંગ હાલમાં ઉપલબ્ધ નથી — તમે જાતે રિવ્યૂ લખી શકો છો.',
                'required' => 'કૃપા કરીને આ પ્રશ્નનો જવાબ આપો.', 'privacy' => 'તમારા જવાબો ફક્ત રિવ્યૂ ડ્રાફ્ટ બનાવવા માટે AI સેવાને મોકલવામાં આવે છે. વ્યક્તિગત અથવા સંવેદનશીલ માહિતી શેર કરશો નહીં.',
                'closed' => 'આ પ્રતિસાદ ફોર્મ હાલમાં ઉપલબ્ધ નથી.', 'yes' => 'હા', 'no' => 'ના', 'partially' => 'આંશિક રીતે',
                'like' => 'ગમ્યું', 'dislike' => 'ન ગમ્યું', 'neutral' => 'સામાન્ય', 'select' => 'પસંદ કરો…',
            ],
        ];
    }
}

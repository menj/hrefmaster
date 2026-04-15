<?php
/**
 * HrefMaster – Language Variables
 *
 * @package HrefMaster
 * @since   3.0.0
 *
 * Updated 3.1.0: Rebuilt around top 30 world languages by total speakers.
 * Removed: Czech, Kazakh, Maltese, Dutch, Norwegian, Swedish, Tajik,
 *          Turkmen, Uzbek (all below top 30 threshold).
 * * Added:   Hindi, Bengali, Urdu, Japanese, Korean, Vietnamese,
 *          Persian, Punjabi, Tamil, Telugu, Marathi, Gujarati, Kannada,
 *          Filipino, Swahili, Hausa, Ukrainian.
 * Retained: Hebrew (not top 30 but retained for scholarly/religious use).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Build the master language list.
 *
 * Merges WordPress core translations with the top 30 world languages
 * by total speakers (native + L2), ensuring they always appear in
 * dropdowns regardless of which WP translations are installed.
 */
function hrefmaster_build_language_list() {

    // Start with WP core translations if available.
    $languages = array();
    if ( function_exists( 'wp_get_available_translations' ) ) {
        require_once ABSPATH . 'wp-admin/includes/translation-install.php';
        $languages = wp_get_available_translations();
    }

    // ── Top 30 languages + key regional variants ──────────────────
    $extra = array(

        // ─── 1. English (1.5B speakers) ──────────────────────────
        'en'      => array( 'english_name' => 'English' ),
        'en_US'   => array( 'english_name' => 'English (United States)' ),
        'en_GB'   => array( 'english_name' => 'English (United Kingdom)' ),
        'en_AU'   => array( 'english_name' => 'English (Australia)' ),
        'en_CA'   => array( 'english_name' => 'English (Canada)' ),
        'en_NZ'   => array( 'english_name' => 'English (New Zealand)' ),
        'en_IN'   => array( 'english_name' => 'English (India)' ),
        'en_IE'   => array( 'english_name' => 'English (Ireland)' ),
        'en_SG'   => array( 'english_name' => 'English (Singapore)' ),
        'en_MY'   => array( 'english_name' => 'English (Malaysia)' ),
        'en_PH'   => array( 'english_name' => 'English (Philippines)' ),
        'en_HK'   => array( 'english_name' => 'English (Hong Kong)' ),
        'en_ID'   => array( 'english_name' => 'English (Indonesia)' ),
        'en_AE'   => array( 'english_name' => 'English (United Arab Emirates)' ),
        'en_SA'   => array( 'english_name' => 'English (Saudi Arabia)' ),
        'en_PK'   => array( 'english_name' => 'English (Pakistan)' ),
        'en_KE'   => array( 'english_name' => 'English (Kenya)' ),
        'en_NG'   => array( 'english_name' => 'English (Nigeria)' ),
        'en_ZA'   => array( 'english_name' => 'English (South Africa)' ),
        'en_GH'   => array( 'english_name' => 'English (Ghana)' ),
        'en_BD'   => array( 'english_name' => 'English (Bangladesh)' ),

        // ─── 2. Mandarin Chinese (1.1B speakers) ────────────────
        'zh_Hans' => array( 'english_name' => 'Chinese (Simplified)' ),
        'zh_Hant' => array( 'english_name' => 'Chinese (Traditional)' ),
        'zh_CN'   => array( 'english_name' => 'Chinese (China)' ),
        'zh_TW'   => array( 'english_name' => 'Chinese (Taiwan)' ),
        'zh_HK'   => array( 'english_name' => 'Chinese (Hong Kong)' ),
        'zh_SG'   => array( 'english_name' => 'Chinese (Singapore)' ),
        'zh_MY'   => array( 'english_name' => 'Chinese (Malaysia)' ),

        // ─── 3. Hindi (600M speakers) ────────────────────────────
        'hi'      => array( 'english_name' => 'Hindi' ),
        'hi_IN'   => array( 'english_name' => 'Hindi (India)' ),

        // ─── 4. Spanish (560M speakers) ──────────────────────────
        'es'      => array( 'english_name' => 'Spanish' ),
        'es_ES'   => array( 'english_name' => 'Spanish (Spain)' ),
        'es_MX'   => array( 'english_name' => 'Spanish (Mexico)' ),
        'es_AR'   => array( 'english_name' => 'Spanish (Argentina)' ),
        'es_CO'   => array( 'english_name' => 'Spanish (Colombia)' ),
        'es_CL'   => array( 'english_name' => 'Spanish (Chile)' ),
        'es_PE'   => array( 'english_name' => 'Spanish (Peru)' ),
        'es_VE'   => array( 'english_name' => 'Spanish (Venezuela)' ),
        'es_EC'   => array( 'english_name' => 'Spanish (Ecuador)' ),
        'es_GT'   => array( 'english_name' => 'Spanish (Guatemala)' ),
        'es_CU'   => array( 'english_name' => 'Spanish (Cuba)' ),
        'es_DO'   => array( 'english_name' => 'Spanish (Dominican Republic)' ),
        'es_CR'   => array( 'english_name' => 'Spanish (Costa Rica)' ),
        'es_US'   => array( 'english_name' => 'Spanish (United States)' ),

        // ─── 5. French (310M speakers) ───────────────────────────
        'fr'      => array( 'english_name' => 'French' ),
        'fr_FR'   => array( 'english_name' => 'French (France)' ),
        'fr_CA'   => array( 'english_name' => 'French (Canada)' ),
        'fr_BE'   => array( 'english_name' => 'French (Belgium)' ),
        'fr_CH'   => array( 'english_name' => 'French (Switzerland)' ),
        'fr_DZ'   => array( 'english_name' => 'French (Algeria)' ),
        'fr_MA'   => array( 'english_name' => 'French (Morocco)' ),
        'fr_TN'   => array( 'english_name' => 'French (Tunisia)' ),
        'fr_SN'   => array( 'english_name' => 'French (Senegal)' ),
        'fr_CI'   => array( 'english_name' => 'French (Ivory Coast)' ),
        'fr_CM'   => array( 'english_name' => 'French (Cameroon)' ),
        'fr_CD'   => array( 'english_name' => 'French (DR Congo)' ),
        'fr_HT'   => array( 'english_name' => 'French (Haiti)' ),

        // ─── 6. Arabic (310M speakers) ───────────────────────────
        'ar'      => array( 'english_name' => 'Arabic' ),
        'ar_SA'   => array( 'english_name' => 'Arabic (Saudi Arabia)' ),
        'ar_AE'   => array( 'english_name' => 'Arabic (United Arab Emirates)' ),
        'ar_EG'   => array( 'english_name' => 'Arabic (Egypt)' ),
        'ar_IQ'   => array( 'english_name' => 'Arabic (Iraq)' ),
        'ar_JO'   => array( 'english_name' => 'Arabic (Jordan)' ),
        'ar_KW'   => array( 'english_name' => 'Arabic (Kuwait)' ),
        'ar_LB'   => array( 'english_name' => 'Arabic (Lebanon)' ),
        'ar_LY'   => array( 'english_name' => 'Arabic (Libya)' ),
        'ar_MA'   => array( 'english_name' => 'Arabic (Morocco)' ),
        'ar_OM'   => array( 'english_name' => 'Arabic (Oman)' ),
        'ar_QA'   => array( 'english_name' => 'Arabic (Qatar)' ),
        'ar_SY'   => array( 'english_name' => 'Arabic (Syria)' ),
        'ar_TN'   => array( 'english_name' => 'Arabic (Tunisia)' ),
        'ar_YE'   => array( 'english_name' => 'Arabic (Yemen)' ),
        'ar_BH'   => array( 'english_name' => 'Arabic (Bahrain)' ),
        'ar_DZ'   => array( 'english_name' => 'Arabic (Algeria)' ),
        'ar_SD'   => array( 'english_name' => 'Arabic (Sudan)' ),
        'ar_PS'   => array( 'english_name' => 'Arabic (Palestine)' ),

        // ─── 7. Bengali (270M speakers) ──────────────────────────
        'bn'      => array( 'english_name' => 'Bengali' ),
        'bn_BD'   => array( 'english_name' => 'Bengali (Bangladesh)' ),
        'bn_IN'   => array( 'english_name' => 'Bengali (India)' ),

        // ─── 8. Portuguese (260M speakers) ───────────────────────
        'pt'      => array( 'english_name' => 'Portuguese' ),
        'pt_BR'   => array( 'english_name' => 'Portuguese (Brazil)' ),
        'pt_PT'   => array( 'english_name' => 'Portuguese (Portugal)' ),
        'pt_AO'   => array( 'english_name' => 'Portuguese (Angola)' ),
        'pt_MZ'   => array( 'english_name' => 'Portuguese (Mozambique)' ),

        // ─── 9. Russian (255M speakers) ──────────────────────────
        'ru'      => array( 'english_name' => 'Russian' ),
        'ru_RU'   => array( 'english_name' => 'Russian (Russia)' ),
        'ru_BY'   => array( 'english_name' => 'Russian (Belarus)' ),
        'ru_KZ'   => array( 'english_name' => 'Russian (Kazakhstan)' ),

        // ─── 10. Urdu (230M speakers) ────────────────────────────
        'ur'      => array( 'english_name' => 'Urdu' ),
        'ur_PK'   => array( 'english_name' => 'Urdu (Pakistan)' ),
        'ur_IN'   => array( 'english_name' => 'Urdu (India)' ),


        // ─── 12. Punjabi (150M speakers) ─────────────────────────
        'pa'      => array( 'english_name' => 'Punjabi' ),
        'pa_IN'   => array( 'english_name' => 'Punjabi (India)' ),
        'pa_PK'   => array( 'english_name' => 'Punjabi (Pakistan)' ),

        // ─── 13. German (135M speakers) ──────────────────────────
        'de'      => array( 'english_name' => 'German' ),
        'de_DE'   => array( 'english_name' => 'German (Germany)' ),
        'de_AT'   => array( 'english_name' => 'German (Austria)' ),
        'de_CH'   => array( 'english_name' => 'German (Switzerland)' ),

        // ─── 14. Japanese (125M speakers) ────────────────────────
        'ja'      => array( 'english_name' => 'Japanese' ),
        'ja_JP'   => array( 'english_name' => 'Japanese (Japan)' ),

        // ─── 15. Filipino (110M speakers) ────────────────────────
        'fil'     => array( 'english_name' => 'Filipino' ),
        'fil_PH'  => array( 'english_name' => 'Filipino (Philippines)' ),

        // ─── 16. Persian (110M speakers) ─────────────────────────
        'fa'      => array( 'english_name' => 'Persian' ),
        'fa_IR'   => array( 'english_name' => 'Persian (Iran)' ),
        'fa_AF'   => array( 'english_name' => 'Dari (Afghanistan)' ),

        // ─── 17. Swahili (100M speakers) ─────────────────────────
        'sw'      => array( 'english_name' => 'Swahili' ),
        'sw_KE'   => array( 'english_name' => 'Swahili (Kenya)' ),
        'sw_TZ'   => array( 'english_name' => 'Swahili (Tanzania)' ),

        // ─── 18. Vietnamese (85M speakers) ───────────────────────
        'vi'      => array( 'english_name' => 'Vietnamese' ),
        'vi_VN'   => array( 'english_name' => 'Vietnamese (Vietnam)' ),

        // ─── 19. Turkish (85M speakers) ──────────────────────────
        'tr'      => array( 'english_name' => 'Turkish' ),
        'tr_TR'   => array( 'english_name' => 'Turkish (Turkey)' ),

        // ─── 20. Korean (80M speakers) ───────────────────────────
        'ko'      => array( 'english_name' => 'Korean' ),
        'ko_KR'   => array( 'english_name' => 'Korean (South Korea)' ),

        // ─── 21. Tamil (80M speakers) ────────────────────────────
        'ta'      => array( 'english_name' => 'Tamil' ),
        'ta_IN'   => array( 'english_name' => 'Tamil (India)' ),
        'ta_LK'   => array( 'english_name' => 'Tamil (Sri Lanka)' ),
        'ta_SG'   => array( 'english_name' => 'Tamil (Singapore)' ),
        'ta_MY'   => array( 'english_name' => 'Tamil (Malaysia)' ),

        // ─── 22. Italian (80M speakers) ──────────────────────────
        'it'      => array( 'english_name' => 'Italian' ),
        'it_IT'   => array( 'english_name' => 'Italian (Italy)' ),
        'it_CH'   => array( 'english_name' => 'Italian (Switzerland)' ),

        // ─── 23. Marathi (80M speakers) ──────────────────────────
        'mr'      => array( 'english_name' => 'Marathi' ),
        'mr_IN'   => array( 'english_name' => 'Marathi (India)' ),

        // ─── 24. Telugu (80M speakers) ───────────────────────────
        'te'      => array( 'english_name' => 'Telugu' ),
        'te_IN'   => array( 'english_name' => 'Telugu (India)' ),

        // ─── 25. Thai (70M speakers) ─────────────────────────────
        'th'      => array( 'english_name' => 'Thai' ),
        'th_TH'   => array( 'english_name' => 'Thai (Thailand)' ),

        // ─── 26. Hausa (70M speakers) ────────────────────────────
        'ha'      => array( 'english_name' => 'Hausa' ),
        'ha_NG'   => array( 'english_name' => 'Hausa (Nigeria)' ),

        // ─── 27. Gujarati (60M speakers) ─────────────────────────
        'gu'      => array( 'english_name' => 'Gujarati' ),
        'gu_IN'   => array( 'english_name' => 'Gujarati (India)' ),

        // ─── 28. Kannada (50M speakers) ──────────────────────────
        'kn'      => array( 'english_name' => 'Kannada' ),
        'kn_IN'   => array( 'english_name' => 'Kannada (India)' ),

        // ─── 29. Polish (45M speakers) ───────────────────────────
        'pl'      => array( 'english_name' => 'Polish' ),
        'pl_PL'   => array( 'english_name' => 'Polish (Poland)' ),

        // ─── 30. Ukrainian (40M speakers) ────────────────────────
        'uk'      => array( 'english_name' => 'Ukrainian' ),
        'uk_UA'   => array( 'english_name' => 'Ukrainian (Ukraine)' ),

        // ─── Malay (40M native speakers) ─────
        'ms'      => array( 'english_name' => 'Malay' ),
        'ms_MY'   => array( 'english_name' => 'Malay (Malaysia)' ),
        'ms_BN'   => array( 'english_name' => 'Malay (Brunei)' ),
        'ms_SG'   => array( 'english_name' => 'Malay (Singapore)' ),

        // ─── Hebrew (9M — retained for scholarly/religious use) ──
        'he'      => array( 'english_name' => 'Hebrew' ),
        'he_IL'   => array( 'english_name' => 'Hebrew (Israel)' ),

        // ─── Special ─────────────────────────────────────────────
        'x-default' => array( 'english_name' => 'x-default (Fallback)' ),
    );

    foreach ( $extra as $code => $data ) {
        if ( ! isset( $languages[ $code ] ) || ! isset( $languages[ $code ]['english_name'] ) ) {
            $languages[ $code ] = $data;
        }
    }

    // Remove informal/formal duplicates.
    unset( $languages['de_CH_informal'], $languages['de_DE_formal'] );

    // Sort alphabetically by english_name.
    uasort( $languages, function ( $a, $b ) {
        $na = isset( $a['english_name'] ) ? $a['english_name'] : '';
        $nb = isset( $b['english_name'] ) ? $b['english_name'] : '';
        return strcasecmp( $na, $nb );
    } );

    return $languages;
}

global $hrefmaster_languages;
$hrefmaster_languages = hrefmaster_build_language_list();

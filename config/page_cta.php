<?php

/*
|--------------------------------------------------------------------------
| Mobile sticky CTA — one button per page, worded for that page
|--------------------------------------------------------------------------
| Resolved by App\Support\PageCta from the page's slug (and blog tag).
| Order of checks: seller pages → area rules (first match wins) → legal tags → default.
|
| Area rules: 'match' is a list of slug fragments; the first rule with any fragment
| contained in the slug wins, so put more specific fragments first. 'name' is dropped
| into area_text / area_message — keep it short so the button fits one line on a phone.
*/

return [

    'whatsapp_number' => (require __DIR__ . '/contact.php')['wa'],

    'default' => 'Buy Property in Lucknow',

    // Seller guides → seller account page instead of WhatsApp
    'seller' => [
        'text'       => 'Sell Property in Lucknow',
        'url'        => '/seller/register',
        'tags'       => ['Seller Guide', 'Selling Tips'],
        'slug_match' => ['sell'],   // e.g. best-time-to-sell…, …-sellers-guide-…
    ],

    // Legal / verification articles with no specific area
    'legal' => [
        'text'    => 'Get Legal Help for Your Property',
        'message' => 'Hi, I need legal help regarding a property.',
        'tags'    => ['Legal Advice', 'Legal Guide', 'Property Law', 'Property Verification'],
    ],

    // Area guides: button and WhatsApp message built from each rule's 'name'
    'area_text'    => 'Talk to :name Expert — Free',
    'area_message' => "Hi, I read your :name guide. I'd like to talk to an expert about :name — price, availability and verification.",

    // A rule may set its own 'text' / 'message' (and 'text_hi' / 'message_hi' for slugs
    // containing "hindi") instead of the area_text / area_message template.
    'areas' => [
        ['match' => ['it-city-wellness-city'],               'name' => 'Land Pooling'],
        ['match' => ['it-city'],                             'name' => 'IT City',
            'text'       => 'Pooling Land Available — Get Rate',
            'message'    => "Hi, I read your IT City guide. I want to buy land-pooling land in IT City. Please share the rate, available size (biswa) and documents.",
            'text_hi'    => 'पूलिंग की ज़मीन उपलब्ध — रेट जानें',
            'message_hi' => "नमस्ते, मैंने आपका IT City वाला लेख पढ़ा। मुझे IT City में land pooling की ज़मीन खरीदनी है। कृपया रेट, उपलब्ध साइज़ (बिस्वा) और कागज़ात बताइए।"],
        ['match' => ['wellness-city'],                       'name' => 'Wellness City',
            'text'       => 'Pooling Land Available — Get Rate',
            'message'    => "Hi, I read your Wellness City guide. I want to buy land-pooling land in Wellness City. Please share the rate, available size (biswa) and documents.",
            'text_hi'    => 'पूलिंग की ज़मीन उपलब्ध — रेट जानें',
            'message_hi' => "नमस्ते, मैंने आपका Wellness City वाला लेख पढ़ा। मुझे Wellness City में land pooling की ज़मीन खरीदनी है। कृपया रेट, उपलब्ध साइज़ (बिस्वा) और कागज़ात बताइए।"],
        ['match' => ['omaxe'],                               'name' => 'Omaxe',
            'text'       => 'Omaxe Plots & Flats — Ask Price',
            'message'    => 'Hi, I read your Omaxe Lucknow page. I want to buy or sell a plot, villa or flat in an Omaxe project. Please share the price.'],
        ['match' => ['emaar'],                               'name' => 'Emaar',
            'text'       => 'Emaar Flats & Resale — Ask Price',
            'message'    => 'Hi, I read your Emaar Lucknow page. I want to buy or sell in Elite Oasis or Gomti Greens. Please share the price.'],
        ['match' => ['shalimar-oneworld'],                   'name' => 'Shalimar OneWorld',
            'text'       => 'Shalimar OneWorld — Ask Price',
            'message'    => 'Hi, I read your Shalimar OneWorld page. I want to buy or sell a flat or villa there. Please share the price.'],
        ['match' => ['shalimar'],                            'name' => 'Shalimar',
            'text'       => 'Shalimar Flats — Ask Price',
            'message'    => 'Hi, I read your Shalimar Lucknow page. I want to buy or sell a flat in a Shalimar project. Please share the price.'],
        ['match' => ['ai-city'],                             'name' => 'AI City'],
        ['match' => ['saumitra-vihar'],                      'name' => 'Saumitra Vihar'],
        ['match' => ['varun-vihar'],                         'name' => 'Varun Vihar'],
        ['match' => ['naimish-nagar'],                       'name' => 'Naimish Nagar'],
        ['match' => ['anant-nagar'],                         'name' => 'Anant Nagar'],
        ['match' => ['atal-nagar'],                          'name' => 'Atal Nagar'],
        ['match' => ['vashishtha-nagar'],                    'name' => 'Vashishtha Nagar'],
        ['match' => ['vrindavan-yojna', 'vrindavan-yojana'], 'name' => 'Vrindavan Yojana'],
        ['match' => ['park-view-apartment'],                 'name' => 'LDA Park View'],
        ['match' => ['lake-view-apartment'],                 'name' => 'LDA Lake View'],
        ['match' => ['narmada-apartment'],                   'name' => 'LDA Narmada'],
        ['match' => ['sardar-vallabhbhai-patel'],            'name' => 'LDA Sardar Patel'],
        ['match' => ['gomti-nagar-extension'],               'name' => 'Gomti Nagar Ext.'],
        ['match' => ['sushant-golf-city'],                   'name' => 'Sushant Golf City'],
        ['match' => ['vibhuti-khand'],                       'name' => 'Vibhuti Khand'],
        ['match' => ['sultanpur-road'],                      'name' => 'Sultanpur Road'],
        ['match' => ['kanpur-road'],                         'name' => 'Kanpur Road'],
        ['match' => ['raebareli-road'],                      'name' => 'Raebareli Road'],
        ['match' => ['kisan-path'],                          'name' => 'Kisan Path'],
        ['match' => ['mohanlalganj'],                        'name' => 'Mohanlalganj'],
        ['match' => ['bakshi-ka-talab', '-bkt-'],            'name' => 'BKT'],
    ],
];

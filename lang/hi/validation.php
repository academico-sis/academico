<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | as the size rules. Feel free to tweak each of these messages here.
    |
    */

    'accepted' => ':attribute फ़ील्ड स्वीकार किया जाना चाहिए।',
    'accepted_if' => 'जब :other का मान :value हो, तब :attribute फ़ील्ड स्वीकार किया जाना चाहिए।',
    'active_url' => ':attribute फ़ील्ड एक मान्य URL होना चाहिए।',
    'after' => ':attribute फ़ील्ड :date के बाद की तिथि होना चाहिए।',
    'after_or_equal' => ':attribute फ़ील्ड :date के बराबर या उसके बाद की तिथि होना चाहिए।',
    'alpha' => ':attribute फ़ील्ड में केवल अक्षर होने चाहिए।',
    'alpha_dash' => ':attribute फ़ील्ड में केवल अक्षर, संख्याएँ, डैश और अंडरस्कोर होने चाहिए।',
    'alpha_num' => ':attribute फ़ील्ड में केवल अक्षर और संख्याएँ होनी चाहिए।',
    'any_of' => ':attribute फ़ील्ड अमान्य है।',
    'array' => ':attribute फ़ील्ड एक ऐरे होना चाहिए।',
    'array_keys' => ':attribute फ़ील्ड में केवल निम्नलिखित कुंजियाँ होनी चाहिए: :values।',
    'ascii' => ':attribute फ़ील्ड में केवल एकल-बाइट अल्फ़ान्यूमेरिक वर्ण और प्रतीक होने चाहिए।',
    'base64' => ':attribute फ़ील्ड एक मान्य Base64 स्ट्रिंग होना चाहिए।',
    'before' => ':attribute फ़ील्ड :date से पहले की तिथि होना चाहिए।',
    'before_or_equal' => ':attribute फ़ील्ड :date के बराबर या उससे पहले की तिथि होना चाहिए।',
    'between' => [
        'array' => ':attribute फ़ील्ड में :min से :max आइटम होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :min से :max किलोबाइट के बीच होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :min से :max के बीच होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :min से :max वर्ण होने चाहिए।',
    ],
    'boolean' => ':attribute फ़ील्ड सत्य या असत्य होना चाहिए।',
    'can' => ':attribute फ़ील्ड में अनधिकृत मान है।',
    'confirmed' => ':attribute फ़ील्ड की पुष्टि मेल नहीं खाती।',
    'contains' => ':attribute फ़ील्ड में एक आवश्यक मान अनुपस्थित है।',
    'current_password' => 'पासवर्ड गलत है।',
    'date' => ':attribute फ़ील्ड एक मान्य तिथि होना चाहिए।',
    'date_equals' => ':attribute फ़ील्ड :date के बराबर तिथि होना चाहिए।',
    'date_format' => ':attribute फ़ील्ड :format प्रारूप से मेल खाना चाहिए।',
    'decimal' => ':attribute फ़ील्ड में :decimal दशमलव स्थान होने चाहिए।',
    'declined' => ':attribute फ़ील्ड अस्वीकार किया जाना चाहिए।',
    'declined_if' => 'जब :other का मान :value हो, तब :attribute फ़ील्ड अस्वीकार किया जाना चाहिए।',
    'different' => ':attribute फ़ील्ड और :other फ़ील्ड अलग-अलग होने चाहिए।',
    'digits' => ':attribute फ़ील्ड में :digits अंक होने चाहिए।',
    'digits_between' => ':attribute फ़ील्ड में :min से :max अंक होने चाहिए।',
    'dimensions' => ':attribute छवि के आयाम अमान्य हैं।',
    'distinct' => ':attribute फ़ील्ड में डुप्लिकेट मान है।',
    'doesnt_contain' => ':attribute फ़ील्ड में निम्नलिखित में से कोई भी मान नहीं होना चाहिए: :values।',
    'doesnt_end_with' => ':attribute फ़ील्ड निम्नलिखित में से किसी भी मान पर समाप्त नहीं होना चाहिए: :values।',
    'doesnt_start_with' => ':attribute फ़ील्ड निम्नलिखित में से किसी भी मान से शुरू नहीं होना चाहिए: :values।',
    'email' => ':attribute फ़ील्ड एक मान्य ईमेल पता होना चाहिए।',
    'encoding' => ':attribute फ़ील्ड :encoding में एन्कोड किया गया होना चाहिए।',
    'ends_with' => ':attribute फ़ील्ड निम्नलिखित में से किसी एक मान पर समाप्त होना चाहिए: :values।',
    'enum' => 'चयनित :attribute अमान्य है।',
    'exists' => 'चयनित :attribute अमान्य है।',
    'extensions' => ':attribute फ़ील्ड में निम्नलिखित में से एक एक्सटेंशन होना चाहिए: :values।',
    'file' => ':attribute फ़ील्ड एक फ़ाइल होना चाहिए।',
    'filled' => ':attribute फ़ील्ड में मान होना चाहिए।',
    'gt' => [
        'array' => ':attribute फ़ील्ड में :value से अधिक आइटम होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :value किलोबाइट से अधिक होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :value से बड़ा होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :value से अधिक वर्ण होने चाहिए।',
    ],
    'gte' => [
        'array' => ':attribute फ़ील्ड में :value या उससे अधिक आइटम होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :value किलोबाइट या उससे अधिक होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :value के बराबर या उससे बड़ा होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :value या उससे अधिक वर्ण होने चाहिए।',
    ],
    'hex_color' => ':attribute फ़ील्ड एक मान्य हेक्साडेसिमल रंग होना चाहिए।',
    'image' => ':attribute फ़ील्ड एक छवि होना चाहिए।',
    'in' => 'चयनित :attribute अमान्य है।',
    'in_array' => ':attribute फ़ील्ड :other में मौजूद होना चाहिए।',
    'in_array_keys' => ':attribute फ़ील्ड में निम्नलिखित में से कम से कम एक कुंजी होनी चाहिए: :values।',
    'integer' => ':attribute फ़ील्ड एक पूर्णांक होना चाहिए।',
    'ip' => ':attribute फ़ील्ड एक मान्य IP पता होना चाहिए।',
    'ipv4' => ':attribute फ़ील्ड एक मान्य IPv4 पता होना चाहिए।',
    'ipv6' => ':attribute फ़ील्ड एक मान्य IPv6 पता होना चाहिए।',
    'json' => ':attribute फ़ील्ड एक मान्य JSON स्ट्रिंग होना चाहिए।',
    'list' => ':attribute फ़ील्ड एक सूची होना चाहिए।',
    'lowercase' => ':attribute फ़ील्ड छोटे अक्षरों में होना चाहिए।',
    'lt' => [
        'array' => ':attribute फ़ील्ड में :value से कम आइटम होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :value किलोबाइट से कम होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :value से छोटा होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :value से कम वर्ण होने चाहिए।',
    ],
    'lte' => [
        'array' => ':attribute फ़ील्ड में :value से अधिक आइटम नहीं होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :value किलोबाइट या उससे कम होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :value के बराबर या उससे छोटा होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :value या उससे कम वर्ण होने चाहिए।',
    ],
    'mac_address' => ':attribute फ़ील्ड एक मान्य MAC पता होना चाहिए।',
    'max' => [
        'array' => ':attribute फ़ील्ड में :max से अधिक आइटम नहीं होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :max किलोबाइट से अधिक नहीं होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :max से बड़ा नहीं होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :max से अधिक वर्ण नहीं होने चाहिए।',
    ],
    'max_digits' => ':attribute फ़ील्ड में :max से अधिक अंक नहीं होने चाहिए।',
    'mimes' => ':attribute फ़ील्ड :values प्रकार की फ़ाइल होना चाहिए।',
    'mimetypes' => ':attribute फ़ील्ड :values प्रकार की फ़ाइल होना चाहिए।',
    'min' => [
        'array' => ':attribute फ़ील्ड में कम से कम :min आइटम होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार कम से कम :min किलोबाइट होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड कम से कम :min होना चाहिए।',
        'string' => ':attribute फ़ील्ड में कम से कम :min वर्ण होने चाहिए।',
    ],
    'min_digits' => ':attribute फ़ील्ड में कम से कम :min अंक होने चाहिए।',
    'missing' => ':attribute फ़ील्ड अनुपस्थित होना चाहिए।',
    'missing_if' => 'जब :other का मान :value हो, तब :attribute फ़ील्ड अनुपस्थित होना चाहिए।',
    'missing_unless' => 'जब तक :other का मान :value न हो, तब तक :attribute फ़ील्ड अनुपस्थित होना चाहिए।',
    'missing_with' => 'जब :values मौजूद हो, तब :attribute फ़ील्ड अनुपस्थित होना चाहिए।',
    'missing_with_all' => 'जब :values मौजूद हों, तब :attribute फ़ील्ड अनुपस्थित होना चाहिए।',
    'multiple_of' => ':attribute फ़ील्ड :value का गुणज होना चाहिए।',
    'not_in' => 'चयनित :attribute अमान्य है।',
    'not_regex' => ':attribute फ़ील्ड का प्रारूप अमान्य है।',
    'numeric' => ':attribute फ़ील्ड एक संख्या होना चाहिए।',
    'password' => [
        'letters' => ':attribute फ़ील्ड में कम से कम एक अक्षर होना चाहिए।',
        'mixed' => ':attribute फ़ील्ड में कम से कम एक बड़ा अक्षर और एक छोटा अक्षर होना चाहिए।',
        'numbers' => ':attribute फ़ील्ड में कम से कम एक संख्या होनी चाहिए।',
        'symbols' => ':attribute फ़ील्ड में कम से कम एक प्रतीक होना चाहिए।',
        'uncompromised' => 'दिए गए :attribute का मान डेटा लीक में सामने आ चुका है। कृपया कोई अन्य मान चुनें।',
    ],
    'present' => ':attribute फ़ील्ड मौजूद होना चाहिए।',
    'present_if' => 'जब :other का मान :value हो, तब :attribute फ़ील्ड मौजूद होना चाहिए।',
    'present_unless' => 'जब तक :other का मान :value न हो, तब तक :attribute फ़ील्ड मौजूद होना चाहिए।',
    'present_with' => 'जब :values मौजूद हो, तब :attribute फ़ील्ड मौजूद होना चाहिए।',
    'present_with_all' => 'जब :values मौजूद हों, तब :attribute फ़ील्ड मौजूद होना चाहिए।',
    'prohibited' => ':attribute फ़ील्ड निषिद्ध है।',
    'prohibited_if' => 'जब :other का मान :value हो, तब :attribute फ़ील्ड निषिद्ध है।',
    'prohibited_if_accepted' => 'जब :other स्वीकार किया गया हो, तब :attribute फ़ील्ड निषिद्ध है।',
    'prohibited_if_declined' => 'जब :other अस्वीकार किया गया हो, तब :attribute फ़ील्ड निषिद्ध है।',
    'prohibited_unless' => 'जब तक :other का मान :values में न हो, तब तक :attribute फ़ील्ड निषिद्ध है।',
    'prohibits' => ':attribute फ़ील्ड :other को मौजूद होने से रोकता है।',
    'regex' => ':attribute फ़ील्ड का प्रारूप अमान्य है।',
    'required' => ':attribute फ़ील्ड आवश्यक है।',
    'required_array_keys' => ':attribute फ़ील्ड में निम्नलिखित के लिए प्रविष्टियाँ होनी चाहिए: :values।',
    'required_if' => 'जब :other का मान :value हो, तब :attribute फ़ील्ड आवश्यक है।',
    'required_if_accepted' => 'जब :other स्वीकार किया गया हो, तब :attribute फ़ील्ड आवश्यक है।',
    'required_if_declined' => 'जब :other अस्वीकार किया गया हो, तब :attribute फ़ील्ड आवश्यक है।',
    'required_unless' => 'जब तक :other का मान :values में न हो, तब तक :attribute फ़ील्ड आवश्यक है।',
    'required_with' => 'जब :values मौजूद हो, तब :attribute फ़ील्ड आवश्यक है।',
    'required_with_all' => 'जब :values मौजूद हों, तब :attribute फ़ील्ड आवश्यक है।',
    'required_without' => 'जब :values मौजूद न हो, तब :attribute फ़ील्ड आवश्यक है।',
    'required_without_all' => 'जब :values में से कोई भी मौजूद न हो, तब :attribute फ़ील्ड आवश्यक है।',
    'same' => ':attribute फ़ील्ड और :other फ़ील्ड का मान समान होना चाहिए।',
    'size' => [
        'array' => ':attribute फ़ील्ड में :size आइटम होने चाहिए।',
        'file' => ':attribute फ़ील्ड का आकार :size किलोबाइट होना चाहिए।',
        'numeric' => ':attribute फ़ील्ड :size होना चाहिए।',
        'string' => ':attribute फ़ील्ड में :size वर्ण होने चाहिए।',
    ],
    'starts_with' => ':attribute फ़ील्ड निम्नलिखित में से किसी एक मान से शुरू होना चाहिए: :values।',
    'string' => ':attribute फ़ील्ड एक स्ट्रिंग होना चाहिए।',
    'timezone' => ':attribute फ़ील्ड एक मान्य समय क्षेत्र होना चाहिए।',
    'unique' => ':attribute फ़ील्ड का मान पहले से उपयोग में है।',
    'uploaded' => ':attribute फ़ील्ड अपलोड करने में विफलता हुई।',
    'uppercase' => ':attribute फ़ील्ड बड़े अक्षरों में होना चाहिए।',
    'url' => ':attribute फ़ील्ड एक मान्य URL होना चाहिए।',
    'ulid' => ':attribute फ़ील्ड एक मान्य ULID होना चाहिए।',
    'uuid' => ':attribute फ़ील्ड एक मान्य UUID होना चाहिए।',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap our attribute placeholder
    | with something more reader friendly such as "E-Mail Address" instead
    | of "email". This simply helps us make our message more expressive.
    |
    */

    'attributes' => [],

];

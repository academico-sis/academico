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

    'accepted' => 'يجب قبول الحقل :attribute.',
    'accepted_if' => 'يجب قبول الحقل :attribute عندما تكون قيمة :other هي :value.',
    'active_url' => 'يجب أن يكون الحقل :attribute رابط URL صالحًا.',
    'after' => 'يجب أن يكون الحقل :attribute تاريخًا بعد :date.',
    'after_or_equal' => 'يجب أن يكون الحقل :attribute تاريخًا بعد :date أو مساويًا له.',
    'alpha' => 'يجب أن يحتوي الحقل :attribute على حروف فقط.',
    'alpha_dash' => 'يجب أن يحتوي الحقل :attribute على حروف وأرقام وشرطات وشرطات سفلية فقط.',
    'alpha_num' => 'يجب أن يحتوي الحقل :attribute على حروف وأرقام فقط.',
    'any_of' => 'الحقل :attribute غير صالح.',
    'array' => 'يجب أن يكون الحقل :attribute مصفوفة.',
    'array_keys' => 'يجب ألا يحتوي الحقل :attribute إلا على المفاتيح التالية: :values.',
    'ascii' => 'يجب ألا يحتوي الحقل :attribute إلا على حروف وأرقام ورموز أحادية البايت.',
    'base64' => 'يجب أن يكون الحقل :attribute نصًا صالحًا بترميز Base64.',
    'before' => 'يجب أن يكون الحقل :attribute تاريخًا قبل :date.',
    'before_or_equal' => 'يجب أن يكون الحقل :attribute تاريخًا قبل :date أو مساويًا له.',
    'between' => [
        'array' => 'يجب أن يكون عدد عناصر الحقل :attribute بين :min و :max.',
        'file' => 'يجب أن يكون حجم الحقل :attribute (بالكيلوبايت) بين :min و :max.',
        'numeric' => 'يجب أن تكون قيمة الحقل :attribute بين :min و :max.',
        'string' => 'يجب أن يكون عدد أحرف الحقل :attribute بين :min و :max.',
    ],
    'boolean' => 'يجب أن تكون قيمة الحقل :attribute صحيحة أو خاطئة.',
    'can' => 'يحتوي الحقل :attribute على قيمة غير مصرّح بها.',
    'confirmed' => 'تأكيد الحقل :attribute غير مطابق.',
    'contains' => 'ينقص الحقل :attribute قيمة مطلوبة.',
    'current_password' => 'كلمة المرور غير صحيحة.',
    'date' => 'يجب أن يكون الحقل :attribute تاريخًا صالحًا.',
    'date_equals' => 'يجب أن يكون الحقل :attribute تاريخًا مساويًا لـ :date.',
    'date_format' => 'يجب أن يطابق الحقل :attribute التنسيق :format.',
    'decimal' => 'يجب أن يكون عدد المنازل العشرية في الحقل :attribute: :decimal.',
    'declined' => 'يجب رفض الحقل :attribute.',
    'declined_if' => 'يجب رفض الحقل :attribute عندما تكون قيمة :other هي :value.',
    'different' => 'يجب أن يختلف الحقل :attribute عن :other.',
    'digits' => 'يجب أن يكون عدد أرقام الحقل :attribute: :digits.',
    'digits_between' => 'يجب أن يكون عدد أرقام الحقل :attribute بين :min و :max.',
    'dimensions' => 'أبعاد الصورة في الحقل :attribute غير صالحة.',
    'distinct' => 'يحتوي الحقل :attribute على قيمة مكررة.',
    'doesnt_contain' => 'يجب ألا يحتوي الحقل :attribute على أي مما يلي: :values.',
    'doesnt_end_with' => 'يجب ألا ينتهي الحقل :attribute بأي مما يلي: :values.',
    'doesnt_start_with' => 'يجب ألا يبدأ الحقل :attribute بأي مما يلي: :values.',
    'email' => 'يجب أن يكون الحقل :attribute عنوان بريد إلكتروني صالحًا.',
    'encoding' => 'يجب أن يكون الحقل :attribute بترميز :encoding.',
    'ends_with' => 'يجب أن ينتهي الحقل :attribute بأحد ما يلي: :values.',
    'enum' => 'القيمة المحددة في الحقل :attribute غير صالحة.',
    'exists' => 'القيمة المحددة في الحقل :attribute غير صالحة.',
    'extensions' => 'يجب أن يكون امتداد الحقل :attribute أحد ما يلي: :values.',
    'file' => 'يجب أن يكون الحقل :attribute ملفًا.',
    'filled' => 'يجب أن يحتوي الحقل :attribute على قيمة.',
    'gt' => [
        'array' => 'يجب أن يكون عدد عناصر الحقل :attribute أكثر من :value.',
        'file' => 'يجب أن يكون حجم الحقل :attribute (بالكيلوبايت) أكبر من :value.',
        'numeric' => 'يجب أن تكون قيمة الحقل :attribute أكبر من :value.',
        'string' => 'يجب أن يكون عدد أحرف الحقل :attribute أكثر من :value.',
    ],
    'gte' => [
        'array' => 'يجب أن يكون عدد عناصر الحقل :attribute :value أو أكثر.',
        'file' => 'يجب أن يكون حجم الحقل :attribute (بالكيلوبايت) أكبر من :value أو مساويًا له.',
        'numeric' => 'يجب أن تكون قيمة الحقل :attribute أكبر من :value أو مساوية له.',
        'string' => 'يجب أن يكون عدد أحرف الحقل :attribute :value أو أكثر.',
    ],
    'hex_color' => 'يجب أن يكون الحقل :attribute لونًا ست عشريًا صالحًا.',
    'image' => 'يجب أن يكون الحقل :attribute صورة.',
    'in' => 'القيمة المحددة في الحقل :attribute غير صالحة.',
    'in_array' => 'يجب أن تكون قيمة الحقل :attribute موجودة في :other.',
    'in_array_keys' => 'يجب أن يحتوي الحقل :attribute على مفتاح واحد على الأقل من المفاتيح التالية: :values.',
    'integer' => 'يجب أن يكون الحقل :attribute عددًا صحيحًا.',
    'ip' => 'يجب أن يكون الحقل :attribute عنوان IP صالحًا.',
    'ipv4' => 'يجب أن يكون الحقل :attribute عنوان IPv4 صالحًا.',
    'ipv6' => 'يجب أن يكون الحقل :attribute عنوان IPv6 صالحًا.',
    'json' => 'يجب أن يكون الحقل :attribute نص JSON صالحًا.',
    'list' => 'يجب أن يكون الحقل :attribute قائمة.',
    'lowercase' => 'يجب أن يكون الحقل :attribute بأحرف صغيرة.',
    'lt' => [
        'array' => 'يجب أن يكون عدد عناصر الحقل :attribute أقل من :value.',
        'file' => 'يجب أن يكون حجم الحقل :attribute (بالكيلوبايت) أقل من :value.',
        'numeric' => 'يجب أن تكون قيمة الحقل :attribute أقل من :value.',
        'string' => 'يجب أن يكون عدد أحرف الحقل :attribute أقل من :value.',
    ],
    'lte' => [
        'array' => 'يجب ألا يزيد عدد عناصر الحقل :attribute على :value.',
        'file' => 'يجب أن يكون حجم الحقل :attribute (بالكيلوبايت) أقل من :value أو مساويًا له.',
        'numeric' => 'يجب أن تكون قيمة الحقل :attribute أقل من :value أو مساوية له.',
        'string' => 'يجب ألا يزيد عدد أحرف الحقل :attribute على :value.',
    ],
    'mac_address' => 'يجب أن يكون الحقل :attribute عنوان MAC صالحًا.',
    'max' => [
        'array' => 'يجب ألا يزيد عدد عناصر الحقل :attribute على :max.',
        'file' => 'يجب ألا يزيد حجم الحقل :attribute (بالكيلوبايت) على :max.',
        'numeric' => 'يجب ألا تزيد قيمة الحقل :attribute على :max.',
        'string' => 'يجب ألا يزيد عدد أحرف الحقل :attribute على :max.',
    ],
    'max_digits' => 'يجب ألا يزيد عدد أرقام الحقل :attribute على :max.',
    'mimes' => 'يجب أن يكون الحقل :attribute ملفًا من نوع: :values.',
    'mimetypes' => 'يجب أن يكون الحقل :attribute ملفًا من نوع: :values.',
    'min' => [
        'array' => 'يجب ألا يقل عدد عناصر الحقل :attribute عن :min.',
        'file' => 'يجب ألا يقل حجم الحقل :attribute (بالكيلوبايت) عن :min.',
        'numeric' => 'يجب ألا تقل قيمة الحقل :attribute عن :min.',
        'string' => 'يجب ألا يقل عدد أحرف الحقل :attribute عن :min.',
    ],
    'min_digits' => 'يجب ألا يقل عدد أرقام الحقل :attribute عن :min.',
    'missing' => 'يجب ألا يكون الحقل :attribute موجودًا.',
    'missing_if' => 'يجب ألا يكون الحقل :attribute موجودًا عندما تكون قيمة :other هي :value.',
    'missing_unless' => 'يجب ألا يكون الحقل :attribute موجودًا إلا إذا كانت قيمة :other هي :value.',
    'missing_with' => 'يجب ألا يكون الحقل :attribute موجودًا عند وجود :values.',
    'missing_with_all' => 'يجب ألا يكون الحقل :attribute موجودًا عند وجود :values كلها.',
    'multiple_of' => 'يجب أن تكون قيمة الحقل :attribute من مضاعفات :value.',
    'not_in' => 'القيمة المحددة في الحقل :attribute غير صالحة.',
    'not_regex' => 'تنسيق الحقل :attribute غير صالح.',
    'numeric' => 'يجب أن يكون الحقل :attribute رقمًا.',
    'password' => [
        'letters' => 'يجب أن يحتوي الحقل :attribute على حرف واحد على الأقل.',
        'mixed' => 'يجب أن يحتوي الحقل :attribute على حرف كبير وحرف صغير على الأقل.',
        'numbers' => 'يجب أن يحتوي الحقل :attribute على رقم واحد على الأقل.',
        'symbols' => 'يجب أن يحتوي الحقل :attribute على رمز واحد على الأقل.',
        'uncompromised' => 'ظهرت قيمة :attribute المدخلة في تسريب بيانات. يرجى اختيار :attribute مختلف.',
    ],
    'present' => 'يجب أن يكون الحقل :attribute موجودًا.',
    'present_if' => 'يجب أن يكون الحقل :attribute موجودًا عندما تكون قيمة :other هي :value.',
    'present_unless' => 'يجب أن يكون الحقل :attribute موجودًا إلا إذا كانت قيمة :other هي :value.',
    'present_with' => 'يجب أن يكون الحقل :attribute موجودًا عند وجود :values.',
    'present_with_all' => 'يجب أن يكون الحقل :attribute موجودًا عند وجود :values كلها.',
    'prohibited' => 'الحقل :attribute محظور.',
    'prohibited_if' => 'الحقل :attribute محظور عندما تكون قيمة :other هي :value.',
    'prohibited_if_accepted' => 'الحقل :attribute محظور عند قبول :other.',
    'prohibited_if_declined' => 'الحقل :attribute محظور عند رفض :other.',
    'prohibited_unless' => 'الحقل :attribute محظور إلا إذا كانت قيمة :other ضمن :values.',
    'prohibits' => 'الحقل :attribute يمنع وجود :other.',
    'regex' => 'تنسيق الحقل :attribute غير صالح.',
    'required' => 'الحقل :attribute مطلوب.',
    'required_array_keys' => 'يجب أن يحتوي الحقل :attribute على قيم لكل من: :values.',
    'required_if' => 'الحقل :attribute مطلوب عندما تكون قيمة :other هي :value.',
    'required_if_accepted' => 'الحقل :attribute مطلوب عند قبول :other.',
    'required_if_declined' => 'الحقل :attribute مطلوب عند رفض :other.',
    'required_unless' => 'الحقل :attribute مطلوب إلا إذا كانت قيمة :other ضمن :values.',
    'required_with' => 'الحقل :attribute مطلوب عند وجود :values.',
    'required_with_all' => 'الحقل :attribute مطلوب عند وجود :values كلها.',
    'required_without' => 'الحقل :attribute مطلوب عند عدم وجود :values.',
    'required_without_all' => 'الحقل :attribute مطلوب عند عدم وجود أي من :values.',
    'same' => 'يجب أن يطابق الحقل :attribute :other.',
    'size' => [
        'array' => 'يجب أن يكون عدد عناصر الحقل :attribute: :size.',
        'file' => 'يجب أن يكون حجم الحقل :attribute (بالكيلوبايت): :size.',
        'numeric' => 'يجب أن تكون قيمة الحقل :attribute: :size.',
        'string' => 'يجب أن يكون عدد أحرف الحقل :attribute: :size.',
    ],
    'starts_with' => 'يجب أن يبدأ الحقل :attribute بأحد ما يلي: :values.',
    'string' => 'يجب أن يكون الحقل :attribute نصًا.',
    'timezone' => 'يجب أن يكون الحقل :attribute منطقة زمنية صالحة.',
    'unique' => 'قيمة الحقل :attribute مستخدمة بالفعل.',
    'uploaded' => 'تعذّر رفع الحقل :attribute.',
    'uppercase' => 'يجب أن يكون الحقل :attribute بأحرف كبيرة.',
    'url' => 'يجب أن يكون الحقل :attribute رابط URL صالحًا.',
    'ulid' => 'يجب أن يكون الحقل :attribute معرّف ULID صالحًا.',
    'uuid' => 'يجب أن يكون الحقل :attribute معرّف UUID صالحًا.',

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

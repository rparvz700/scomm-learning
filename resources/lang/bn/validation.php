<?php

/*
 * Bangla validation messages: the messages users meet most often. Anything not listed here falls back to
 * English automatically (fallback_locale). Native-speaker review recommended.
 */
return [
    'accepted' => ':attribute গ্রহণ করতে হবে।',
    'confirmed' => ':attribute নিশ্চিতকরণ মিলছে না।',
    'current_password' => 'পাসওয়ার্ডটি সঠিক নয়।',
    'different' => ':attribute ও :other আলাদা হতে হবে।',
    'email' => ':attribute একটি সঠিক ই-মেইল ঠিকানা হতে হবে।',
    'exists' => 'নির্বাচিত :attribute সঠিক নয়।',
    'file' => ':attribute একটি ফাইল হতে হবে।',
    'image' => ':attribute একটি ছবি হতে হবে।',
    'in' => 'নির্বাচিত :attribute সঠিক নয়।',
    'integer' => ':attribute একটি পূর্ণসংখ্যা হতে হবে।',
    'max' => [
        'numeric' => ':attribute :max এর বেশি হতে পারবে না।',
        'file' => ':attribute :max কিলোবাইটের বেশি হতে পারবে না।',
        'string' => ':attribute :max টি অক্ষরের বেশি হতে পারবে না।',
        'array' => ':attribute এ :max টির বেশি আইটেম থাকতে পারবে না।',
    ],
    'min' => [
        'numeric' => ':attribute কমপক্ষে :min হতে হবে।',
        'file' => ':attribute কমপক্ষে :min কিলোবাইট হতে হবে।',
        'string' => ':attribute কমপক্ষে :min টি অক্ষরের হতে হবে।',
        'array' => ':attribute এ কমপক্ষে :min টি আইটেম থাকতে হবে।',
    ],
    'numeric' => ':attribute একটি সংখ্যা হতে হবে।',
    'required' => ':attribute দেওয়া আবশ্যক।',
    'string' => ':attribute একটি লেখা হতে হবে।',
    'unique' => ':attribute আগেই নেওয়া হয়েছে।',
    'url' => ':attribute একটি সঠিক ইউআরএল হতে হবে।',

    'password' => [
        'letters' => ':attribute এ কমপক্ষে একটি অক্ষর থাকতে হবে।',
        'mixed' => ':attribute এ কমপক্ষে একটি বড় হাতের ও একটি ছোট হাতের অক্ষর থাকতে হবে।',
        'numbers' => ':attribute এ কমপক্ষে একটি সংখ্যা থাকতে হবে।',
        'symbols' => ':attribute এ কমপক্ষে একটি চিহ্ন থাকতে হবে।',
    ],

    'attributes' => [
        'name' => 'নাম',
        'email' => 'ই-মেইল',
        'password' => 'পাসওয়ার্ড',
        'password_confirmation' => 'পাসওয়ার্ড নিশ্চিতকরণ',
        'old_password' => 'বর্তমান পাসওয়ার্ড',
        'new_password' => 'নতুন পাসওয়ার্ড',
        'title' => 'শিরোনাম',
        'description' => 'বিবরণ',
    ],
];

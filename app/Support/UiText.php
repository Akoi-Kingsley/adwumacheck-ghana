<?php

namespace App\Support;

class UiText
{
    /**
     * Simple English / Twi UI label helper for Ghanaian accessibility.
     */
    public static function get(string $key, ?string $locale = null): string
    {
        $lang = $locale ?? session('adwuma_locale', 'en');

        $dictionary = [
            'en' => [
                'find_artisans' => 'Find Artisans',
                'my_jobs' => 'My Jobs',
                'my_bookings' => 'My Jobs',
                'assigned_jobs' => 'My Jobs',
                'join_as_artisan' => 'Join as Artisan',
                'saved_addresses' => 'My Addresses',
                'momo_wallet' => 'MoMo Wallet',
                'admin_vetting' => 'Operations',
                'sign_in' => 'Sign In',
                'create_account' => 'Join Free',
                'log_out' => 'Log Out',
                'hero_title' => 'Trusted Local Artisans, Safe Payment.',
                'hero_sub' => 'Book ID-checked plumbers, electricians, and repair pros in Cape Coast, Accra, and Central Region. Your money is only released when you confirm the work is done.',
                'service_area' => 'Where are you?',
                'trade_category' => 'What needs fixing?',
                'keyword' => 'Search',
                'available_now' => 'Available Today',
                'filter' => 'Search',
                'reset' => 'Reset',
                'book_escrow' => 'Book Now',
                'data_saver' => 'Data Saver',
            ],
            'tw' => [
                'find_artisans' => 'Hwehwɛ Adwumayɛfo',
                'my_jobs' => 'Me Adwuma',
                'my_bookings' => 'Me Adwuma',
                'assigned_jobs' => 'Me Adwuma',
                'join_as_artisan' => 'Bɛyɛ Adwumayɛni',
                'saved_addresses' => 'Me Beae',
                'momo_wallet' => 'MoMo Sika',
                'admin_vetting' => 'Operations',
                'sign_in' => 'Kɔ Mu',
                'create_account' => 'Bue Akauntu',
                'log_out' => 'Fi Mu',
                'hero_title' => 'Adwumayɛfo Nokwafo, Sika Bammɔ.',
                'hero_sub' => 'Frɛ adwumayɛfo a yɛahwɛ wɔn Ghana Card wɔ Cape Coast, Accra, ne Central Region. Yɛremfa wo sika mma kosi sɛ adwuma no bɛyɛ yiye.',
                'service_area' => 'Wo wɔ he?',
                'trade_category' => 'Dɛn na ɛhia siesie?',
                'keyword' => 'Hwehwɛ',
                'available_now' => 'Wɔwɔ Hɔ Ɛnnɛ',
                'filter' => 'Hwehwɛ',
                'reset' => 'San Hyɛ Ase',
                'book_escrow' => 'Frɛ Seesei',
                'data_saver' => 'Data Sie',
            ],
        ];

        return $dictionary[$lang][$key] ?? $dictionary['en'][$key] ?? $key;
    }
}

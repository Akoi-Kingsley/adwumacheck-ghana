<?php

namespace Database\Seeders;

use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AdwumaCheckDemoSeeder extends Seeder
{
    /**
     * Seed AdwumaCheck Ghana demo accounts and 32 ID-checked artisans across
     * Cape Coast/Central, Accra/Tema, Kumasi, Takoradi, Koforidua, Ho, and Tamale
     * covering all 16 everyday trades idempotently.
     */
    public function run(): void
    {
        $tradesConfig = config('adwuma.trades', []);

        // 1. Admin Account (loaded strictly from environment; never hardcoded in Git)
        $adminEmail = trim((string) (env('ADMIN_EMAIL') ?: config('adwuma.admin_email', 'akoikingsley19@gmail.com')));
        $adminPassword = (string) (env('ADMIN_PASSWORD') ?: config('adwuma.admin_password', ''));

        if ($adminPassword === '') {
            if (app()->environment('production')) {
                throw new RuntimeException('ADMIN_PASSWORD must be configured in the environment before seeding in production.');
            }

            $adminPassword = Str::random(24);
        }

        User::query()->updateOrCreate(
            ['email' => strtolower($adminEmail)],
            [
                'name' => 'Kingsley Akoi (Operations Lead)',
                'phone' => '+233200000001',
                'password' => Hash::make($adminPassword),
                'role' => User::ROLE_ADMIN,
                'reliability_score' => 100.00,
                'email_verified_at' => now(),
            ]
        );

        // 2. Sample Customer Account
        User::query()->updateOrCreate(
            ['email' => 'customer@adwumacheck.gh'],
            [
                'name' => 'Kofi Mensah',
                'phone' => '+233244100200',
                'password' => Hash::make('Password123!'),
                'role' => User::ROLE_CUSTOMER,
                'reliability_score' => 100.00,
                'email_verified_at' => now(),
            ]
        );

        // 3. 32 ID-Checked Artisans covering all 16 trades across Ghana's 5 regional hubs
        $verifiedArtisans = [
            // --- Cape Coast & Central Region (14) ---
            [
                'name' => 'Kwesi Boateng',
                'email' => 'kwesi.plumbing@adwumacheck.gh',
                'phone' => '+233244201001',
                'reliability_score' => 98.50,
                'trade' => 'Plumbing & Water Systems',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Ayensu',
                'ghana_card_number' => 'GHA-712045891-1',
                'momo_provider' => 'mtn_momo',
                'bio' => '11 years handling polytank pressure pumps, hostel plumbing, PPR pipe repairs, and bathroom fittings around UCC Ayensu and Amamoma.',
            ],
            [
                'name' => 'Ekow Essien',
                'email' => 'ekow.electrical@adwumacheck.gh',
                'phone' => '+233544201002',
                'reliability_score' => 99.00,
                'trade' => 'Electrical & Solar Works',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Amamoma',
                'ghana_card_number' => 'GHA-712045892-2',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Energy Commission certified domestic electrician specialising in DB board troubleshooting, inverter/solar changeovers, and safe house rewiring.',
            ],
            [
                'name' => 'Yaw Osei-Tutu',
                'email' => 'yaw.carpentry@adwumacheck.gh',
                'phone' => '+233243201004',
                'reliability_score' => 96.50,
                'trade' => 'Carpentry & Furniture Works',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Pedu',
                'ghana_card_number' => 'GHA-712045894-4',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Master joiner for wooden security doors, mortise lock replacements, fitted kitchen cabinets, and wardrobe repairs across Pedu and Abura.',
            ],
            [
                'name' => 'Fiifi Quansah',
                'email' => 'fiifi.dstv@adwumacheck.gh',
                'phone' => '+233548201008',
                'reliability_score' => 98.90,
                'trade' => 'DSTV / MultiTV Dish & Smart TV Mounting',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Science / Old Site',
                'ghana_card_number' => 'GHA-712045898-8',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Digital satellite meter alignment for DSTV and MultiTV, neat smart TV wall-bracket mounting, and extra-view setups around UCC Science and Ola.',
            ],
            [
                'name' => 'Kobby Mensah-Bonsu',
                'email' => 'kobby.ac@adwumacheck.gh',
                'phone' => '+233241201011',
                'reliability_score' => 97.40,
                'trade' => 'AC, Fridge & Home Appliance Repair',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Kwapro',
                'ghana_card_number' => 'GHA-712045901-1',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Fast split AC servicing, fridge thermostat swaps, and hostel microwave repairs around Kwapro and UCC North Campus.',
            ],
            [
                'name' => 'Mensa Paintsil',
                'email' => 'mensa.painting@adwumacheck.gh',
                'phone' => '+233502201012',
                'reliability_score' => 98.10,
                'trade' => 'Painting & Interior Decoration',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Apeosika',
                'ghana_card_number' => 'GHA-712045902-2',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Clean hostel and apartment repainting, damp-wall skimming, and feature walls across Apeosika and School Bus Road.',
            ],
            [
                'name' => 'Nana Kobina Arhin',
                'email' => 'kobina.tiling@adwumacheck.gh',
                'phone' => '+233245201013',
                'reliability_score' => 97.90,
                'trade' => 'Tiling, Masonry & POP Ceiling Works',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Abura',
                'ghana_card_number' => 'GHA-712045903-3',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Bathroom tile regrouting, lifted floor tile re-fixing, and neat POP ceiling patch repairs in Abura and Kakumdo.',
            ],
            [
                'name' => 'Joseph Eshun',
                'email' => 'joseph.welding@adwumacheck.gh',
                'phone' => '+233276201014',
                'reliability_score' => 98.30,
                'trade' => 'Welding, Metalwork & Security Gates',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Elmina / Third Ridge',
                'ghana_card_number' => 'GHA-712045904-4',
                'momo_provider' => 'at_money',
                'bio' => 'Coastal anti-rust metal gate welding, burglar-proof bar reinforcement, and polytank steel stand repairs across Elmina and Third Ridge.',
            ],
            [
                'name' => 'Kojo Baidoo',
                'email' => 'kojo.welding@adwumacheck.gh',
                'phone' => '+233246201007',
                'reliability_score' => 97.00,
                'trade' => 'Welding, Metalwork & Security Gates',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Mankessim',
                'ghana_card_number' => 'GHA-712045897-7',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Mobile arc welder repairing sliding compound gates, burglar-proof bars, polytank metal stands, and reinforced padlock boxes in Mankessim.',
            ],
            [
                'name' => 'Selorm Agbeko',
                'email' => 'selorm.fumigation@adwumacheck.gh',
                'phone' => '+233277201009',
                'reliability_score' => 98.00,
                'trade' => 'Fumigation & Deep Pest Control',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Winneba (UEW Campus Area)',
                'ghana_card_number' => 'GHA-712045899-9',
                'momo_provider' => 'at_money',
                'bio' => 'EPA-compliant low-odour bedbug, cockroach, termite, and compound mosquito control for homes and student hostels around Winneba UEW.',
            ],
            [
                'name' => 'Francis Acquah',
                'email' => 'francis.carpentry@adwumacheck.gh',
                'phone' => '+233242201018',
                'reliability_score' => 97.50,
                'trade' => 'Carpentry & Furniture Works',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Agona Swedru',
                'ghana_card_number' => 'GHA-712045908-8',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Door locksets, mosquito net frames, wardrobe hinges, and sturdy household woodwork across Agona Swedru and Apam.',
            ],
            [
                'name' => 'Stephen Amoah',
                'email' => 'stephen.mechanic@adwumacheck.gh',
                'phone' => '+233543201019',
                'reliability_score' => 98.10,
                'trade' => 'Auto-Mechanic & Mobile Car Diagnostics',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Twifo Praso',
                'ghana_card_number' => 'GHA-712045909-9',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Mobile OBD-II scanning, roadside battery/alternator rescues, radiator overheating fixes, and brake servicing in Twifo Praso and Assin Fosu.',
            ],
            [
                'name' => 'Kweku Appiah',
                'email' => 'kweku.dstv@adwumacheck.gh',
                'phone' => '+233509201020',
                'reliability_score' => 98.60,
                'trade' => 'DSTV / MultiTV Dish & Smart TV Mounting',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Winneba (UEW Campus Area)',
                'ghana_card_number' => 'GHA-712045910-0',
                'momo_provider' => 'telecel_cash',
                'bio' => 'DSTV/MultiTV signal meter alignment, LNB swaps, and level Smart TV wall mounting across Winneba, Apam, and Mankessim.',
            ],
            [
                'name' => 'Efua Bentil',
                'email' => 'efua.cleaning@adwumacheck.gh',
                'phone' => '+233248201021',
                'reliability_score' => 99.10,
                'trade' => 'Deep Cleaning & Sofa Washing',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Saltpond',
                'ghana_card_number' => 'GHA-712045911-1',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Detailed house and hostel deep cleaning, sofa foam washing, and post-building scrub-downs across Saltpond, Anomabo, and Cape Coast.',
            ],

            // --- Greater Accra & Tema (10) ---
            [
                'name' => 'Nii Lante Lamptey',
                'email' => 'nii.acfridge@adwumacheck.gh',
                'phone' => '+233208201003',
                'reliability_score' => 97.80,
                'trade' => 'AC, Fridge & Home Appliance Repair',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'East Legon',
                'ghana_card_number' => 'GHA-712045893-3',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Split AC servicing, gas leak diagnostics, inverter fridge compressor repairs, and washing machine maintenance across East Legon and Madina.',
            ],
            [
                'name' => 'Isaac Tetteh',
                'email' => 'isaac.tiling@adwumacheck.gh',
                'phone' => '+233554201005',
                'reliability_score' => 98.20,
                'trade' => 'Tiling, Masonry & POP Ceiling Works',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Dansoman',
                'ghana_card_number' => 'GHA-712045895-5',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Precision porcelain floor tiling, bathroom waterproofing/regrouting, and neat POP ceiling patch repairs throughout Dansoman and Weija.',
            ],
            [
                'name' => 'Ama Serwaa Addo',
                'email' => 'ama.painting@adwumacheck.gh',
                'phone' => '+233501201006',
                'reliability_score' => 99.40,
                'trade' => 'Painting & Interior Decoration',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Spintex',
                'ghana_card_number' => 'GHA-712045896-6',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Clean interior skimming, damp-wall treatment, accent walls, and tidy apartment repainting with zero floor mess along Spintex and Tema.',
            ],
            [
                'name' => 'Abdulai Fuseini',
                'email' => 'abdulai.mechanic@adwumacheck.gh',
                'phone' => '+233249201010',
                'reliability_score' => 97.60,
                'trade' => 'Auto-Mechanic & Mobile Car Diagnostics',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Kasoa (CP / Millennium City)',
                'ghana_card_number' => 'GHA-712045900-0',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Mobile OBD-II computerized diagnostics, no-start rescues, brake pads, alternators, and cooling system repairs across Kasoa and McCarthy Hill.',
            ],
            [
                'name' => 'Gideon Mensah-Klu',
                'email' => 'gideon.electrical@adwumacheck.gh',
                'phone' => '+233541201015',
                'reliability_score' => 98.70,
                'trade' => 'Electrical & Solar Works',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Madina',
                'ghana_card_number' => 'GHA-712045905-5',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Certified residential electrical troubleshooting, ECG breaker replacements, solar inverter wiring, and water heaters in Madina and Adenta.',
            ],
            [
                'name' => 'Emmanuel Nartey',
                'email' => 'emmanuel.plumbing@adwumacheck.gh',
                'phone' => '+233247201016',
                'reliability_score' => 98.00,
                'trade' => 'Plumbing & Water Systems',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Tema (Communities 1–25)',
                'ghana_card_number' => 'GHA-712045906-6',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Overhead polytank float valves, booster pumps, blocked kitchen drains, and concealed PPR leak fixes across Tema Communities 1–25 and Lashibi.',
            ],
            [
                'name' => 'Richmond Torgbor',
                'email' => 'richmond.fumigation@adwumacheck.gh',
                'phone' => '+233559201017',
                'reliability_score' => 98.80,
                'trade' => 'Fumigation & Deep Pest Control',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Dansoman',
                'ghana_card_number' => 'GHA-712045907-7',
                'momo_provider' => 'mtn_momo',
                'bio' => 'EPA-Ghana certified cockroach gel baiting, odourless bedroom bedbug treatment, and compound mosquito misting in Dansoman and Odorkor.',
            ],
            [
                'name' => 'Tetteh Quaye',
                'email' => 'tetteh.generator@adwumacheck.gh',
                'phone' => '+233207201022',
                'reliability_score' => 98.40,
                'trade' => 'Generator & Inverter Repair',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Adenta',
                'ghana_card_number' => 'GHA-712045912-2',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Petrol and diesel generator servicing, carburettor tuning, AVR voltage repairs, and home inverter battery swaps in Adenta, Madina, and East Legon.',
            ],
            [
                'name' => 'Samuel Kumi',
                'email' => 'samuel.cctv@adwumacheck.gh',
                'phone' => '+233546201023',
                'reliability_score' => 98.90,
                'trade' => 'CCTV & Electric Fence Security',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Haatso',
                'ghana_card_number' => 'GHA-712045913-3',
                'momo_provider' => 'mtn_momo',
                'bio' => 'HD home CCTV camera installations, phone remote monitoring setup, electric fence energizer troubleshooting, and gate intercoms across Haatso and Dome.',
            ],
            [
                'name' => 'Abena Oforiwaa',
                'email' => 'abena.cleaning@adwumacheck.gh',
                'phone' => '+233504201024',
                'reliability_score' => 99.30,
                'trade' => 'Deep Cleaning & Sofa Washing',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Osu',
                'ghana_card_number' => 'GHA-712045914-4',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Machine sofa and mattress stain extraction, apartment deep cleaning, and washroom descaling across Osu, East Legon, and Teshie.',
            ],

            // --- Kumasi & Ashanti Region (3) ---
            [
                'name' => 'Kwadwo Asamoah',
                'email' => 'kwadwo.generator@adwumacheck.gh',
                'phone' => '+233244201025',
                'reliability_score' => 98.60,
                'trade' => 'Generator & Inverter Repair',
                'corridor' => 'Kumasi & Ashanti Region',
                'primary_area' => 'KNUST / Ayeduase',
                'ghana_card_number' => 'GHA-712045915-5',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Fast home and hostel generator no-start fixes, routine oil servicing, and lithium/tubular inverter backup checks around KNUST Ayeduase and Tech Junction.',
            ],
            [
                'name' => 'Nana Yaw Boakye',
                'email' => 'nanayaw.glazing@adwumacheck.gh',
                'phone' => '+233552201026',
                'reliability_score' => 98.20,
                'trade' => 'Aluminium Glazing & Sliding Windows',
                'corridor' => 'Kumasi & Ashanti Region',
                'primary_area' => 'Adum',
                'ghana_card_number' => 'GHA-712045916-6',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Sliding window glass replacement, heavy-duty door rollers, neat mosquito net re-meshing, and aluminium casement frames across Adum, Bantama, and Asafo.',
            ],
            [
                'name' => 'Yaw Antwi',
                'email' => 'yaw.borehole@adwumacheck.gh',
                'phone' => '+233249201027',
                'reliability_score' => 98.80,
                'trade' => 'Borehole & Polytank Pump Works',
                'corridor' => 'Kumasi & Ashanti Region',
                'primary_area' => 'Ahodwo',
                'ghana_card_number' => 'GHA-712045917-7',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Submersible borehole pump servicing, upstairs booster pressure setups, automatic float switches, and hygienic polytank washing in Ahodwo and Nhyiaeso.',
            ],

            // --- Sekondi-Takoradi & Western (2) ---
            [
                'name' => 'Ebo Cudjoe',
                'email' => 'ebo.glazing@adwumacheck.gh',
                'phone' => '+233205201028',
                'reliability_score' => 98.10,
                'trade' => 'Aluminium Glazing & Sliding Windows',
                'corridor' => 'Sekondi-Takoradi & Western',
                'primary_area' => 'Takoradi Market Circle',
                'ghana_card_number' => 'GHA-712045918-8',
                'momo_provider' => 'telecel_cash',
                'bio' => 'Rust-resistant coastal aluminium sliding windows, jammed patio door rollers, glass pane fitting, and mosquito net repairs across Takoradi and Sekondi.',
            ],
            [
                'name' => 'Kobina Dadzie',
                'email' => 'kobina.roofing@adwumacheck.gh',
                'phone' => '+233246201029',
                'reliability_score' => 97.90,
                'trade' => 'Roofing & Leak Repairs',
                'corridor' => 'Sekondi-Takoradi & Western',
                'primary_area' => 'Anaji',
                'ghana_card_number' => 'GHA-712045919-9',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Rainy-season roof leak tracing, waterproof flashing, loose Aluzinc sheet fastening, and rain gutter repairs in Anaji, Effiakuma, and Beach Road.',
            ],

            // --- Eastern, Volta & Northern Hubs (3) ---
            [
                'name' => 'Daniel Asiedu',
                'email' => 'daniel.cctv@adwumacheck.gh',
                'phone' => '+233547201030',
                'reliability_score' => 98.50,
                'trade' => 'CCTV & Electric Fence Security',
                'corridor' => 'Eastern, Volta & Northern Hubs',
                'primary_area' => 'Koforidua',
                'ghana_card_number' => 'GHA-712045920-0',
                'momo_provider' => 'mtn_momo',
                'bio' => '4-camera and 8-camera home CCTV installations, electric fence alarm fixes, and gate video intercoms across Koforidua and Nsawam.',
            ],
            [
                'name' => 'Edem Klutse',
                'email' => 'edem.borehole@adwumacheck.gh',
                'phone' => '+233278201031',
                'reliability_score' => 98.70,
                'trade' => 'Borehole & Polytank Pump Works',
                'corridor' => 'Eastern, Volta & Northern Hubs',
                'primary_area' => 'Ho',
                'ghana_card_number' => 'GHA-712045921-1',
                'momo_provider' => 'at_money',
                'bio' => 'Borehole submersible pump replacement, new Polytank tower piping, water filter servicing, and strong pressure booster pumps in Ho, Hohoe, and Sogakope.',
            ],
            [
                'name' => 'Alhassan Iddrisu',
                'email' => 'alhassan.roofing@adwumacheck.gh',
                'phone' => '+233243201032',
                'reliability_score' => 98.30,
                'trade' => 'Roofing & Leak Repairs',
                'corridor' => 'Eastern, Volta & Northern Hubs',
                'primary_area' => 'Tamale',
                'ghana_card_number' => 'GHA-712045922-2',
                'momo_provider' => 'mtn_momo',
                'bio' => 'Wind-damaged roof sheet re-fastening, rain leak sealing, ceiling dampness proofing, and broken rain gutter repairs across Tamale and Sunyani.',
            ],
        ];

        foreach ($verifiedArtisans as $data) {
            $tradeMeta = $tradesConfig[$data['trade']];

            $user = User::query()->updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('Password123!'),
                    'role' => User::ROLE_ARTISAN,
                    'reliability_score' => $data['reliability_score'],
                    'email_verified_at' => now(),
                ]
            );

            ArtisanProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'trade' => $data['trade'],
                    'corridor' => $data['corridor'],
                    'primary_area' => $data['primary_area'],
                    'ghana_card_number' => $data['ghana_card_number'],
                    'vetting_status' => ArtisanProfile::STATUS_VERIFIED,
                    'bio' => $data['bio'],
                    'starting_price_ghs' => $tradeMeta['starting_price_ghs'],
                    'max_estimate_ghs' => $tradeMeta['max_estimate_ghs'],
                    'whats_included' => $tradeMeta['whats_included'],
                    'is_available' => true,
                    'momo_provider' => $data['momo_provider'],
                    'momo_number' => $data['phone'],
                    'momo_account_name' => $data['name'],
                ]
            );
        }

        // 4. Sample Pending Artisans for the /admin Ghana Card Vetting Queue
        $pendingArtisans = [
            [
                'name' => 'Bright Cobbinah',
                'email' => 'bright.pending@adwumacheck.gh',
                'phone' => '+233540301011',
                'trade' => 'Electrical & Solar Works',
                'corridor' => 'Cape Coast & Central Region',
                'primary_area' => 'Kakumdo',
                'ghana_card_number' => 'GHA-729018445-3',
                'bio' => '6 years doing solar backup installations, ceiling fans, and prepaid sub-meter wiring in Kakumdo and Abura.',
            ],
            [
                'name' => 'Daniel Ofori',
                'email' => 'daniel.pending@adwumacheck.gh',
                'phone' => '+233558301012',
                'trade' => 'Plumbing & Water Systems',
                'corridor' => 'Greater Accra & Tema',
                'primary_area' => 'Madina',
                'ghana_card_number' => 'GHA-718442910-8',
                'bio' => 'Experienced residential plumber handling WC cisterns, blocked drains, and polytank connections in Madina and Adenta.',
            ],
        ];

        foreach ($pendingArtisans as $data) {
            $tradeMeta = $tradesConfig[$data['trade']];

            $user = User::query()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'password' => Hash::make('Password123!'),
                    'role' => User::ROLE_ARTISAN,
                    'reliability_score' => 100.00,
                    'email_verified_at' => now(),
                ]
            );

            $profile = ArtisanProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'trade' => $data['trade'],
                    'corridor' => $data['corridor'],
                    'primary_area' => $data['primary_area'],
                    'ghana_card_number' => $data['ghana_card_number'],
                    'vetting_status' => ArtisanProfile::STATUS_PENDING,
                    'bio' => $data['bio'],
                    'starting_price_ghs' => $tradeMeta['starting_price_ghs'],
                    'max_estimate_ghs' => $tradeMeta['max_estimate_ghs'],
                    'whats_included' => $tradeMeta['whats_included'],
                    'is_available' => true,
                ]
            );

            if ($profile->corridor !== $data['corridor']) {
                $profile->update(['corridor' => $data['corridor']]);
            }
        }
    }
}

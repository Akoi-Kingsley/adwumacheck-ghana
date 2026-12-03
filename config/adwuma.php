<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform Escrow Fee Rate
    |--------------------------------------------------------------------------
    | Percentage held as AdwumaCheck escrow service & verification fee.
    */
    'platform_fee_rate' => 0.10,
    'callout_fee_ghs' => 20.00,
    'no_show_grace_hours' => 2,
    'no_show_reliability_penalty' => 10.00,
    'dispute_sla_hours' => 24,
    'backup_retention_days' => 14,
    'private_files_disk' => env('PRIVATE_FILES_DISK', 'private'),

    /*
    |--------------------------------------------------------------------------
    | Admin Seeder Account (Loaded from Environment)
    |--------------------------------------------------------------------------
    */
    'admin_email' => env('ADMIN_EMAIL', 'akoikingsley19@gmail.com'),
    'admin_password' => env('ADMIN_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Default Map Center Coordinates (Cape Coast & Central Region)
    |--------------------------------------------------------------------------
    */
    'default_coordinates' => [
        'lat' => 5.1155,
        'lng' => -1.2870,
        'zoom' => 13,
    ],

    /*
    |--------------------------------------------------------------------------
    | Grouped Ghanaian Service Areas by Region / Hub
    |--------------------------------------------------------------------------
    */
    'corridors' => [
        'Cape Coast & Central Region' => [
            'Ayensu',
            'Amamoma',
            'Kwapro',
            'Apeosika',
            'Science / Old Site',
            'School Bus Road',
            'Pedu',
            'Abura',
            'Ola',
            'Kakumdo',
            'Ekon',
            'Kotokuraba',
            'Bakaano',
            'Elmina / Third Ridge',
            'Saltpond',
            'Anomabo',
            'Mankessim',
            'Winneba (UEW Campus Area)',
            'Apam',
            'Agona Swedru',
            'Assin Fosu',
            'Dunkwa-on-Offin',
            'Twifo Praso',
            'Twifo Nyamebekyere',
        ],
        'Greater Accra & Tema' => [
            'East Legon',
            'Madina',
            'Adenta',
            'Haatso',
            'Spintex',
            'Osu',
            'Dansoman',
            'Kaneshie',
            'Odorkor',
            'Awoshie',
            'Gbawe',
            'Weija',
            'McCarthy Hill',
            'Kasoa (CP / Millennium City)',
            'Dome',
            'Taifa',
            'New Achimota',
            'Teshie',
            'Nungua',
            'Lashibi',
            'Sakumono',
            'Tema (Communities 1–25)',
            'Ashaiman',
            'Dodowa',
        ],
        'Kumasi & Ashanti Region' => [
            'KNUST / Ayeduase',
            'Tech Junction',
            'Adum',
            'Bantama',
            'Asafo',
            'Suame Magazine',
            'Tafo',
            'Ahodwo',
            'Nhyiaeso',
            'Ejisu',
            'Obuasi',
        ],
        'Sekondi-Takoradi & Western' => [
            'Takoradi Market Circle',
            'Effiakuma',
            'Sekondi',
            'Anaji',
            'Beach Road',
            'Tarkwa',
        ],
        'Eastern, Volta & Northern Hubs' => [
            'Koforidua',
            'Nsawam',
            'Nkawkaw',
            'Akim Oda',
            'Ho',
            'Hohoe',
            'Sogakope',
            'Tamale',
            'Sunyani',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Corridor Map Defaults & Sample GhanaPostGPS Formats
    |--------------------------------------------------------------------------
    */
    'corridor_meta' => [
        'Cape Coast & Central Region' => [
            'lat' => 5.1155,
            'lng' => -1.2870,
            'zoom' => 13,
            'gps_example' => 'CC-045-1234',
        ],
        'Greater Accra & Tema' => [
            'lat' => 5.6037,
            'lng' => -0.1870,
            'zoom' => 12,
            'gps_example' => 'GA-183-8164',
        ],
        'Kumasi & Ashanti Region' => [
            'lat' => 6.6885,
            'lng' => -1.6244,
            'zoom' => 12,
            'gps_example' => 'AK-039-5028',
        ],
        'Sekondi-Takoradi & Western' => [
            'lat' => 4.9016,
            'lng' => -1.7831,
            'zoom' => 12,
            'gps_example' => 'WS-202-4410',
        ],
        'Eastern, Volta & Northern Hubs' => [
            'lat' => 6.0941,
            'lng' => -0.2591,
            'zoom' => 11,
            'gps_example' => 'EN-014-6210',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Area Coordinates for Leaflet Pin Pre-Centering
    |--------------------------------------------------------------------------
    */
    'area_coordinates' => [
        // Cape Coast & Central Region
        'Ayensu' => ['lat' => 5.1255, 'lng' => -1.2980],
        'Amamoma' => ['lat' => 5.1180, 'lng' => -1.2940],
        'Kwapro' => ['lat' => 5.1220, 'lng' => -1.2975],
        'Apeosika' => ['lat' => 5.1165, 'lng' => -1.2875],
        'Science / Old Site' => ['lat' => 5.1155, 'lng' => -1.2895],
        'School Bus Road' => ['lat' => 5.1120, 'lng' => -1.2830],
        'Pedu' => ['lat' => 5.1260, 'lng' => -1.2700],
        'Abura' => ['lat' => 5.1345, 'lng' => -1.2610],
        'Ola' => ['lat' => 5.1075, 'lng' => -1.2785],
        'Kakumdo' => ['lat' => 5.1460, 'lng' => -1.2580],
        'Ekon' => ['lat' => 5.1170, 'lng' => -1.2290],
        'Kotokuraba' => ['lat' => 5.1095, 'lng' => -1.2465],
        'Bakaano' => ['lat' => 5.1030, 'lng' => -1.2555],
        'Elmina / Third Ridge' => ['lat' => 5.0847, 'lng' => -1.3509],
        'Saltpond' => ['lat' => 5.2091, 'lng' => -1.0606],
        'Anomabo' => ['lat' => 5.1744, 'lng' => -1.1186],
        'Mankessim' => ['lat' => 5.2686, 'lng' => -1.0156],
        'Winneba (UEW Campus Area)' => ['lat' => 5.3511, 'lng' => -0.6231],
        'Apam' => ['lat' => 5.2848, 'lng' => -0.7371],
        'Agona Swedru' => ['lat' => 5.5371, 'lng' => -0.6998],
        'Assin Fosu' => ['lat' => 5.7012, 'lng' => -1.2866],
        'Dunkwa-on-Offin' => ['lat' => 5.9656, 'lng' => -1.7780],
        'Twifo Praso' => ['lat' => 5.6085, 'lng' => -1.5493],
        'Twifo Nyamebekyere' => ['lat' => 5.6420, 'lng' => -1.5310],

        // Greater Accra & Tema
        'East Legon' => ['lat' => 5.6358, 'lng' => -0.1558],
        'Madina' => ['lat' => 5.6765, 'lng' => -0.1680],
        'Adenta' => ['lat' => 5.7060, 'lng' => -0.1665],
        'Haatso' => ['lat' => 5.6645, 'lng' => -0.2130],
        'Spintex' => ['lat' => 5.6320, 'lng' => -0.0970],
        'Osu' => ['lat' => 5.5565, 'lng' => -0.1810],
        'Dansoman' => ['lat' => 5.5560, 'lng' => -0.2640],
        'Kaneshie' => ['lat' => 5.5665, 'lng' => -0.2335],
        'Odorkor' => ['lat' => 5.5790, 'lng' => -0.2640],
        'Awoshie' => ['lat' => 5.5950, 'lng' => -0.2760],
        'Gbawe' => ['lat' => 5.5795, 'lng' => -0.3055],
        'Weija' => ['lat' => 5.5655, 'lng' => -0.3340],
        'McCarthy Hill' => ['lat' => 5.5730, 'lng' => -0.2980],
        'Kasoa (CP / Millennium City)' => ['lat' => 5.5345, 'lng' => -0.4168],
        'Dome' => ['lat' => 5.6505, 'lng' => -0.2360],
        'Taifa' => ['lat' => 5.6635, 'lng' => -0.2515],
        'New Achimota' => ['lat' => 5.6275, 'lng' => -0.2440],
        'Teshie' => ['lat' => 5.5836, 'lng' => -0.1072],
        'Nungua' => ['lat' => 5.6011, 'lng' => -0.0771],
        'Lashibi' => ['lat' => 5.6500, 'lng' => -0.0680],
        'Sakumono' => ['lat' => 5.6225, 'lng' => -0.0560],
        'Tema (Communities 1–25)' => ['lat' => 5.6698, 'lng' => -0.0166],
        'Ashaiman' => ['lat' => 5.6944, 'lng' => -0.0327],
        'Dodowa' => ['lat' => 5.8819, 'lng' => -0.0980],

        // Kumasi & Ashanti Region
        'KNUST / Ayeduase' => ['lat' => 6.6745, 'lng' => -1.5645],
        'Tech Junction' => ['lat' => 6.6820, 'lng' => -1.5765],
        'Adum' => ['lat' => 6.6905, 'lng' => -1.6222],
        'Bantama' => ['lat' => 6.7010, 'lng' => -1.6335],
        'Asafo' => ['lat' => 6.6860, 'lng' => -1.6125],
        'Suame Magazine' => ['lat' => 6.7225, 'lng' => -1.6275],
        'Tafo' => ['lat' => 6.7330, 'lng' => -1.6130],
        'Ahodwo' => ['lat' => 6.6635, 'lng' => -1.6195],
        'Nhyiaeso' => ['lat' => 6.6740, 'lng' => -1.6260],
        'Ejisu' => ['lat' => 6.7220, 'lng' => -1.4750],
        'Obuasi' => ['lat' => 6.2024, 'lng' => -1.6680],

        // Sekondi-Takoradi & Western
        'Takoradi Market Circle' => ['lat' => 4.8975, 'lng' => -1.7580],
        'Effiakuma' => ['lat' => 4.9165, 'lng' => -1.7660],
        'Sekondi' => ['lat' => 4.9340, 'lng' => -1.7137],
        'Anaji' => ['lat' => 4.9295, 'lng' => -1.7785],
        'Beach Road' => ['lat' => 4.8895, 'lng' => -1.7535],
        'Tarkwa' => ['lat' => 5.3018, 'lng' => -1.9930],

        // Eastern, Volta & Northern Hubs
        'Koforidua' => ['lat' => 6.0941, 'lng' => -0.2591],
        'Nsawam' => ['lat' => 5.8089, 'lng' => -0.3503],
        'Nkawkaw' => ['lat' => 6.5512, 'lng' => -0.7662],
        'Akim Oda' => ['lat' => 5.9267, 'lng' => -0.9858],
        'Ho' => ['lat' => 6.6008, 'lng' => 0.4713],
        'Hohoe' => ['lat' => 7.1518, 'lng' => 0.4736],
        'Sogakope' => ['lat' => 6.0056, 'lng' => 0.5973],
        'Tamale' => ['lat' => 9.4034, 'lng' => -0.8424],
        'Sunyani' => ['lat' => 7.3399, 'lng' => -2.3268],
    ],

    /*
    |--------------------------------------------------------------------------
    | 16 Standardized Ghanaian Everyday Trade Categories
    |--------------------------------------------------------------------------
    */
    'trades' => [
        'Plumbing & Water Systems' => [
            'slug' => 'plumbing-water-systems',
            'starting_price_ghs' => 150,
            'max_estimate_ghs' => 450,
            'whats_included' => [
                'Full fault diagnosis and water pressure check',
                'Standard pipe joint tightening, washer replacement & leak sealing',
                'Polytank float valve or WC cistern mechanism adjustment',
                'Post-repair water flow test and clean-up of work area',
            ],
            'common_faults' => [
                'Burst or leaking PVC/PPR pipe',
                'WC toilet cistern running non-stop',
                'Blocked kitchen or bathroom drain',
                'Polytank booster pump not pumping water',
                'Broken tap or shower mixer replacement',
            ],
        ],
        'Electrical & Solar Works' => [
            'slug' => 'electrical-solar-works',
            'starting_price_ghs' => 180,
            'max_estimate_ghs' => 550,
            'whats_included' => [
                'Circuit continuity testing and load inspection at DB board',
                'Safe isolation, earthing check & tight terminal connections',
                'Installation or replacement of switches, sockets, or breakers',
                'Inverter / solar changeover safety check and final power test',
            ],
            'common_faults' => [
                'Tripping ECG breaker or partial lights out',
                'Burnt wall socket or sparking light switch',
                'Ceiling fan or water heater installation',
                'Inverter / solar battery changeover fault',
                'Prepaid meter sub-board wiring check',
            ],
        ],
        'AC, Fridge & Home Appliance Repair' => [
            'slug' => 'ac-fridge-appliance-repair',
            'starting_price_ghs' => 200,
            'max_estimate_ghs' => 600,
            'whats_included' => [
                'Compressor, thermostat, and PCB fault diagnostics',
                'Split AC indoor filter & evaporator coil servicing/wash',
                'Drain line flushing to stop indoor water dripping',
                'Cooling temperature verification before sign-off',
            ],
            'common_faults' => [
                'Split AC blowing warm air (needs servicing/gas check)',
                'AC leaking water down the indoor wall',
                'Fridge or deep freezer not chilling properly',
                'Washing machine not spinning or draining',
                'Microwave or electric kettle not powering on',
            ],
        ],
        'Carpentry & Furniture Works' => [
            'slug' => 'carpentry-furniture-works',
            'starting_price_ghs' => 160,
            'max_estimate_ghs' => 500,
            'whats_included' => [
                'Site measurement, wood alignment, and joint inspection',
                'Door lockset, hinge, or cabinet runner fitting & adjustment',
                'Precision cutting, fastening, and basic sanding finish',
                'Hardware alignment check and sawdust sweep-up',
            ],
            'common_faults' => [
                'Jamming wooden door or broken mortise lock',
                'Broken bed frame or wardrobe hinge repair',
                'Kitchen cabinet door misaligned or loose',
                'Custom wall shelves or study desk mounting',
                'Mosquito net frame repair or replacement',
            ],
        ],
        'Tiling, Masonry & POP Ceiling Works' => [
            'slug' => 'tiling-masonry-pop-ceiling',
            'starting_price_ghs' => 250,
            'max_estimate_ghs' => 750,
            'whats_included' => [
                'Surface preparation, levelling, and damp spot inspection',
                'Re-fixing lifted floor/wall tiles or patching POP cracks',
                'Cement mortar or tile adhesive mixing and neat grouting',
                'Final level verification and rubble tidying',
            ],
            'common_faults' => [
                'Cracked or popping porcelain floor tiles',
                'Water-damaged or sagging POP ceiling patch',
                'Bathroom tile regrouting to stop seepage',
                'Cracked compound wall or broken concrete step',
                'Paving block sinking in compound driveway',
            ],
        ],
        'Painting & Interior Decoration' => [
            'slug' => 'painting-interior-decoration',
            'starting_price_ghs' => 220,
            'max_estimate_ghs' => 700,
            'whats_included' => [
                'Floor and furniture masking with protective drop sheets',
                'Wall scraping, hairline crack filling, and sanding',
                'Two clean workmanship coats (roller & cut-in brush edges)',
                'Post-job clean-up of paint drips and tape removal',
            ],
            'common_faults' => [
                'Single bedroom or hall interior repainting',
                'Damp/peeling wall treatment and skimming',
                'Accent feature wall or wallpaper installation',
                'Exterior gate or veranda touch-up painting',
                'Ceiling water-stain sealing and whitening',
            ],
        ],
        'Welding, Metalwork & Security Gates' => [
            'slug' => 'welding-metalwork-security-gates',
            'starting_price_ghs' => 200,
            'max_estimate_ghs' => 650,
            'whats_included' => [
                'Structural inspection of hinges, rollers, and welds',
                'On-site arc welding, alignment, and hinge reinforcement',
                'Burglar-proof bar or padlock hasp strengthening',
                'Grinding smooth weld beads and anti-rust primer touch-up',
            ],
            'common_faults' => [
                'Sliding compound gate off-track or broken rollers',
                'Broken metal gate hinge or sagging door',
                'Window burglar-proof reinforcement or welding',
                'Polytank metal stand welding repair',
                'Heavy-duty padlock box welding onto main gate',
            ],
        ],
        'DSTV / MultiTV Dish & Smart TV Mounting' => [
            'slug' => 'dstv-multitv-smart-tv-mounting',
            'starting_price_ghs' => 120,
            'max_estimate_ghs' => 350,
            'whats_included' => [
                'Signal meter alignment for strong DSTV / MultiTV reception',
                'Secure wall-bracket drilling with spirit-level balancing',
                'Neat coaxial / HDMI cable routing and F-connector crimping',
                'Decoder tuning and channel picture quality verification',
            ],
            'common_faults' => [
                'DSTV / MultiTV "No Signal" E48-32 dish realignment',
                'Smart TV wall bracket mounting (32"–75")',
                'LNB replacement or extra-view cabling setup',
                'Relocating satellite dish to a new apartment',
                'Soundbar & floating TV console cable tidying',
            ],
        ],
        'Fumigation & Deep Pest Control' => [
            'slug' => 'fumigation-deep-pest-control',
            'starting_price_ghs' => 200,
            'max_estimate_ghs' => 600,
            'whats_included' => [
                'Inspection of entry points, kitchen cracks, and mattress seams',
                'EPA-Ghana approved low-odour residual spray & gel baiting',
                'Targeted treatment of rooms, drains, and compound perimeter',
                'Safety re-entry guidance and prevention checklist',
            ],
            'common_faults' => [
                'Cockroach infestation in kitchen and cupboards',
                'Bedbug elimination in bedrooms or hostel room',
                'Termite treatment around wooden doors and frames',
                'Mosquito & fly compound misting',
                'Rodent (mice/rat) baiting and entry sealing',
            ],
        ],
        'Auto-Mechanic & Mobile Car Diagnostics' => [
            'slug' => 'auto-mechanic-mobile-diagnostics',
            'starting_price_ghs' => 180,
            'max_estimate_ghs' => 550,
            'whats_included' => [
                'OBD-II computerized fault code scan & live sensor report',
                'Battery, alternator, starter & fuse box health check',
                'Mobile roadside or home-compound minor mechanical repair',
                'Engine oil/coolant inspection and test-start verification',
            ],
            'common_faults' => [
                'Car refuses to start at home or roadside',
                'Check-engine light OBD-II computerized scan',
                'Car overheating or radiator coolant leak',
                'Brake pad replacement or squeaking brakes',
                'Alternator / dead battery jump-start & diagnosis',
            ],
        ],
        'Generator & Inverter Repair' => [
            'slug' => 'generator-inverter-repair',
            'starting_price_ghs' => 200,
            'max_estimate_ghs' => 650,
            'whats_included' => [
                'Full starting system, spark plug, carburettor, and fuel line check',
                'Engine oil drain/refill workmanship and air filter cleaning',
                'AVR voltage output testing and inverter battery health check',
                'Load test run with house changeover switch verification',
            ],
            'common_faults' => [
                'Generator won\'t start',
                'Servicing & oil change',
                'Low voltage / power surge',
                'Inverter battery replacement',
                'Automatic changeover switch fault',
            ],
        ],
        'Aluminium Glazing & Sliding Windows' => [
            'slug' => 'aluminium-glazing-sliding-windows',
            'starting_price_ghs' => 180,
            'max_estimate_ghs' => 600,
            'whats_included' => [
                'Window frame alignment, track cleaning, and rubber seal check',
                'Sliding roller replacement, glass pane fitting, or net re-meshing',
                'Neat silicone weather-sealing to stop rain water entry',
                'Smooth glide, latch lock test, and broken glass sweep-up',
            ],
            'common_faults' => [
                'Broken sliding window glass',
                'Jammed sliding door roller',
                'Torn mosquito net replacement',
                'New aluminium window frame',
                'Loose window lock or latch',
            ],
        ],
        'CCTV & Electric Fence Security' => [
            'slug' => 'cctv-electric-fence-security',
            'starting_price_ghs' => 250,
            'max_estimate_ghs' => 850,
            'whats_included' => [
                'Camera power supply, DVR/NVR, and energizer fault diagnosis',
                'Clean camera mounting, cable termination, and fence tensioning',
                'False-alarm earthing check and siren / battery backup test',
                'Live phone app viewing setup and security walkthrough',
            ],
            'common_faults' => [
                'CCTV camera offline / no display',
                'New 4-camera home setup',
                'Electric fence alarm beeping',
                'Gate intercom repair',
                'Phone remote viewing setup',
            ],
        ],
        'Roofing & Leak Repairs' => [
            'slug' => 'roofing-leak-repairs',
            'starting_price_ghs' => 220,
            'max_estimate_ghs' => 750,
            'whats_included' => [
                'Roof sheet, nail washer, ridge cap, and flashing leak inspection',
                'Re-fastening loose sheets and sealing cracks with waterproof membrane',
                'Rain gutter clearing, bracket tightening, and joint sealing',
                'Water flow check and tidying of roof debris',
            ],
            'common_faults' => [
                'Leaking roof during rain',
                'Broken rain gutter',
                'Loose roofing sheets',
                'Ceiling dampness seal',
                'Flashing & ridge cap sealing',
            ],
        ],
        'Borehole & Polytank Pump Works' => [
            'slug' => 'borehole-polytank-pump-works',
            'starting_price_ghs' => 200,
            'max_estimate_ghs' => 700,
            'whats_included' => [
                'Submersible / booster pump pressure and electrical relay check',
                'Polytank inlet, overflow, and automatic float switch fitting',
                'Hygienic tank scrubbing, sediment flushing, and filter swap',
                'Upstairs tap pressure test and leak-free pipe verification',
            ],
            'common_faults' => [
                'Water pump not pumping',
                'New Polytank stand & piping',
                'Low upstairs water pressure',
                'Tank washing & filter change',
                'Automatic float switch replacement',
            ],
        ],
        'Deep Cleaning & Sofa Washing' => [
            'slug' => 'deep-cleaning-sofa-washing',
            'starting_price_ghs' => 150,
            'max_estimate_ghs' => 500,
            'whats_included' => [
                'Thorough room-by-room dusting, floor scrubbing, and cobweb removal',
                'Fabric-safe foam extraction for sofas, dining chairs, or mattresses',
                'Kitchen surfaces, sink, and washroom tile descaling & sanitizing',
                'Final walkthrough inspection to make sure every corner is spotless',
            ],
            'common_faults' => [
                'Full house / hostel deep clean',
                'Sofa & mattress stain wash',
                'Post-building cleanup',
                'Washroom descaling',
                'Kitchen grease & cabinet deep clean',
            ],
        ],
    ],
];

<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Country;
use App\Models\District;
use App\Models\Division;
use App\Models\Locality;
use App\Models\Upazila;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $bangladesh = Country::updateOrCreate(
            ['code' => 'BD'],
            [
                'slug' => 'bangladesh',
                'name_en' => 'Bangladesh',
                'name_bn' => 'বাংলাদেশ',
                'currency_code' => 'BDT',
                'phone_code' => '+880',
                'is_active' => true,
            ]
        );

        $divisionsData = [
            ['slug' => 'dhaka', 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'lat' => 23.8103320, 'lng' => 90.4125181, 'sort' => 1],
            ['slug' => 'chattogram', 'name_en' => 'Chattogram', 'name_bn' => 'চট্টগ্রাম', 'lat' => 22.3568510, 'lng' => 91.7831819, 'sort' => 2],
            ['slug' => 'sylhet', 'name_en' => 'Sylhet', 'name_bn' => 'সিলেট', 'lat' => 24.8949294, 'lng' => 91.8687063, 'sort' => 3],
            ['slug' => 'rajshahi', 'name_en' => 'Rajshahi', 'name_bn' => 'রাজশাহী', 'lat' => 24.3745146, 'lng' => 88.6041660, 'sort' => 4],
            ['slug' => 'khulna', 'name_en' => 'Khulna', 'name_bn' => 'খুলনা', 'lat' => 22.8456410, 'lng' => 89.5403279, 'sort' => 5],
            ['slug' => 'barishal', 'name_en' => 'Barishal', 'name_bn' => 'বরিশাল', 'lat' => 22.7010021, 'lng' => 90.3534511, 'sort' => 6],
            ['slug' => 'rangpur', 'name_en' => 'Rangpur', 'name_bn' => 'রংপুর', 'lat' => 25.7438916, 'lng' => 89.2752270, 'sort' => 7],
            ['slug' => 'mymensingh', 'name_en' => 'Mymensingh', 'name_bn' => 'ময়মনসিংহ', 'lat' => 24.7471492, 'lng' => 90.4202734, 'sort' => 8],
        ];

        $divisions = [];
        foreach ($divisionsData as $row) {
            $divisions[$row['slug']] = Division::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'country_id' => $bangladesh->id,
                    'name_en' => $row['name_en'],
                    'name_bn' => $row['name_bn'],
                    'latitude' => $row['lat'],
                    'longitude' => $row['lng'],
                    'is_active' => true,
                    'sort_order' => $row['sort'],
                ]
            );
        }

        $districtsData = [
            ['division' => 'dhaka', 'slug' => 'dhaka-district', 'name_en' => 'Dhaka', 'name_bn' => 'ঢাকা', 'lat' => 23.8103320, 'lng' => 90.4125181, 'sort' => 1],
            ['division' => 'dhaka', 'slug' => 'gazipur', 'name_en' => 'Gazipur', 'name_bn' => 'গাজীপুর', 'lat' => 24.0022858, 'lng' => 90.4264283, 'sort' => 2],
            ['division' => 'dhaka', 'slug' => 'narayanganj', 'name_en' => 'Narayanganj', 'name_bn' => 'নারায়ণগঞ্জ', 'lat' => 23.6237775, 'lng' => 90.5000000, 'sort' => 3],
            ['division' => 'chattogram', 'slug' => 'chattogram-district', 'name_en' => 'Chattogram', 'name_bn' => 'চট্টগ্রাম', 'lat' => 22.3568510, 'lng' => 91.7831819, 'sort' => 1],
            ['division' => 'chattogram', 'slug' => 'coxs-bazar', 'name_en' => "Cox's Bazar", 'name_bn' => 'কক্সবাজার', 'lat' => 21.4272283, 'lng' => 92.0058074, 'sort' => 2],
            ['division' => 'chattogram', 'slug' => 'cumilla', 'name_en' => 'Cumilla', 'name_bn' => 'কুমিল্লা', 'lat' => 23.4606574, 'lng' => 91.1809065, 'sort' => 3],
            ['division' => 'sylhet', 'slug' => 'sylhet-district', 'name_en' => 'Sylhet', 'name_bn' => 'সিলেট', 'lat' => 24.8949294, 'lng' => 91.8687063, 'sort' => 1],
            ['division' => 'rajshahi', 'slug' => 'rajshahi-district', 'name_en' => 'Rajshahi', 'name_bn' => 'রাজশাহী', 'lat' => 24.3745146, 'lng' => 88.6041660, 'sort' => 1],
            ['division' => 'khulna', 'slug' => 'khulna-district', 'name_en' => 'Khulna', 'name_bn' => 'খুলনা', 'lat' => 22.8456410, 'lng' => 89.5403279, 'sort' => 1],
            ['division' => 'barishal', 'slug' => 'barishal-district', 'name_en' => 'Barishal', 'name_bn' => 'বরিশাল', 'lat' => 22.7010021, 'lng' => 90.3534511, 'sort' => 1],
            ['division' => 'rangpur', 'slug' => 'rangpur-district', 'name_en' => 'Rangpur', 'name_bn' => 'রংপুর', 'lat' => 25.7438916, 'lng' => 89.2752270, 'sort' => 1],
            ['division' => 'mymensingh', 'slug' => 'mymensingh-district', 'name_en' => 'Mymensingh', 'name_bn' => 'ময়মনসিংহ', 'lat' => 24.7471492, 'lng' => 90.4202734, 'sort' => 1],
        ];

        $districts = [];
        foreach ($districtsData as $row) {
            $districts[$row['slug']] = District::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'division_id' => $divisions[$row['division']]->id,
                    'name_en' => $row['name_en'],
                    'name_bn' => $row['name_bn'],
                    'latitude' => $row['lat'],
                    'longitude' => $row['lng'],
                    'is_active' => true,
                    'sort_order' => $row['sort'],
                ]
            );
        }

        $upazilasData = [
            // Dhaka
            ['district' => 'dhaka-district', 'slug' => 'gulshan-thana', 'name_en' => 'Gulshan', 'name_bn' => 'গুলশান', 'type' => 'thana', 'lat' => 23.7924961, 'lng' => 90.4077865, 'sort' => 1],
            ['district' => 'dhaka-district', 'slug' => 'banani-thana', 'name_en' => 'Banani', 'name_bn' => 'বনানী', 'type' => 'thana', 'lat' => 23.7936995, 'lng' => 90.4065780, 'sort' => 2],
            ['district' => 'dhaka-district', 'slug' => 'dhanmondi-thana', 'name_en' => 'Dhanmondi', 'name_bn' => 'ধানমন্ডি', 'type' => 'thana', 'lat' => 23.7461495, 'lng' => 90.3742473, 'sort' => 3],
            ['district' => 'dhaka-district', 'slug' => 'uttara-thana', 'name_en' => 'Uttara', 'name_bn' => 'উত্তরা', 'type' => 'thana', 'lat' => 23.8758547, 'lng' => 90.3795438, 'sort' => 4],
            ['district' => 'dhaka-district', 'slug' => 'vatara-thana', 'name_en' => 'Vatara', 'name_bn' => 'ভাটারা', 'type' => 'thana', 'lat' => 23.8135420, 'lng' => 90.4272840, 'sort' => 5],
            ['district' => 'dhaka-district', 'slug' => 'mirpur-thana', 'name_en' => 'Mirpur', 'name_bn' => 'মিরপুর', 'type' => 'thana', 'lat' => 23.8223482, 'lng' => 90.3654206, 'sort' => 6],
            ['district' => 'dhaka-district', 'slug' => 'mohammadpur-thana', 'name_en' => 'Mohammadpur', 'name_bn' => 'মোহাম্মদপুর', 'type' => 'thana', 'lat' => 23.7662020, 'lng' => 90.3588730, 'sort' => 7],
            ['district' => 'dhaka-district', 'slug' => 'motijheel-thana', 'name_en' => 'Motijheel', 'name_bn' => 'মতিঝিল', 'type' => 'thana', 'lat' => 23.7330150, 'lng' => 90.4172080, 'sort' => 8],
            ['district' => 'narayanganj', 'slug' => 'rupganj-upazila', 'name_en' => 'Rupganj (Purbachal)', 'name_bn' => 'রূপগঞ্জ (পূর্বাচল)', 'type' => 'upazila', 'lat' => 23.8446000, 'lng' => 90.5170000, 'sort' => 1],
            // Chattogram
            ['district' => 'chattogram-district', 'slug' => 'panchlaish-thana', 'name_en' => 'Panchlaish', 'name_bn' => 'পাঁচলাইশ', 'type' => 'thana', 'lat' => 22.3650000, 'lng' => 91.8330000, 'sort' => 1],
            ['district' => 'chattogram-district', 'slug' => 'khulshi-thana', 'name_en' => 'Khulshi', 'name_bn' => 'খুলশী', 'type' => 'thana', 'lat' => 22.3620000, 'lng' => 91.8100000, 'sort' => 2],
            ['district' => 'chattogram-district', 'slug' => 'double-mooring-thana', 'name_en' => 'Double Mooring (Agrabad)', 'name_bn' => 'ডাবল মুরিং (আগ্রাবাদ)', 'type' => 'thana', 'lat' => 22.3238000, 'lng' => 91.8124000, 'sort' => 3],
            // Sylhet
            ['district' => 'sylhet-district', 'slug' => 'sylhet-sadar-upazila', 'name_en' => 'Sylhet Sadar', 'name_bn' => 'সিলেট সদর', 'type' => 'upazila', 'lat' => 24.8949294, 'lng' => 91.8687063, 'sort' => 1],
        ];

        $upazilas = [];
        foreach ($upazilasData as $row) {
            $upazilas[$row['slug']] = Upazila::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'district_id' => $districts[$row['district']]->id,
                    'name_en' => $row['name_en'],
                    'name_bn' => $row['name_bn'],
                    'type' => $row['type'],
                    'latitude' => $row['lat'],
                    'longitude' => $row['lng'],
                    'is_active' => true,
                    'sort_order' => $row['sort'],
                ]
            );
        }

        $areasData = [
            // Dhaka 10 Prime Areas
            [
                'upazila' => 'gulshan-thana',
                'district' => 'dhaka-district',
                'slug' => 'gulshan',
                'name_en' => 'Gulshan',
                'name_bn' => 'গুলশান',
                'postal_code' => '1212',
                'lat' => 23.7924961,
                'lng' => 90.4077865,
                'popular' => true,
                'sort' => 1,
                'localities' => [
                    ['slug' => 'gulshan-1', 'name_en' => 'Gulshan 1', 'name_bn' => 'গুলশান ১', 'lat' => 23.7808875, 'lng' => 90.4167790],
                    ['slug' => 'gulshan-2', 'name_en' => 'Gulshan 2', 'name_bn' => 'গুলশান ২', 'lat' => 23.7945000, 'lng' => 90.4143000],
                    ['slug' => 'gulshan-north-avenue', 'name_en' => 'Gulshan North Avenue', 'name_bn' => 'গুলশান নর্থ এভিনিউ', 'lat' => 23.7995000, 'lng' => 90.4125000],
                ],
            ],
            [
                'upazila' => 'banani-thana',
                'district' => 'dhaka-district',
                'slug' => 'banani',
                'name_en' => 'Banani',
                'name_bn' => 'বনানী',
                'postal_code' => '1213',
                'lat' => 23.7936995,
                'lng' => 90.4065780,
                'popular' => true,
                'sort' => 2,
                'localities' => [
                    ['slug' => 'banani-block-d', 'name_en' => 'Block D, Banani', 'name_bn' => 'ব্লক ডি, বনানী', 'lat' => 23.7949000, 'lng' => 90.4048000],
                    ['slug' => 'banani-dohs', 'name_en' => 'Banani DOHS', 'name_bn' => 'বনানী ডিওএইচএস', 'lat' => 23.7985000, 'lng' => 90.3985000],
                ],
            ],
            [
                'upazila' => 'dhanmondi-thana',
                'district' => 'dhaka-district',
                'slug' => 'dhanmondi',
                'name_en' => 'Dhanmondi',
                'name_bn' => 'ধানমন্ডি',
                'postal_code' => '1209',
                'lat' => 23.7461495,
                'lng' => 90.3742473,
                'popular' => true,
                'sort' => 3,
                'localities' => [
                    ['slug' => 'road-9a-dhanmondi', 'name_en' => 'Road 9/A, Dhanmondi', 'name_bn' => 'রোড ৯/এ, ধানমন্ডি', 'lat' => 23.7458000, 'lng' => 90.3728000],
                    ['slug' => 'road-27-dhanmondi', 'name_en' => 'Road 27 (Old), Dhanmondi', 'name_bn' => 'রোড ২৭ (পুরাতন), ধানমন্ডি', 'lat' => 23.7519000, 'lng' => 90.3755000],
                ],
            ],
            [
                'upazila' => 'uttara-thana',
                'district' => 'dhaka-district',
                'slug' => 'uttara',
                'name_en' => 'Uttara',
                'name_bn' => 'উত্তরা',
                'postal_code' => '1230',
                'lat' => 23.8758547,
                'lng' => 90.3795438,
                'popular' => true,
                'sort' => 4,
                'localities' => [
                    ['slug' => 'uttara-sector-4', 'name_en' => 'Sector 4, Uttara', 'name_bn' => 'সেক্টর ৪, উত্তরা', 'lat' => 23.8685000, 'lng' => 90.3992000],
                    ['slug' => 'uttara-sector-7', 'name_en' => 'Sector 7, Uttara', 'name_bn' => 'সেক্টর ৭, উত্তরা', 'lat' => 23.8732000, 'lng' => 90.3941000],
                    ['slug' => 'uttara-sector-11', 'name_en' => 'Sector 11, Uttara', 'name_bn' => 'সেক্টর ১১, উত্তরা', 'lat' => 23.8768000, 'lng' => 90.3885000],
                ],
            ],
            [
                'upazila' => 'vatara-thana',
                'district' => 'dhaka-district',
                'slug' => 'bashundhara-ra',
                'name_en' => 'Bashundhara R/A',
                'name_bn' => 'বসুন্ধরা আবাসিক এলাকা',
                'postal_code' => '1229',
                'lat' => 23.8191000,
                'lng' => 90.4526000,
                'popular' => true,
                'sort' => 5,
                'localities' => [
                    ['slug' => 'bashundhara-block-c', 'name_en' => 'Block C, Bashundhara R/A', 'name_bn' => 'ব্লক সি, বসুন্ধরা', 'lat' => 23.8152000, 'lng' => 90.4310000],
                    ['slug' => 'bashundhara-block-i', 'name_en' => 'Block I, Bashundhara R/A', 'name_bn' => 'ব্লক আই, বসুন্ধরা', 'lat' => 23.8215000, 'lng' => 90.4480000],
                ],
            ],
            [
                'upazila' => 'gulshan-thana',
                'district' => 'dhaka-district',
                'slug' => 'baridhara',
                'name_en' => 'Baridhara',
                'name_bn' => 'বারিধারা',
                'postal_code' => '1212',
                'lat' => 23.8029000,
                'lng' => 90.4226000,
                'popular' => true,
                'sort' => 6,
                'localities' => [
                    ['slug' => 'baridhara-diplomatic-zone', 'name_en' => 'Baridhara Diplomatic Zone', 'name_bn' => 'বারিধারা ডিপ্লোম্যাটিক জোন', 'lat' => 23.8028000, 'lng' => 90.4215000],
                    ['slug' => 'baridhara-dohs', 'name_en' => 'Baridhara DOHS', 'name_bn' => 'বারিধারা ডিওএইচএস', 'lat' => 23.8130000, 'lng' => 90.4112000],
                ],
            ],
            [
                'upazila' => 'mirpur-thana',
                'district' => 'dhaka-district',
                'slug' => 'mirpur',
                'name_en' => 'Mirpur',
                'name_bn' => 'মিরপুর',
                'postal_code' => '1216',
                'lat' => 23.8223482,
                'lng' => 90.3654206,
                'popular' => true,
                'sort' => 7,
                'localities' => [
                    ['slug' => 'mirpur-dohs', 'name_en' => 'Mirpur DOHS', 'name_bn' => 'মিরপুর ডিওএইচএস', 'lat' => 23.8358000, 'lng' => 90.3692000],
                    ['slug' => 'mirpur-10', 'name_en' => 'Mirpur 10', 'name_bn' => 'মিরপুর ১০', 'lat' => 23.8069000, 'lng' => 90.3687000],
                ],
            ],
            [
                'upazila' => 'mohammadpur-thana',
                'district' => 'dhaka-district',
                'slug' => 'mohammadpur',
                'name_en' => 'Mohammadpur',
                'name_bn' => 'মোহাম্মদপুর',
                'postal_code' => '1207',
                'lat' => 23.7662020,
                'lng' => 90.3588730,
                'popular' => true,
                'sort' => 8,
                'localities' => [
                    ['slug' => 'lalmatia', 'name_en' => 'Lalmatia', 'name_bn' => 'লালমাটিয়া', 'lat' => 23.7573000, 'lng' => 90.3694000],
                    ['slug' => 'tajmahal-road', 'name_en' => 'Tajmahal Road', 'name_bn' => 'তাজমহল রোড', 'lat' => 23.7664000, 'lng' => 90.3629000],
                ],
            ],
            [
                'upazila' => 'motijheel-thana',
                'district' => 'dhaka-district',
                'slug' => 'motijheel',
                'name_en' => 'Motijheel',
                'name_bn' => 'মতিঝিল',
                'postal_code' => '1000',
                'lat' => 23.7330150,
                'lng' => 90.4172080,
                'popular' => true,
                'sort' => 9,
                'localities' => [
                    ['slug' => 'motijheel-ca', 'name_en' => 'Motijheel C/A', 'name_bn' => 'মতিঝিল বাণিজ্যিক এলাকা', 'lat' => 23.7330000, 'lng' => 90.4172000],
                    ['slug' => 'dilkusha-ca', 'name_en' => 'Dilkusha C/A', 'name_bn' => 'দিলকুশা বাণিজ্যিক এলাকা', 'lat' => 23.7299000, 'lng' => 90.4191000],
                ],
            ],
            [
                'upazila' => 'rupganj-upazila',
                'district' => 'narayanganj',
                'slug' => 'purbachal',
                'name_en' => 'Purbachal',
                'name_bn' => 'পূর্বাচল',
                'postal_code' => '1460',
                'lat' => 23.8446000,
                'lng' => 90.5170000,
                'popular' => true,
                'sort' => 10,
                'localities' => [
                    ['slug' => 'purbachal-sector-1', 'name_en' => 'Sector 1, Purbachal', 'name_bn' => 'সেক্টর ১, পূর্বাচল', 'lat' => 23.8421000, 'lng' => 90.5065000],
                    ['slug' => 'purbachal-sector-4', 'name_en' => 'Sector 4, Purbachal', 'name_bn' => 'সেক্টর ৪, পূর্বাচল', 'lat' => 23.8482000, 'lng' => 90.5202000],
                ],
            ],
            // Chattogram Areas
            [
                'upazila' => 'khulshi-thana',
                'district' => 'chattogram-district',
                'slug' => 'khulshi',
                'name_en' => 'Khulshi',
                'name_bn' => 'খুলশী',
                'postal_code' => '4225',
                'lat' => 22.3620000,
                'lng' => 91.8100000,
                'popular' => true,
                'sort' => 11,
                'localities' => [
                    ['slug' => 'south-khulshi', 'name_en' => 'South Khulshi', 'name_bn' => 'দক্ষিণ খুলশী', 'lat' => 22.3595000, 'lng' => 91.8122000],
                ],
            ],
            [
                'upazila' => 'panchlaish-thana',
                'district' => 'chattogram-district',
                'slug' => 'nasirabad',
                'name_en' => 'Nasirabad Housing Society',
                'name_bn' => 'নাসিরাবাদ হাউজিং সোসাইটি',
                'postal_code' => '4203',
                'lat' => 22.3663000,
                'lng' => 91.8256000,
                'popular' => true,
                'sort' => 12,
                'localities' => [
                    ['slug' => 'gec-circle', 'name_en' => 'GEC Circle', 'name_bn' => 'জিইসি মোড়', 'lat' => 22.3590000, 'lng' => 91.8214000],
                ],
            ],
            [
                'upazila' => 'double-mooring-thana',
                'district' => 'chattogram-district',
                'slug' => 'agrabad',
                'name_en' => 'Agrabad C/A',
                'name_bn' => 'আগ্রাবাদ বাণিজ্যিক এলাকা',
                'postal_code' => '4100',
                'lat' => 22.3238000,
                'lng' => 91.8124000,
                'popular' => true,
                'sort' => 13,
                'localities' => [
                    ['slug' => 'agrabad-access-road', 'name_en' => 'Agrabad Access Road', 'name_bn' => 'আগ্রাবাদ এক্সেস রোড', 'lat' => 22.3270000, 'lng' => 91.8110000],
                ],
            ],
            // Sylhet Areas
            [
                'upazila' => 'sylhet-sadar-upazila',
                'district' => 'sylhet-district',
                'slug' => 'shahjalal-upashahar',
                'name_en' => 'Shahjalal Upashahar',
                'name_bn' => 'শাহজালাল উপশহর',
                'postal_code' => '3100',
                'lat' => 24.8868000,
                'lng' => 91.8842000,
                'popular' => true,
                'sort' => 14,
                'localities' => [
                    ['slug' => 'upashahar-block-b', 'name_en' => 'Block B, Shahjalal Upashahar', 'name_bn' => 'ব্লক বি, শাহজালাল উপশহর', 'lat' => 24.8879000, 'lng' => 91.8850000],
                ],
            ],
            [
                'upazila' => 'sylhet-sadar-upazila',
                'district' => 'sylhet-district',
                'slug' => 'zindabazar',
                'name_en' => 'Zindabazar',
                'name_bn' => 'জিন্দাবাজার',
                'postal_code' => '3100',
                'lat' => 24.8961000,
                'lng' => 91.8712000,
                'popular' => true,
                'sort' => 15,
                'localities' => [
                    ['slug' => 'amberkhana', 'name_en' => 'Amberkhana', 'name_bn' => 'আম্বরখানা', 'lat' => 24.9048000, 'lng' => 91.8698000],
                ],
            ],
        ];

        foreach ($areasData as $row) {
            $area = Area::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'upazila_id' => $upazilas[$row['upazila']]->id,
                    'district_id' => $districts[$row['district']]->id,
                    'name_en' => $row['name_en'],
                    'name_bn' => $row['name_bn'],
                    'postal_code' => $row['postal_code'],
                    'latitude' => $row['lat'],
                    'longitude' => $row['lng'],
                    'is_popular' => $row['popular'],
                    'is_active' => true,
                    'sort_order' => $row['sort'],
                ]
            );

            foreach ($row['localities'] as $index => $loc) {
                Locality::updateOrCreate(
                    ['area_id' => $area->id, 'slug' => $loc['slug']],
                    [
                        'name_en' => $loc['name_en'],
                        'name_bn' => $loc['name_bn'],
                        'latitude' => $loc['lat'],
                        'longitude' => $loc['lng'],
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }
}

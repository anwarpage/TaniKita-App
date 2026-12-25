<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PromoCampaign;
use App\Models\StockMovement;
use App\Models\Store;
use App\Models\StoreDeliveryZone;
use App\Models\StoreProductStock;
use App\Models\Subscription;
use App\Models\TaniBoxDelivery;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'admin@tanikita.id'],
            [
                'name' => 'Super Admin TaniKita',
                'phone' => '081255001122',
                'address' => 'Jl. Brigjen H. Hasan Basri, Kayutangi, Banjarmasin',
                'password' => Hash::make('password'),
                'role' => UserRole::SuperAdmin->value,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'manager@tanikita.id'],
            [
                'name' => 'Fajar Pratama (Manajer Cabang)',
                'phone' => '081255001133',
                'password' => Hash::make('password'),
                'role' => UserRole::StoreManager->value,
                'is_active' => true,
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'gudang@tanikita.id'],
            [
                'name' => 'Budi Santoso (Staf Gudang)',
                'phone' => '081255001144',
                'password' => Hash::make('password'),
                'role' => UserRole::WarehouseStaff->value,
                'is_active' => true,
            ]
        );

        $b2bManager = User::query()->updateOrCreate(
            ['email' => 'b2b@tanikita.id'],
            [
                'name' => 'Siti Aminah (Manajer B2B)',
                'phone' => '081255001155',
                'password' => Hash::make('password'),
                'role' => UserRole::B2bManager->value,
                'is_active' => true,
            ]
        );

        // Migrate legacy demo email pelanggan@tanikita.id -> nadia123@gmail.com cleanly
        $legacyNadia = User::query()->where('email', 'pelanggan@tanikita.id')->first();
        if ($legacyNadia && ! User::query()->where('email', 'nadia123@gmail.com')->exists()) {
            $legacyNadia->update(['email' => 'nadia123@gmail.com']);
        }

        $customer = User::query()->updateOrCreate(
            ['email' => 'nadia123@gmail.com'],
            [
                'name' => 'Nadia Rahmawati',
                'phone' => '081348901234',
                'address' => 'Komplek Bumi Mas Raya, Banjarmasin',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer->value,
                'is_active' => true,
            ]
        );

        $b2bUser = User::query()->updateOrCreate(
            ['email' => 'kafe@tanikita.id'],
            [
                'name' => 'Hendra Wijaya',
                'phone' => '081251223344',
                'address' => 'Jl. A. Yani Km 3,5 No. 18, Banjarmasin',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer->value,
                'is_active' => true,
            ]
        );

        $storesData = [
            [
                'name' => 'TaniKita Kayutangi',
                'slug' => 'banjarmasin-kayutangi',
                'city' => 'Banjarmasin',
                'region' => 'Kota Banjarmasin',
                'address' => 'Jl. Brigjen H. Hasan Basri No. 45, Kayutangi, Banjarmasin Utara',
                'phone' => '0511-3304512',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.2912000,
                'longitude' => 114.5888000,
                'coverage_radius_km' => 15,
                'is_hub' => true,
                'delivery_fee' => 10000,
                'free_delivery_min' => 100000,
                'zones' => [
                    ['name' => 'Zona 1 (Kayutangi & Alalak)', 'coverage_areas' => 'Kayutangi, Sungai Miai, Pangeran, Antasan Kecil', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 40],
                    ['name' => 'Zona 2 (Banjarmasin Tengah & Barat)', 'coverage_areas' => 'Teluk Dalam, Kertak Baru, Belitung, Lambung Mangkurat', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 10000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Banjarmasin Selatan & Pinggiran)', 'coverage_areas' => 'Kelayan, Pemurus, Basirih, Lingkar Dalam', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 15000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 85],
                ],
            ],
            [
                'name' => 'TaniKita Veteran & Gatot',
                'slug' => 'banjarmasin-veteran',
                'city' => 'Banjarmasin',
                'region' => 'Kota Banjarmasin',
                'address' => 'Jl. Veteran Sungai Bilu No. 112, Banjarmasin Timur',
                'phone' => '0511-3268811',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.3266000,
                'longitude' => 114.6095000,
                'coverage_radius_km' => 15,
                'is_hub' => false,
                'delivery_fee' => 10000,
                'free_delivery_min' => 100000,
                'zones' => [
                    ['name' => 'Zona 1 (Veteran & Gatot Subroto)', 'coverage_areas' => 'Sungai Bilu, Kuripan, Kebun Bunga, Gatot Subroto', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 40],
                    ['name' => 'Zona 2 (A. Yani KM 1–6 & Pemurus)', 'coverage_areas' => 'Banua Anyar, Sungai Lulut, Pemurus Dalam, Pramuka', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 10000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Kertak Hanyar & Sungai Tabuk)', 'coverage_areas' => 'Kertak Hanyar, Manarap, Tatah Makmur', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 16000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
            [
                'name' => 'TaniKita Teluk Dalam & Belitung',
                'slug' => 'banjarmasin-teluk-dalam',
                'city' => 'Banjarmasin',
                'region' => 'Kota Banjarmasin',
                'address' => 'Jl. Sutoyo S No. 88, Teluk Dalam, Banjarmasin Tengah',
                'phone' => '0511-3351902',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.3175000,
                'longitude' => 114.5762000,
                'coverage_radius_km' => 12,
                'is_hub' => false,
                'delivery_fee' => 10000,
                'free_delivery_min' => 100000,
                'zones' => [
                    ['name' => 'Zona 1 (Teluk Dalam & Belitung)', 'coverage_areas' => 'Teluk Dalam, Belitung Darat, Belitung Selatan, Kuin Cerucuk', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 35],
                    ['name' => 'Zona 2 (Kertak Baru & Pelambuan)', 'coverage_areas' => 'Kertak Baru Ilir, Pasar Lama, Pelambuan, Basirih Barat', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 10000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 55],
                    ['name' => 'Zona 3 (Mantuil & Trisakti)', 'coverage_areas' => 'Trisakti, Telaga Biru, Mantuil, Basirih Selatan', 'min_distance_km' => 7, 'max_distance_km' => 12, 'delivery_fee' => 14000, 'instant_extra_fee' => 6000, 'estimated_minutes' => 80],
                ],
            ],
            [
                'name' => 'TaniKita Pemurus & Kelayan',
                'slug' => 'banjarmasin-pemurus',
                'city' => 'Banjarmasin',
                'region' => 'Kota Banjarmasin',
                'address' => 'Jl. A. Yani Km 6,5 No. 21, Pemurus Luar, Banjarmasin Selatan',
                'phone' => '0511-3259410',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.3545000,
                'longitude' => 114.6118000,
                'coverage_radius_km' => 14,
                'is_hub' => false,
                'delivery_fee' => 10000,
                'free_delivery_min' => 100000,
                'zones' => [
                    ['name' => 'Zona 1 (Pemurus & Tanjung Pagar)', 'coverage_areas' => 'Pemurus Dalam, Pemurus Luar, Pemurus Baru, Tanjung Pagar', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 40],
                    ['name' => 'Zona 2 (Kelayan & Lingkar Dalam)', 'coverage_areas' => 'Kelayan Timur, Kelayan Selatan, Pekauman, Murung Raya', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 10000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Beruntung Jaya & Gerilya)', 'coverage_areas' => 'Beruntung Jaya, Gerilya, Lingkar Selatan, Basirih', 'min_distance_km' => 7, 'max_distance_km' => 14, 'delivery_fee' => 15000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 85],
                ],
            ],
            [
                'name' => 'TaniKita Loktabat',
                'slug' => 'banjarbaru-loktabat',
                'city' => 'Banjarbaru',
                'region' => 'Kota Banjarbaru',
                'address' => 'Jl. Panglima Batur Timur No. 28, Loktabat Utara, Banjarbaru',
                'phone' => '0511-4772810',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.4408000,
                'longitude' => 114.8322000,
                'coverage_radius_km' => 15,
                'is_hub' => true,
                'delivery_fee' => 10000,
                'free_delivery_min' => 100000,
                'zones' => [
                    ['name' => 'Zona 1 (Loktabat & Kemuning)', 'coverage_areas' => 'Loktabat Utara, Loktabat Selatan, Komet, Mentaos', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 40],
                    ['name' => 'Zona 2 (Guntung Payung & Sungai Besar)', 'coverage_areas' => 'Sungai Besar, Guntung Manggis, Sungai Ulin', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 10000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 55],
                    ['name' => 'Zona 3 (Guntung Paikat & Trikora)', 'coverage_areas' => 'Guntung Paikat, Perkantoran Pemprov Kalsel, Sungai Tiung', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 15000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 85],
                ],
            ],
            [
                'name' => 'TaniKita Landasan Ulin',
                'slug' => 'banjarbaru-landasan-ulin',
                'city' => 'Banjarbaru',
                'region' => 'Kota Banjarbaru',
                'address' => 'Jl. A. Yani Km 23,5 No. 14, Landasan Ulin Tengah, Banjarbaru',
                'phone' => '0511-4706612',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.4436000,
                'longitude' => 114.7495000,
                'coverage_radius_km' => 14,
                'is_hub' => false,
                'delivery_fee' => 11000,
                'free_delivery_min' => 110000,
                'zones' => [
                    ['name' => 'Zona 1 (Landasan Ulin & Syamsudin Noor)', 'coverage_areas' => 'Landasan Ulin Tengah, Landasan Ulin Utara, Bandara Syamsudin Noor', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 40],
                    ['name' => 'Zona 2 (Liang Anggang & Guntung Payung)', 'coverage_areas' => 'Liang Anggang, Landasan Ulin Barat, Guntung Payung', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 11000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Golf & Pengayuan)', 'coverage_areas' => 'Kawasan Golf Swargaloka, Pengayuan, Landasan Ulin Selatan', 'min_distance_km' => 7, 'max_distance_km' => 14, 'delivery_fee' => 16000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 85],
                ],
            ],
            [
                'name' => 'TaniKita Cempaka & Trikora',
                'slug' => 'banjarbaru-cempaka',
                'city' => 'Banjarbaru',
                'region' => 'Kota Banjarbaru',
                'address' => 'Jl. Mistar Cokrokusumo No. 52, Cempaka, Banjarbaru Selatan',
                'phone' => '0511-4789211',
                'opening_hours' => '07:00 - 20:30 WITA',
                'latitude' => -3.4892000,
                'longitude' => 114.8415000,
                'coverage_radius_km' => 14,
                'is_hub' => false,
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
                'zones' => [
                    ['name' => 'Zona 1 (Cempaka & Bangkal)', 'coverage_areas' => 'Cempaka, Bangkal, Sungai Tiung, Palam', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Trikora & Guntung Manggis)', 'coverage_areas' => 'Jl. Trikora, Komplek Pemprov Kalsel, Guntung Manggis Selatan', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 12000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Banyu Irang & Karang Intan Selatan)', 'coverage_areas' => 'Perbatasan Bati-Bati, Tiwingan, Aranio', 'min_distance_km' => 7, 'max_distance_km' => 14, 'delivery_fee' => 17000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
            [
                'name' => 'TaniKita Sekumpul Martapura',
                'slug' => 'martapura-sekumpul',
                'city' => 'Martapura',
                'region' => 'Kab. Banjar',
                'address' => 'Jl. Sekumpul Raya No. 64, Martapura, Kab. Banjar',
                'phone' => '0511-4721904',
                'opening_hours' => '07:00 - 20:30 WITA',
                'latitude' => -3.4139000,
                'longitude' => 114.8492000,
                'coverage_radius_km' => 15,
                'is_hub' => false,
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
                'zones' => [
                    ['name' => 'Zona 1 (Sekumpul & Kota Martapura)', 'coverage_areas' => 'Sekumpul, Jawa, Keraton, Sungai Paring', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Tanjung Rema & Indrasari)', 'coverage_areas' => 'Indrasari, Tanjung Rema, Pesayangan, Sungai Sipai', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 12000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Astambul & Karang Intan)', 'coverage_areas' => 'Astambul, Karang Intan, Martapura Timur, Martapura Barat', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 18000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
            [
                'name' => 'TaniKita Gambut KM 14',
                'slug' => 'banjar-gambut',
                'city' => 'Gambut',
                'region' => 'Kab. Banjar',
                'address' => 'Jl. A. Yani Km 14,2 No. 10, Kec. Gambut, Kab. Banjar',
                'phone' => '0511-4220915',
                'opening_hours' => '07:00 - 20:30 WITA',
                'latitude' => -3.3948000,
                'longitude' => 114.6968000,
                'coverage_radius_km' => 15,
                'is_hub' => false,
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
                'zones' => [
                    ['name' => 'Zona 1 (Kota Gambut & Kayu Bawang)', 'coverage_areas' => 'Gambut, Kayu Bawang, Tambak Sirang, Malintang', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Makmur & Beruntung Baru)', 'coverage_areas' => 'Banyu Hirang, Guntung Papuyu, Makmur, Beruntung Baru', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 12000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Aluh-Aluh & Tatah Makmur)', 'coverage_areas' => 'Tatah Makmur, Sungai Kupang, Aluh-Aluh', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 18000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
            [
                'name' => 'TaniKita Kertak Hanyar',
                'slug' => 'banjar-kertak-hanyar',
                'city' => 'Kertak Hanyar',
                'region' => 'Kab. Banjar',
                'address' => 'Jl. A. Yani Km 8,2 No. 33, Kec. Kertak Hanyar, Kab. Banjar',
                'phone' => '0511-4281140',
                'opening_hours' => '07:00 - 21:00 WITA',
                'latitude' => -3.3562000,
                'longitude' => 114.6552000,
                'coverage_radius_km' => 14,
                'is_hub' => false,
                'delivery_fee' => 11000,
                'free_delivery_min' => 110000,
                'zones' => [
                    ['name' => 'Zona 1 (Kertak Hanyar & Manarap)', 'coverage_areas' => 'Kertak Hanyar I & II, Manarap Lama, Manarap Baru', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 8000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 40],
                    ['name' => 'Zona 2 (Sungai Lulut & Sungai Tabuk)', 'coverage_areas' => 'Sungai Lulut, Pemakuan, Sungai Tabuk Kota, Gudang Hirang', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 11000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Pasar Kamis & Lok Baintan)', 'coverage_areas' => 'Pasar Kamis, Lok Baintan, Pematang Panjang', 'min_distance_km' => 7, 'max_distance_km' => 14, 'delivery_fee' => 16000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 85],
                ],
            ],
            [
                'name' => 'TaniKita Handil Bakti',
                'slug' => 'batola-handil-bakti',
                'city' => 'Handil Bakti',
                'region' => 'Kab. Barito Kuala',
                'address' => 'Jl. Trans Kalimantan Km 7, Handil Bakti, Kec. Alalak, Kab. Barito Kuala',
                'phone' => '0511-6742219',
                'opening_hours' => '07:00 - 20:30 WITA',
                'latitude' => -3.2557000,
                'longitude' => 114.5965000,
                'coverage_radius_km' => 15,
                'is_hub' => false,
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
                'zones' => [
                    ['name' => 'Zona 1 (Handil Bakti & Berangas)', 'coverage_areas' => 'Handil Bakti, Semangat Dalam, Berangas Timur', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Alalak & Mandastana)', 'coverage_areas' => 'Alalak, Sungai Lumbah, Mandastana, Jejangkit', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 12000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Belawang & Rantau Badauh)', 'coverage_areas' => 'Belawang, Rantau Badauh, Pulau Sugara', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 18000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
            [
                'name' => 'TaniKita Marabahan',
                'slug' => 'batola-marabahan',
                'city' => 'Marabahan',
                'region' => 'Kab. Barito Kuala',
                'address' => 'Jl. Panglima Antasari No. 17, Marabahan Kota, Kab. Barito Kuala',
                'phone' => '0511-4799210',
                'opening_hours' => '07:00 - 20:00 WITA',
                'latitude' => -2.9818000,
                'longitude' => 114.7652000,
                'coverage_radius_km' => 16,
                'is_hub' => false,
                'delivery_fee' => 13000,
                'free_delivery_min' => 125000,
                'zones' => [
                    ['name' => 'Zona 1 (Marabahan Kota & Ulu Benteng)', 'coverage_areas' => 'Marabahan Kota, Ulu Benteng, Penghulu, Bagus', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Cerbon & Bakumpai)', 'coverage_areas' => 'Cerbon, Bakumpai, Lepasan, Karya Baru', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 13000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 65],
                    ['name' => 'Zona 3 (Kuripan & Tabukan)', 'coverage_areas' => 'Tabukan, Kuripan, Barambai, Wanaraya', 'min_distance_km' => 7, 'max_distance_km' => 16, 'delivery_fee' => 19000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 95],
                ],
            ],
            [
                'name' => 'TaniKita Anjir Muara & Tamban',
                'slug' => 'batola-anjir-muara',
                'city' => 'Anjir Muara',
                'region' => 'Kab. Barito Kuala',
                'address' => 'Jl. Trans Kalimantan Km 20, Anjir Muara Kota, Kab. Barito Kuala',
                'phone' => '0511-6748820',
                'opening_hours' => '07:00 - 20:00 WITA',
                'latitude' => -3.2085000,
                'longitude' => 114.5138000,
                'coverage_radius_km' => 15,
                'is_hub' => false,
                'delivery_fee' => 13000,
                'free_delivery_min' => 125000,
                'zones' => [
                    ['name' => 'Zona 1 (Anjir Muara & Pasar Lama)', 'coverage_areas' => 'Anjir Muara Kota, Anjir Serapat, Patih Muhur', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Tamban & Mekarsari)', 'coverage_areas' => 'Tamban Raya, Jelapat Baru, Mekarsari, Purwosari', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 13000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 65],
                    ['name' => 'Zona 3 (Anjir Pasar & Tabunganen)', 'coverage_areas' => 'Anjir Pasar, Tabunganen, Beringin Kencana', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 19000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 95],
                ],
            ],
            [
                'name' => 'TaniKita Pelaihari',
                'slug' => 'tanah-laut-pelaihari',
                'city' => 'Pelaihari',
                'region' => 'Kab. Tanah Laut',
                'address' => 'Jl. A. Yani No. 19, Kel. Angsau, Kec. Pelaihari, Kab. Tanah Laut',
                'phone' => '0512-21890',
                'opening_hours' => '07:00 - 20:30 WITA',
                'latitude' => -3.7995000,
                'longitude' => 114.7695000,
                'coverage_radius_km' => 16,
                'is_hub' => false,
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
                'zones' => [
                    ['name' => 'Zona 1 (Angsau & Kota Pelaihari)', 'coverage_areas' => 'Angsau, Karang Taruna, Pabahanan, Sarang Halang', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Atu-Atu & Matah)', 'coverage_areas' => 'Atu-Atu, Matah, Panggung, Bumi Jaya', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 12000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Bajuin & Takisung)', 'coverage_areas' => 'Bajuin, Takisung, Panyipatan, Jorong', 'min_distance_km' => 7, 'max_distance_km' => 16, 'delivery_fee' => 18000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
            [
                'name' => 'TaniKita Bati-Bati & Tambang Ulang',
                'slug' => 'tanah-laut-bati-bati',
                'city' => 'Bati-Bati',
                'region' => 'Kab. Tanah Laut',
                'address' => 'Jl. A. Yani Km 38 No. 7, Kec. Bati-Bati, Kab. Tanah Laut',
                'phone' => '0512-25418',
                'opening_hours' => '07:00 - 20:00 WITA',
                'latitude' => -3.6194000,
                'longitude' => 114.7485000,
                'coverage_radius_km' => 15,
                'is_hub' => false,
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
                'zones' => [
                    ['name' => 'Zona 1 (Bati-Bati & Nusa Indah)', 'coverage_areas' => 'Bati-Bati, Nusa Indah, Padang, Bentok Kampung', 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => 9000, 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
                    ['name' => 'Zona 2 (Tambang Ulang & Liang Anggang Selatan)', 'coverage_areas' => 'Tambang Ulang, Gunung Raja, Sungai Jelai, Kait-Kait', 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => 12000, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
                    ['name' => 'Zona 3 (Kurau & Bumi Makmur)', 'coverage_areas' => 'Kurau, Bumi Makmur, Pandahan, Benua Raya', 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => 18000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
                ],
            ],
        ];

        $stores = collect();
        foreach ($storesData as $data) {
            $zones = $data['zones'];
            unset($data['zones']);

            $store = Store::query()->updateOrCreate(['slug' => $data['slug']], $data);
            $stores->push($store);

            $keepZoneNames = [];
            foreach ($zones as $z) {
                $keepZoneNames[] = $z['name'];
                StoreDeliveryZone::query()->updateOrCreate(
                    ['store_id' => $store->id, 'name' => $z['name']],
                    array_merge($z, ['is_active' => true])
                );
            }
            StoreDeliveryZone::query()
                ->where('store_id', $store->id)
                ->whereNotIn('name', $keepZoneNames)
                ->delete();
        }

        $categoriesData = [
            [
                'name' => 'Sayuran',
                'slug' => 'sayuran',
                'layer' => 'fresh',
                'icon' => 'leaf',
                'description' => 'Sayur daun hidroponik & umbi segar panen pagi',
                'sort_order' => 1,
            ],
            [
                'name' => 'Buah-buahan',
                'slug' => 'buah-buahan',
                'layer' => 'fresh',
                'icon' => 'apple',
                'description' => 'Buah lokal & impor pilihan di ruang dingin 4°C',
                'sort_order' => 2,
            ],
            [
                'name' => 'Daging & Unggas',
                'slug' => 'daging-unggas',
                'layer' => 'fresh',
                'icon' => 'beef',
                'description' => 'Daging sapi segar & ayam fillet Japfa rantai dingin',
                'sort_order' => 3,
            ],
            [
                'name' => 'Ikan & Seafood',
                'slug' => 'ikan-seafood',
                'layer' => 'fresh',
                'icon' => 'fish',
                'description' => 'Fillet ikan & udang kupas beku higienis',
                'sort_order' => 4,
            ],
            [
                'name' => 'Telur, Tahu & Tempe',
                'slug' => 'telur-tahu-tempe',
                'layer' => 'fresh',
                'icon' => 'egg',
                'description' => 'Telur ayam omega-3 & tempe daun harian',
                'sort_order' => 5,
            ],
            [
                'name' => 'Bumbu & Rempah',
                'slug' => 'bumbu-rempah',
                'layer' => 'fresh',
                'icon' => 'flame',
                'description' => 'Bawang, cabai rawit & daun bumbu dapur',
                'sort_order' => 6,
            ],
            [
                'name' => 'Susu & Dairy',
                'slug' => 'susu-olahan',
                'layer' => 'daily_needs',
                'icon' => 'milk',
                'description' => 'Ultra Milk Ultrajaya, keju Kraft & yogurt Cimory',
                'sort_order' => 7,
            ],
            [
                'name' => 'Sembako & Minyak',
                'slug' => 'sembako-minyak',
                'layer' => 'daily_needs',
                'icon' => 'droplet',
                'description' => 'Minyak goreng Bimoli, gula tebu Gulaku & kebutuhan pokok',
                'sort_order' => 8,
            ],
            [
                'name' => 'Beras & Biji-bijian',
                'slug' => 'beras-biji',
                'layer' => 'daily_needs',
                'icon' => 'wheat',
                'description' => 'Beras Sania, Jasmine Pandan & beras lokal Siam Unus Banjar',
                'sort_order' => 9,
            ],
            [
                'name' => 'Mi Instan & Makanan Kering',
                'slug' => 'mi-makanan-kering',
                'layer' => 'daily_needs',
                'icon' => 'package',
                'description' => 'Indomie, Mie Sedaap, oatmeal & stok makanan kering grosir',
                'sort_order' => 10,
            ],
            [
                'name' => 'Minuman, Kopi & Teh',
                'slug' => 'minuman-kopi-teh',
                'layer' => 'daily_needs',
                'icon' => 'coffee',
                'description' => 'Kapal Api, SariWangi, Le Minerale kemasan harian & karton',
                'sort_order' => 11,
            ],
            [
                'name' => 'Siap Masak & Frozen',
                'slug' => 'siap-masak-umkm',
                'layer' => 'value_added',
                'icon' => 'sparkles',
                'description' => 'Sayur sop cuci bersih, buah potong segar & nugget dingin',
                'sort_order' => 12,
            ],
        ];

        $activeSlugs = collect($categoriesData)->pluck('slug')->all();

        $categories = collect();
        foreach ($categoriesData as $cat) {
            $categories->put($cat['slug'], Category::query()->updateOrCreate(['slug' => $cat['slug']], $cat));
        }

        $productsData = [
            [
                'category' => 'ikan-seafood',
                'sku' => 'TK-IKN-001',
                'name' => 'Norwegian Salmon Steak Potong',
                'slug' => 'ikan-patin-segar-potong-bersih',
                'unit' => '200 gr / pack',
                'price' => 68000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Frozen Vacuum · Kaya Omega-3',
                'short_description' => 'Potongan steak salmon tebal siap panggang atau tim.',
                'description' => 'Potongan ikan salmon segar dikemas vakum beku cepat (IQF) untuk menjaga nutrisi Omega-3, ideal untuk menu keluarga dan MPASI.',
                'image' => 'images/products/ikan-salmon.jpg',
                'variants' => [
                    ['label' => '200 gr / pack', 'unit_type' => 'gram', 'unit_value' => 200, 'price' => 68000, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '400 gr / pack', 'unit_type' => 'gram', 'unit_value' => 400, 'price' => 132000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'ikan-seafood',
                'sku' => 'TK-IKN-002',
                'name' => 'CP Prima Udang Vaname Kupas',
                'slug' => 'udang-vaname-kupas-segar',
                'unit' => '250 gr / pack',
                'price' => 34500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => false,
                'is_private_label' => false,
                'origin' => 'CP Prima · Kupas Bersih',
                'short_description' => 'Sudah dikupas kulit & belah punggung, tinggal masak.',
                'description' => 'Udang vaname kupas bersih ukuran sedang, manis kenyal tanpa repot mengupas, cocok untuk capcay, udang goreng mentega, dan tom yum.',
                'image' => 'images/products/udang-vaname.jpg',
                'variants' => [
                    ['label' => '250 gr / pack', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 34500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '500 gr / pack', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 66000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'telur-tahu-tempe',
                'sku' => 'TK-TLR-001',
                'name' => 'Telur Ayam Negeri Omega-3',
                'slug' => 'telur-ayam-negeri-omega',
                'unit' => '10 butir / pack',
                'price' => 24500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Peternak Mitra · Tray Aman',
                'short_description' => 'Kuning telur oranye pekat, cangkang tebal bersih.',
                'description' => 'Telur ayam segar kaya Omega-3 yang disortir setiap hari dan dikemas tray pelindung anti pecah.',
                'image' => 'images/products/telur-omega.jpg',
                'variants' => [
                    ['label' => '10 butir / pack', 'unit_type' => 'butir', 'unit_value' => 10, 'price' => 24500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '15 butir / pack', 'unit_type' => 'butir', 'unit_value' => 15, 'price' => 35500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '30 butir / tray', 'unit_type' => 'butir', 'unit_value' => 30, 'price' => 68000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'telur-tahu-tempe',
                'sku' => 'TK-TLR-002',
                'name' => 'Tempe Kedelai Murni Bungkus Daun',
                'slug' => 'tempe-kedelai-murni-organik',
                'unit' => '1 papan (350 gr)',
                'price' => 8500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => false,
                'is_private_label' => false,
                'origin' => 'Pengrajin Lokal · Non-GMO',
                'short_description' => 'Kedelai padat gurih dibungkus daun pisang segar.',
                'description' => 'Tempe tradisional kedelai pilihan produksi pagi hari dengan aroma khas daun pisang, gurih untuk mendoan, bacem, maupun orek.',
                'image' => 'images/products/tempe-daun.jpg',
                'variants' => [
                    ['label' => '1 papan (350 gr)', 'unit_type' => 'papan', 'unit_value' => 1, 'price' => 8500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '2 papan (700 gr)', 'unit_type' => 'papan', 'unit_value' => 2, 'price' => 16000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'bumbu-rempah',
                'sku' => 'TK-BMB-001',
                'name' => 'Bawang Bombai Kuning Besar',
                'slug' => 'bawang-bombai-segar',
                'unit' => '500 gr',
                'price' => 19500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Selandia Baru · Kering Bersih',
                'short_description' => 'Umbi keras padat, manis harum saat ditumis.',
                'description' => 'Bawang bombai ukuran besar pilihan dapur rumah tangga dan katering, tahan simpan di suhu ruang sejuk.',
                'image' => 'images/products/bawangbombai.webp',
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 10500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 19500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 37000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'susu-olahan',
                'sku' => 'TK-SSU-001',
                'name' => 'Ultra Milk Susu UHT Full Cream',
                'slug' => 'ultra-milk-susu-uht-full-cream',
                'unit' => '1 L / karton',
                'price' => 21500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Ultrajaya · Susu Segar UHT',
                'short_description' => 'Susu cair segar alami PT Ultrajaya, gurih kaya kalsium.',
                'description' => 'Ultra Milk Full Cream dari PT Ultrajaya Milk Industry Tbk diproses secara UHT dari susu sapi segar berkualitas. Cocok untuk diminum dingin, campuran kopi susu, sereal, maupun baking.',
                'image' => 'images/products/ultramilk-uht.jpg',
                'variants' => [
                    ['label' => '250 ml / kotak', 'unit_type' => 'ml', 'unit_value' => 250, 'price' => 6900, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 L / karton', 'unit_type' => 'liter', 'unit_value' => 1, 'price' => 21500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '2 L (2 × 1 L)', 'unit_type' => 'liter', 'unit_value' => 2, 'price' => 41500, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sembako-minyak',
                'sku' => 'TK-MNY-002',
                'name' => 'Gulaku Gula Tebu Premium',
                'slug' => 'gula-pasir-kristal-putih',
                'unit' => '1 kg / pack',
                'price' => 18500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Sugar Group · 100% Tebu Asli',
                'short_description' => 'Kristal bersih alami, cepat larut untuk minuman & kue.',
                'description' => 'Gulaku Gula Tebu Premium diproduksi dari tebu segar pilihan dengan standar higienis tinggi, manis murni tanpa pemutih.',
                'image' => 'images/products/gulaku-pack.jpg',
                'variants' => [
                    ['label' => '500 gr / pack', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 9800, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 kg / pack', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 18500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'beras-biji',
                'sku' => 'TK-SMB-001',
                'name' => 'Sari Padi Beras Jasmine Pandan',
                'slug' => 'beras-tanikita-anjir-muara-5kg',
                'unit' => '5 kg / sak',
                'price' => 74500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Sari Padi · Beras Wangi & Pulen',
                'short_description' => 'Butir utuh putih bersih, nasi pulen wangi pandan.',
                'description' => 'Beras Jasmine Pandan kualitas premium dari padi pilihan Indonesia, menghasilkan nasi putih yang pulen, harum alami, dan tanpa pemutih.',
                'image' => 'images/products/beras-sak.jpg',
                'variants' => [
                    ['label' => '2,5 kg / pack', 'unit_type' => 'kg', 'unit_value' => 2.5, 'price' => 38500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '5 kg / sak', 'unit_type' => 'kg', 'unit_value' => 5, 'price' => 74500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '10 kg / sak', 'unit_type' => 'kg', 'unit_value' => 10, 'price' => 146000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'beras-biji',
                'sku' => 'TK-SMB-002',
                'name' => 'Beras Siam Unus Banjar Asli',
                'slug' => 'beras-siam-unus-tanikita-2kg',
                'unit' => '2 kg / pack',
                'price' => 36000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => false,
                'is_private_label' => true,
                'origin' => 'Petani Lokal · Barito Kuala',
                'short_description' => 'Beras khas Banjar bertekstur pera lembut untuk soto & ketupat.',
                'description' => 'Beras Siam Unus asli penggilingan petani Barito Kuala, pilihan utama untuk hidangan soto Banjar, nasi kuning, dan lontong.',
                'image' => 'images/products/beras-siam.jpg',
                'variants' => [
                    ['label' => '2 kg / pack', 'unit_type' => 'kg', 'unit_value' => 2, 'price' => 36000, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '5 kg / karung', 'unit_type' => 'kg', 'unit_value' => 5, 'price' => 86000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'ikan-seafood',
                'sku' => 'TK-IKN-003',
                'name' => 'Ikan Patin Sungai Banjar Potong Bersih',
                'slug' => 'ikan-patin-sungai-banjar-potong',
                'unit' => '500 gr / pack',
                'price' => 24500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Tambak Kalsel · Siap Masak',
                'short_description' => 'Sudah disiangi & dipotong rapi, tidak bau tanah.',
                'description' => 'Ikan patin segar hasil budidaya air mengalir Kalimantan Selatan, dibersihkan higienis siap untuk patin baubar atau pindang kuning.',
                'image' => 'images/products/ikan-patin.jpg',
                'b2b_min_qty' => 10,
                'b2b_price' => 21000,
                'variants' => [
                    ['label' => '500 gr / pack', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 24500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '1 kg / pack', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 46500, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'bumbu-rempah',
                'sku' => 'TK-BMB-004',
                'name' => 'Bawang Merah Brebes Super',
                'slug' => 'bawang-merah-brebes-super',
                'unit' => '500 gr',
                'price' => 24500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Brebes · Kering & Harum',
                'short_description' => 'Umbi padat merah keunguan, sangat harum saat digoreng.',
                'description' => 'Bawang merah kualitas super pilihan dapur Nusantara dan restoran, kering alami dan tahan lama.',
                'image' => 'images/products/bawang-merah.jpg',
                'b2b_min_qty' => 10,
                'b2b_price' => 21500,
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 13000, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 24500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 47000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sembako-minyak',
                'sku' => 'TK-MNY-005',
                'name' => 'SunCo Minyak Goreng Baik Pouch',
                'slug' => 'sunco-minyak-goreng-pouch-2l',
                'unit' => '2 L / pouch',
                'price' => 41500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'SunCo · 5× Penyaringan',
                'short_description' => 'Bening mengalir seperti air, sedikit nempel di makanan.',
                'description' => 'Minyak goreng SunCo melalui 5 tahap proses penyaringan sehingga tidak mudah beku dan menjaga gorengan tetap ringan.',
                'image' => 'images/products/sunco-minyak.jpg',
                'b2b_min_qty' => 6,
                'b2b_price' => 38500,
                'variants' => [
                    ['label' => '1 L / pouch', 'unit_type' => 'liter', 'unit_value' => 1, 'price' => 21500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '2 L / pouch', 'unit_type' => 'liter', 'unit_value' => 2, 'price' => 41500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'beras-biji',
                'sku' => 'TK-SMB-003',
                'name' => 'Beras Sania Premium Pulen',
                'slug' => 'beras-sania-premium-5kg',
                'unit' => '5 kg / sak',
                'price' => 76500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Wilmar · Padi Pilihan',
                'short_description' => 'Diproses teknologi Jepang, pulen alami tanpa pemutih.',
                'description' => 'Beras Sania Premium menghasilkan nasi putih pulen yang lembut sepanjang hari untuk kebutuhan rumah tangga maupun katering.',
                'image' => 'images/products/beras-sania.jpg',
                'b2b_price' => 71500,
                'variants' => [
                    ['label' => '5 kg / sak', 'unit_type' => 'kg', 'unit_value' => 5, 'price' => 76500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '10 kg / sak', 'unit_type' => 'kg', 'unit_value' => 10, 'price' => 149500, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'mi-makanan-kering',
                'sku' => 'TK-MKR-003',
                'name' => 'Quaker Oats Instant Merah',
                'slug' => 'quaker-oats-instant-800gr',
                'unit' => '800 gr / pack',
                'price' => 42500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Quaker · 100% Oat Utuh',
                'short_description' => 'Tinggi serat larut, siap seduh air panas dalam 3 menit.',
                'description' => 'Quaker Oats Instant merah dari gandum utuh Australia untuk sarapan sehat bergizi keluarga maupun menu overnight oats.',
                'image' => 'images/products/quaker-oats.jpg',
                'b2b_min_qty' => 6,
                'b2b_price' => 38500,
                'variants' => [
                    ['label' => '200 gr / pack', 'unit_type' => 'gram', 'unit_value' => 200, 'price' => 13500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '800 gr / pack', 'unit_type' => 'gram', 'unit_value' => 800, 'price' => 42500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-RCGTFA',
                'name' => 'Spicy Wings Fiesta 400 g',
                'slug' => 'spicy-wings-fiesta-400-g-ghku',
                'unit' => '400 gram / pack',
                'price' => 57000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'PT Charoen Pokphand Indonesia Tbk',
                'short_description' => 'Fiesta Spicy Wings 500 gram adalah sayap ayam goreng pedas siap saji yang terbuat dari daging ayam pilihan berkualitas tinggi dan dibalut dengan bumbu rempah pedas khas Fiesta. Setiap potongan sayap memiliki tekstur renyah di luar dan juicy di dalam,...',
                'description' => 'Fiesta Spicy Wings 500 gram adalah sayap ayam goreng pedas siap saji yang terbuat dari daging ayam pilihan berkualitas tinggi dan dibalut dengan bumbu rempah pedas khas Fiesta. Setiap potongan sayap memiliki tekstur renyah di luar dan juicy di dalam, menghadirkan sensasi pedas gurih yang menggugah selera. Cocok dinikmati sebagai camilan, lauk makan siang, atau sajian spesial di acara keluarga. Mudah disiapkan hanya dengan digoreng hingga keemasan, Fiesta Spicy Wings menjadi pilihan praktis dan lezat bagi pecinta ayam pedas. Dikemas dalam ukuran 500 gram yang praktis dan higienis untuk stok di rumah.',
                'image' => 'storage/products/NokpFhITmdD5c9pKJzKf32ui6hoKz3CknzAnbiAc.webp',
                'gallery_images' => ['storage/products/Gzd4be3fLTxz73Y3kbzVJNmnOz85lUDJ6miTRERF.webp'],
                'variants' => [
                    ['label' => '400 gram / pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 57000, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-LB0OMH',
                'name' => 'ABC Sarden Saus Ekstra Pedas',
                'slug' => 'abc-sarden-saus-ekstra-pedas-1uum',
                'unit' => '155 gram/pack',
                'price' => 18500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'PT Heinz ABC Indonesia',
                'short_description' => 'ABC Sarden Saus Ekstra Pedas menawarkan rasa sarden dalam saus cabai yang lebih pedas dan menggugah selera. Bagi penggemar makanan pedas, sarden ini adalah pilihan yang sempurna untuk menemani makan dengan nasi panas atau masakan lainnya. Produk suda...',
                'description' => 'ABC Sarden Saus Ekstra Pedas menawarkan rasa sarden dalam saus cabai yang lebih pedas dan menggugah selera. Bagi penggemar makanan pedas, sarden ini adalah pilihan yang sempurna untuk menemani makan dengan nasi panas atau masakan lainnya. Produk sudah terverifikasi halal.',
                'image' => 'storage/products/kidcCsmQv91sSLjIGd0HgjBkZsppfPdkGkHj611M.webp',
                'b2b_price' => 17000,
                'variants' => [
                    ['label' => '155 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 18500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-YC1VXU',
                'name' => 'Corned Beef Pronas',
                'slug' => 'corned-beef-pronas-blig',
                'unit' => '340 gram/pack',
                'price' => 44100,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'PT Bahtera Wiraniaga Internusa',
                'short_description' => 'Kornet sapi yang terbuat dari daging sapi pilihan. Dapat dimasak atau dipanaskan sebentar, diolah menjadi perkedel, campuran saus pasta, dimasak orak arik, dan lain sebagainya. Produk sudah terverifikasi halal.',
                'description' => 'Kornet sapi yang terbuat dari daging sapi pilihan. Dapat dimasak atau dipanaskan sebentar, diolah menjadi perkedel, campuran saus pasta, dimasak orak arik, dan lain sebagainya. Produk sudah terverifikasi halal.',
                'image' => 'storage/products/s9WTicIGHabLxmXBVjBxfF4QUojAa9AkkTgaT69N.webp',
                'gallery_images' => ['storage/products/ChuEBiOBAe7nTedMlpB5YSjPbNM9cQR9cjXHOtRZ.webp'],
                'b2b_price' => 40000,
                'variants' => [
                    ['label' => '340 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 44100, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-QYM56F',
                'name' => 'Chicken Nugget Kanzler 450 g',
                'slug' => 'chicken-nugget-kanzler-450-g-xfuu',
                'unit' => '450 gram/pack',
                'price' => 47900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Nugget ayam siap masak. Terbuat dari daging ayam pilihan. Teksturnya renyah di luar dan juicy di dalam. Cocok untuk camilan, bekal, atau lauk makan. Produk sudah terverifikasi halal.',
                'description' => 'Nugget ayam siap masak. Terbuat dari daging ayam pilihan. Teksturnya renyah di luar dan juicy di dalam. Cocok untuk camilan, bekal, atau lauk makan. Produk sudah terverifikasi halal.',
                'image' => 'storage/products/daL0NSWhJNc8IXGHmyecTcQ7yPvhEf3SvrozZgGG.webp',
                'gallery_images' => ['storage/products/M9y1E4D3wmDOUIaM5px5lzkViat1NHqsIezwiAKo.webp', 'storage/products/KKJPd2bH3mHvuUlVSFXdUcIRMuTKItb4wwwTlNuG.webp', 'storage/products/XVZWuQ1PF8tpaCvj5otOw9k1s4NgrJBMqDw4p34T.webp'],
                'variants' => [
                    ['label' => '450 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 47900, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-LBZMVO',
                'name' => 'Chicken Nugget So Good 400 g',
                'slug' => 'chicken-nugget-so-good-400-g-3try',
                'unit' => '400 gram/pack',
                'price' => 49900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'So Good Chicken Nugget 400 gram adalah nugget ayam favorit keluarga yang terbuat dari daging ayam pilihan berkualitas tinggi dan bumbu rempah yang meresap sempurna untuk menghasilkan rasa gurih, renyah di luar, dan lembut di dalam. Cocok dinikmati se...',
                'description' => 'So Good Chicken Nugget 400 gram adalah nugget ayam favorit keluarga yang terbuat dari daging ayam pilihan berkualitas tinggi dan bumbu rempah yang meresap sempurna untuk menghasilkan rasa gurih, renyah di luar, dan lembut di dalam. Cocok dinikmati sebagai camilan, lauk makan siang, atau bekal praktis anak-anak. So Good Chicken Nugget mudah disiapkan hanya dengan digoreng sebentar, menjadikannya solusi cepat untuk sajian lezat kapan saja. Dikemas dalam ukuran 400 gram yang praktis dan higienis, produk ini hadir sebagai pilihan tepat untuk melengkapi kebutuhan dapur keluarga sehari-hari.',
                'image' => 'storage/products/gs8zxUHT6k9ztnSo5KTnb3s0nhxAgz9zLdsZWIz1.webp',
                'gallery_images' => ['storage/products/awrp3EfmceuNLceMm0s4wgIWyLJuk7n3211Qblu9.webp', 'storage/products/hv4ijS6juNMTbUnvBEw2nXxZLTWEPUt0XKHD5MdP.webp'],
                'variants' => [
                    ['label' => '400 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 49900, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'minuman-kopi-teh',
                'sku' => 'TK-XNI5HU',
                'name' => 'Teh Kotak Jasmine',
                'slug' => 'teh-kotak-minuman-teh-jasmine-teh-kotak-f30a',
                'unit' => '300 ml',
                'price' => 4400,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Teh melati siap minum. Terbuat dari daun teh pilihan dan aroma bunga melati. Disajikan dingin lebih nikmat. Produk sudah terverifikasi halal.',
                'description' => 'Teh melati siap minum. Terbuat dari daun teh pilihan dan aroma bunga melati. Disajikan dingin lebih nikmat. Produk sudah terverifikasi halal.',
                'image' => 'storage/products/9c1zyCyv9DjG9nWG1Scm3bw4eMCESUtmfhAPg9LT.webp',
                'gallery_images' => ['storage/products/rQvXmSrS2A8siZmb5R5qrfm4mFER0Ox0sonekmBz.webp'],
                'variants' => [
                    ['label' => '300 ml', 'unit_type' => 'ml', 'unit_value' => 1, 'price' => 4400, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-VYFKFT',
                'name' => 'Bayam Hijau',
                'slug' => 'bayam-hijau-knme',
                'unit' => '1 ikat',
                'price' => 2500,
                'flash_sale_price' => 1500,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Sedang low season, ukuran beragam dan sedikit berlubang. Namun rasa dan manfaatnya tetap sama. Cocok untuk sayur bening, tumis bayam jagung, omelet, keripik bayam, dan lain-lain. 300 gr bayam hijau dapat menjadi satu gelas bayam masak. Terdapat poten...',
                'description' => 'Sedang low season, ukuran beragam dan sedikit berlubang. Namun rasa dan manfaatnya tetap sama. Cocok untuk sayur bening, tumis bayam jagung, omelet, keripik bayam, dan lain-lain. 300 gr bayam hijau dapat menjadi satu gelas bayam masak. Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack',
                'image' => 'storage/products/w5E3m45blVdgPnsMMpnmVQ4v2SjGp1p8iSy18IXJ.webp',
                'gallery_images' => ['storage/products/UFATcqRTDH0a8YlzFmOEzIRt0xxUcdFeGw33dlkA.webp', 'storage/products/8aXzIVhWsIH2gH5sROdtx0MDJ6xZHBRrlirBdyEP.webp'],
                'variants' => [
                    ['label' => '1 ikat', 'unit_type' => 'ikat', 'unit_value' => 1, 'price' => 2500, 'flash_sale_price' => 1500, 'is_default' => true],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-VTF2NN',
                'name' => 'Jagung Manis Kulit',
                'slug' => 'jagung-manis-kulit-lw56',
                'unit' => '1 kg',
                'price' => 3400,
                'flash_sale_price' => 2500,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Tersedia dalam pilihan imperfect dan konvensional. Jagung manis kulit imperfect memiliki kulit yang agak terbuka. Namun kualitas, rasa, dan manfaat jagung tetap sama.

Jagung manis memiliki rasa yang lebih manis dari jagung biasa. Khususnya setelah...',
                'description' => 'Tersedia dalam pilihan imperfect dan konvensional. Jagung manis kulit imperfect memiliki kulit yang agak terbuka. Namun kualitas, rasa, dan manfaat jagung tetap sama.

Jagung manis memiliki rasa yang lebih manis dari jagung biasa. Khususnya setelah dimasak. Biasa digunakan dalam berbagai masakan atau diolah sebagai jagung bakar. Masih memiliki kulit luar berwarna hijau - putih. Sehingga lebih awet dan tahan lama untuk disimpan. Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack Produk ini dapat digunakan sebagai menu MPASI',
                'image' => 'storage/products/Ch9LbREMGOwvAGxqMLP79GkwxEUzcGDO4ukWdgLP.webp',
                'gallery_images' => ['storage/products/F5fMaEfoeIthZ3eVbnyGqoJiD6rtZTh1BqNzocLC.webp'],
                'variants' => [
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 3400, 'flash_sale_price' => 2500, 'is_default' => true],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-LA2DCB',
                'name' => 'Wortel Berastagi',
                'slug' => 'wortel-berastagi-mo6t',
                'unit' => '1 kg',
                'price' => 25400,
                'flash_sale_price' => 24000,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Produk segar pilihan harian TaniKita.',
                'description' => 'Produk segar pilihan harian TaniKita.',
                'image' => 'storage/products/QTtZpYVHbC1FMFXgr81jAfgygdJoopn8KWsYvZJ7.webp',
                'gallery_images' => ['storage/products/TsUSWT1esNNTYwvrotk36pCbhT2x5qnjUQNhqMvO.webp', 'storage/products/MDIotqro2DlsNgkLq8sWkYQ994RtLK2bJ2wDxiNS.webp'],
                'variants' => [
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 25400, 'flash_sale_price' => 24000, 'is_default' => true],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-NDXLEU',
                'name' => 'Cabai Merah Keriting',
                'slug' => 'cabai-merah-keriting-pohh',
                'unit' => '50 gram/pack',
                'price' => 5900,
                'flash_sale_price' => 4000,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Cabai merah keriting memiliki ukuran kecil, bentuk memanjang, dan permukaan yang tidak rata. Umumnya digunakan sebagai penambah rasa pedas atau pewarna merah pada masakan. Cabai Keriting Ekonomis disarankan untuk segera diolah dan tidak disimpan lebi...',
                'description' => 'Cabai merah keriting memiliki ukuran kecil, bentuk memanjang, dan permukaan yang tidak rata. Umumnya digunakan sebagai penambah rasa pedas atau pewarna merah pada masakan. Cabai Keriting Ekonomis disarankan untuk segera diolah dan tidak disimpan lebih dari 2 hari. Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack',
                'image' => 'storage/products/LDQNs08CKeU63fg8UyVrfP0yUtJVBaFC8uHyISDq.webp',
                'gallery_images' => ['storage/products/vtB9eUnRVXns1Qt9G8lZhbw8SlxX1z87JVSP7f5y.webp'],
                'variants' => [
                    ['label' => '50 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 5900, 'flash_sale_price' => 4000, 'is_default' => true],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-9HPK5V',
                'name' => 'Paket Masak Tumis Brokoli',
                'slug' => 'paket-masak-tumis-brokoli-pouo',
                'unit' => '1 pack',
                'price' => 19900,
                'flash_sale_price' => 18000,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => '1 Paket Masak Tumis Brokoli terdiri dari:
-Brokoli Potong 250 gram
-Bawang Putih 40 gram',
                'description' => '1 Paket Masak Tumis Brokoli terdiri dari:
-Brokoli Potong 250 gram
-Bawang Putih 40 gram',
                'image' => 'storage/products/34mmVStsvaweH8R6Pt8IE5tOWKiBGi9GMK0TBBOV.webp',
                'gallery_images' => ['storage/products/cdgXsFucrBWl62GRX1ErZr9dkSgJFAxCDW2ZvsxZ.webp'],
                'variants' => [
                    ['label' => '1 pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 19900, 'flash_sale_price' => 18000, 'is_default' => true],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-SKBUKA',
                'name' => 'Mangga Harum Manis',
                'slug' => 'mangga-harum-manis-zwes',
                'unit' => '1 pcs',
                'price' => 8900,
                'flash_sale_price' => 8000,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Sesuai namanya, Mangga Harum Manis memiliki aroma harum yang khas dengan rasa yang sangat manis ketika sudah matang sempurna. Cocok dibuat jus, dimakan sebagai camilan sehat, dibuat selai, atau kreasi lainnya.

Mangga akan maksimal matang pada hari...',
                'description' => 'Sesuai namanya, Mangga Harum Manis memiliki aroma harum yang khas dengan rasa yang sangat manis ketika sudah matang sempurna. Cocok dibuat jus, dimakan sebagai camilan sehat, dibuat selai, atau kreasi lainnya.

Mangga akan maksimal matang pada hari ke-3 dan dapat dicek secara berkala. 

Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack.',
                'image' => 'storage/products/v7A2dImEDhv8QiKieRgMhz4Oxqueg4kNvBs1M1nx.webp',
                'gallery_images' => ['storage/products/yUqtRMIgir5zdHtpDOjFpz6FqcwYv3gAIPOUaAdf.webp', 'storage/products/RIteetWQE6S3IvrnE37du07zqjW2JCNF5BSvlmTN.webp'],
                'variants' => [
                    ['label' => '1 pcs', 'unit_type' => 'pcs', 'unit_value' => 1, 'price' => 8900, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 26500, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-ZSCXYJ',
                'name' => 'Pisang Cavendish',
                'slug' => 'pisang-cavendish-gu0f',
                'unit' => '500 gram/pack',
                'price' => 13500,
                'flash_sale_price' => 10000,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Pisang Cavendish Imperfect adalah pisang cavendish yang memiliki defect dan tidak full sisir, namun masih layak untuk dikonsumsi.

Pisang Cavendish RTE (ready to eat) adalah pisang siap untuk dikonsumsi tanpa perlu menunggu matang dan memiliki kuli...',
                'description' => 'Pisang Cavendish Imperfect adalah pisang cavendish yang memiliki defect dan tidak full sisir, namun masih layak untuk dikonsumsi.

Pisang Cavendish RTE (ready to eat) adalah pisang siap untuk dikonsumsi tanpa perlu menunggu matang dan memiliki kulit kuning ada bercak hitam, berdaging putih, juga memiliki rasa manis yang lembut di mulut.

Pisang cavendish memiliki tekstur yang lembut dan rasanya manis. Cocok untuk sarapan, bekal, atau sebagai topping smoothies dan makanan lainnya. Kulit pisang cenderung kuning mulus, namun ada juga yang memiliki sedikit bercak hitam. Produk ini dapat digunakan sebagai menu MPASI. Tunggu 2-3 hari agar matang sempurna. 

Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack.',
                'image' => 'storage/products/ioKNG9TpXeNkk518txyggyz3Esv4H7BurqkJ1TK2.webp',
                'gallery_images' => ['storage/products/OOlqkIfiX3SKb1mf1Mou7RHmmGwasnBWMLSDqhhH.webp', 'storage/products/tC8rfqTjxA7TpON8X6f7qik4jArTlCfQ11fQT0gr.webp'],
                'variants' => [
                    ['label' => '500 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 13500, 'flash_sale_price' => 10000, 'is_default' => true],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-VM7FTT',
                'name' => 'Bundle 2 Strawberry Golden Berries',
                'slug' => 'bundle-2-strawberry-golden-berries-zunp',
                'unit' => '250 gr',
                'price' => 57600,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Pada foto terakhir sebagai perbandingan antara Strawberry Golden Berries-Celebrations-Sweethearts (kiri-kanan).

Ditanam secara hidroponik. Lebih segar, sehat, dan berkualitas. Strawberry Golden Berries Hidroponik memiliki warna merah dengan biji k...',
                'description' => 'Pada foto terakhir sebagai perbandingan antara Strawberry Golden Berries-Celebrations-Sweethearts (kiri-kanan).

Ditanam secara hidroponik. Lebih segar, sehat, dan berkualitas. Strawberry Golden Berries Hidroponik memiliki warna merah dengan biji kuning kecil. Daging buah juicy dengan rasa manis cenderung asam segar. Cocok untuk camilan, selai, smoothies, jus, dan berbagai kreasi lainnya.

Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack.',
                'image' => 'storage/products/EQAS5zZZsgYsKsQNAQMldbD6KBD2O5C3DwC1hhVp.webp',
                'gallery_images' => ['storage/products/ENWpaPSCgdNCX1Uqov9tpVvRoeGTO1wBJqrON9Iy.webp', 'storage/products/ByPDeSmKoYrROTzNEdGg8ZUs8FJB89gcIj6kuspS.webp'],
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 57600, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '250 gram / pack', 'unit_type' => 'pack', 'unit_value' => 2, 'price' => 109900, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-BGX3FT',
                'name' => 'Apel Fuji Blush Impor',
                'slug' => 'apel-fuji-blush-impor-ldjp',
                'unit' => '1 kg',
                'price' => 78800,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Apel Fuji Blush asal RRC. Apel Fuji Blush memiliki ukuran yang lebih besar dengan rasa yang lebih manis dibandingkan varietas Fuji lainnya. Teksturnya crunchy dengan sentuhan asam segar yang seimbang, serta aroma yang lebih harum dibanding Fuji biasa...',
                'description' => 'Apel Fuji Blush asal RRC. Apel Fuji Blush memiliki ukuran yang lebih besar dengan rasa yang lebih manis dibandingkan varietas Fuji lainnya. Teksturnya crunchy dengan sentuhan asam segar yang seimbang, serta aroma yang lebih harum dibanding Fuji biasa.

Apel Fuji Blush Ekonomis merupakan Apel Fuji Blush Impor yang memiliki defect yang TIDAK mempengaruhi daging buah. Disarankan untuk mengupas kulit untuk mengkonsumsinya. Defect yang terdapat pada grade Ekonomis adalah scab, black spot, memar, dan luka gores. 

Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack.',
                'image' => 'storage/products/slj0WEEAZfpSIH3qGxMOm5XUv9golAyDMGBAxBYk.webp',
                'gallery_images' => ['storage/products/wduC2slvcnPE1XligjC2BZenngSWzYfIIe5ONZjQ.webp', 'storage/products/ACinIa1q61NDTmX8tA8JpGOmkHIzAFpf8TRaWCKU.webp'],
                'variants' => [
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 78800, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-S4VLP5',
                'name' => 'Pepaya California',
                'slug' => 'pepaya-california-jhfu',
                'unit' => '1 pcs',
                'price' => 21900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Tersedia dalam pilihan konvensional dan imperfect. Pepaya imperfect memiliki bercak di kulitnya. Pepaya California perlu ditunggu 2-3 hari agar matang sempurna.

Kulit pepaya california berwarna hijau dan akan menguning ketika menuju matang. Terkad...',
                'description' => 'Tersedia dalam pilihan konvensional dan imperfect. Pepaya imperfect memiliki bercak di kulitnya. Pepaya California perlu ditunggu 2-3 hari agar matang sempurna.

Kulit pepaya california berwarna hijau dan akan menguning ketika menuju matang. Terkadang ditemukan bagian buah yang cekung/seperti bonyok yang masih menjadi normal selagi tidak lunak karena tidak mempengaruhi daging buah. Ukurannya pas untuk 1-2 orang. Rasanya manis, lezat, dan segar. Cocok untuk dimakan langsung,dijadikan camilan sehat, dibuat jus, atau dessert.

Terdapat potensi kelebihan/kekurangan gramasi +-10% per pack.',
                'image' => 'storage/products/XlK23OQkVGzoJ9TME72ex6RVgQWoK39bLYTNDWKR.webp',
                'gallery_images' => ['storage/products/Aozg5TSdy3PTH7kc9qtP0KofGDy6UZjEz22NpRyd.webp', 'storage/products/gqXVMGsN1qCI3GbYyriUQaeRtBtFXjaMOI8jypZl.webp'],
                'variants' => [
                    ['label' => '1 pcs', 'unit_type' => 'pcs', 'unit_value' => 1, 'price' => 21900, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 30000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-WCXVBZ',
                'name' => 'Healti Ciken Boneless Dada Skinless Probiotik',
                'slug' => 'healti-ciken-boneless-dada-skinless-probiotik-k4fg',
                'unit' => '500 gram/pack',
                'price' => 50900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Origin : Local/Indonesia
Fat Ratio : +/- 3 gram lemak per 100 gram
Gramation : 250 gram & 500 gram
Glazing : 5-10%
Part : Boneless Breast Skinless
Item Size : P 28, L 20, T 2 cm 
Item pcs/packs : 1
Packaging : Non Vacuum with PI 0.7mm

Ayam...',
                'description' => 'Origin : Local/Indonesia
Fat Ratio : +/- 3 gram lemak per 100 gram
Gramation : 250 gram & 500 gram
Glazing : 5-10%
Part : Boneless Breast Skinless
Item Size : P 28, L 20, T 2 cm 
Item pcs/packs : 1
Packaging : Non Vacuum with PI 0.7mm

Ayam Probiotik Healti Ciken. Selama pemeliharaan diberikan probiotik dan Herbal produk, bebas Hormon, bebas flu burung, bebas residu antinbiotik, tanpa bahan kimia berbahanya.
Setifikan NKV Kelas 1+ (Siap eksport)
Memiliki Juru potong halal bersertifikat MUI langsung.
Dari peternakan sendiri dan bukan pengepul, diawasi dokter hewan.
Lebih Juicy, lebih rendah lemak, dan lebih sehat dari ayam broiler biasa.',
                'image' => 'storage/products/fF8ObZzZA0XVDXhG8RIrvleKPfqQ96xP4hmmjCCm.webp',
                'gallery_images' => ['storage/products/Ib6hf8FpSAtutL6JXHAvJHt9lJZ0XlfaIidLUkG6.webp'],
                'variants' => [
                    ['label' => '500 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 50900, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-CS1HSE',
                'name' => 'Tanikita Dada Ayam Slice',
                'slug' => 'tanikita-dada-ayam-slice-ocdy',
                'unit' => '250 gram/pack',
                'price' => 23900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Origin : Local/Indonesia
Fat Ratio : +/- 14.5 gram lemak per 100 gram
Gramation : 250 gram
Glazing : 5-10%
Part : Boneless Breast skinless
Item Size : p 12 sd 15 l 3 sd 4 t 1 sd 3 
Item pcs/packs : 4 sd 6
Packaging : Non Vacuum with PI 0.7mm...',
                'description' => 'Origin : Local/Indonesia
Fat Ratio : +/- 14.5 gram lemak per 100 gram
Gramation : 250 gram
Glazing : 5-10%
Part : Boneless Breast skinless
Item Size : p 12 sd 15 l 3 sd 4 t 1 sd 3 
Item pcs/packs : 4 sd 6
Packaging : Non Vacuum with PI 0.7mm

Sayurbox Value Dada Ayam Slice 250 gram adalah potongan dada ayam segar yang telah diiris tipis sehingga lebih praktis dan cepat dimasak. Dagingnya rendah lemak, tinggi protein, dan memiliki tekstur lembut yang cocok untuk berbagai olahan seperti tumis, teriyaki, yakiniku, atau menu meal prep harian. Diproses secara higienis dan dikemas rapi untuk menjaga kesegaran, produk ini menjadi pilihan ekonomis dan efisien untuk kebutuhan masak sehari-hari keluarga.',
                'image' => 'storage/products/yBStmsQoWINod3nubpAFKTcbprsrBIbHxsCaStVG.webp',
                'gallery_images' => ['storage/products/O84XifrGWzDGtRLpL6DTi0nM18aAA8fdREAJ9YXe.webp'],
                'variants' => [
                    ['label' => '250 gram/pack', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 23900, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-QECVRT',
                'name' => 'Rib Eye Grassfed',
                'slug' => 'rib-eye-grassfed-jmvg',
                'unit' => '200 gr',
                'price' => 87500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Rib Eye Grassfed ini adalah potongan daging sapi premium asal Australia dengan berat sekitar 200 gram. Dengan rasio lemak 5-10% dan nol persen glazing, daging sapi grassfed ini dikemas vakum untuk menjaga kualitasnya tetap prima dan siap diolah.

P...',
                'description' => 'Rib Eye Grassfed ini adalah potongan daging sapi premium asal Australia dengan berat sekitar 200 gram. Dengan rasio lemak 5-10% dan nol persen glazing, daging sapi grassfed ini dikemas vakum untuk menjaga kualitasnya tetap prima dan siap diolah.

Potongan rib eye ini sangat ideal untuk hidangan steak di rumah. Cukup masak sesuai selera untuk mendapatkan hidangan daging sapi yang empuk dan kaya rasa, cocok untuk makan malam spesial atau kumpul keluarga.

BPOM: UPD-3674030-022',
                'image' => 'storage/products/mW61RAFiSjGxNFcAh33lWIRlX0ZG4NNKVcQHSx6t.webp',
                'variants' => [
                    ['label' => '200 gr', 'unit_type' => 'gram', 'unit_value' => 200, 'price' => 87500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-EIKTUV',
                'name' => 'Daging Sapi Sop',
                'slug' => 'daging-sapi-sop-froz',
                'unit' => '250 gr',
                'price' => 31000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Origin : Australia
Fat Ratio : 20-30%
Gramation : 200 - 250 gram
Glazing : 5-10%
Part : Triming 
Item Size : (250 gr = P 3, L 7 cm)
Item pcs/packs : (250 gr = 2-6 Pcs)
Packaging : Vacuum Pack

Daging Sapi Sop adalah potongan daging sapi pili...',
                'description' => 'Origin : Australia
Fat Ratio : 20-30%
Gramation : 200 - 250 gram
Glazing : 5-10%
Part : Triming 
Item Size : (250 gr = P 3, L 7 cm)
Item pcs/packs : (250 gr = 2-6 Pcs)
Packaging : Vacuum Pack

Daging Sapi Sop adalah potongan daging sapi pilihan yang dipotong khusus untuk menghasilkan tekstur empuk dan kuah kaldu gurih saat dimasak. Cocok diolah menjadi sop bening, sup sayuran, atau soto dengan rasa yang kaya dan alami. Diproses secara higienis dari daging sapi segar berkualitas, produk ini praktis digunakan dan menjadi pilihan tepat untuk hidangan hangat dan bergizi bagi keluarga. 

Mengapa Daging Sapi Bisa Menghitam?

1. Reaksi Oksidasi Alami
Warna daging sapi bisa berubah menjadi lebih gelap karena reaksi oksidasi dari mioglobin protein yang memberi warna merah pada daging. Ini adalah hal alami, dan tidak perlu khawatir, selama aroma daging masih segar, tidak berlendir dan berbau busuk daging tersebut masih aman untuk dikonsumsi.

2. Kemasan Vakum / Frozen
Daging dalam kemasan vakum sering tampak lebih gelap karena minim oksigen. Setelah dibuka dan terkena udara, warnanya bisa kembali merah.

3. Selain itu, warna daging dipengaruhi oleh beberapa faktor seperti jenis kelamin, spesies, dan usia sapi dapat mempengaruhi warna daging menjadi lebih gelap.',
                'image' => 'storage/products/NJe6QGDGQaz4stgulUDx8ojJqrHXefVCpQsWWEcs.webp',
                'gallery_images' => ['storage/products/YydmHQb2rw52XV6edP1BXmFSyXicvVf15bjVfLSH.webp', 'storage/products/N2BHdz3o4zXrnF3hZ5KTCqd8jwkVOlvknLDI5DON.webp'],
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 31000, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 62900, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-G38FXU',
                'name' => 'Natural Poultry Dada Tenderloin Organic Probiotic 500 gram',
                'slug' => 'natural-poultry-dada-tenderloin-organic-probiotic-500-gram-d62f',
                'unit' => '500 gr',
                'price' => 66000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Origin : Local/Indonesia
Fat Ratio : +/- (1) gram lemak per (100) gram
Gramation :  490 sd 520 gram
Glazing : (3) - (5) %
Part : Dada has dalam
Item Size : 18 , 15 , 5  cm
Item pcs/packs : (14) sd (17) (500 grm)
Packaging : Non Vacuum with PI...',
                'description' => 'Origin : Local/Indonesia
Fat Ratio : +/- (1) gram lemak per (100) gram
Gramation :  490 sd 520 gram
Glazing : (3) - (5) %
Part : Dada has dalam
Item Size : 18 , 15 , 5  cm
Item pcs/packs : (14) sd (17) (500 grm)
Packaging : Non Vacuum with PI 0.7mm

Natural Poultry Paha Ayam Parting Probiotik Organik 1 kg adalah pilihan sempurna untuk hidangan lezat dan sehat. Terbuat dari ayam probiotik yang dipelihara secara organik tanpa antibiotik, hormon, atau bahan kimia tambahan. Dagingnya lebih empuk, juicy, dan memiliki cita rasa alami yang khas. Dipotong rapi dan higienis agar mudah diolah untuk berbagai masakan seperti ungkep, goreng, bakar, atau panggang. Kaya protein, rendah residu, dan 100% halal, menjadikannya pilihan aman dan bergizi untuk keluarga.


Potongan dada tenderloin ayam organik pilihan tanpa kulit dan tulang. Dipelihara secara alami menggunakan pakan probiotik, bebas dari antibiotik, suntik hormon, dan bahan kimia. Bertekstur empuk, rendah lemak, kaya protein, serta tidak amis. Sangat ideal untuk menu MPASI bayi, diet, maupun konsumsi harian sehat.

Berat: 500 gram
Kode Produk: KD 317202-032

Cara Simpan:

Freezer (≤ -18°C): Tahan hingga 6 bulan.
Chiller (0°C – 4°C): Tahan 1–2 hari jika akan segera dimasak.
Pencairan (Thawing): Pindahkan dari freezer ke chiller semalam sebelum diolah.',
                'image' => 'storage/products/tIO05wtbXPIHbeA2dFUlj5lxGBXqfmrFSpBILIv0.webp',
                'variants' => [
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 66000, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'ikan-seafood',
                'sku' => 'TK-9OGBOY',
                'name' => 'Ikan Bandeng Cabut Duri 250 gram',
                'slug' => 'ikan-bandeng-cabut-duri-250-gram-4dkq',
                'unit' => '250 gr',
                'price' => 24000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Ikan bandeng segar berkualitas yang telah melalui proses pembersihan sisik dan pencabutan duri secara teliti sehingga aman dan nyaman dikonsumsi seluruh anggota keluarga, termasuk anak-anak dan lansia. Dagingnya gurih, lembut, dan siap diolah menjadi...',
                'description' => 'Ikan bandeng segar berkualitas yang telah melalui proses pembersihan sisik dan pencabutan duri secara teliti sehingga aman dan nyaman dikonsumsi seluruh anggota keluarga, termasuk anak-anak dan lansia. Dagingnya gurih, lembut, dan siap diolah menjadi bandeng goreng, bakar, pepes, maupun tim.
Berat: 250 gram

Cara Simpan: 
Simpan di dalam freezer pada suhu -18°C atau lebih rendah. Pindahkan ke bagian chiller beberapa jam sebelum dimasak agar proses pencairan merata tanpa merusak serat ikan.',
                'image' => 'storage/products/Pob4aRDL0S3OQgWRYORIk9sAx7oNTWhfMGaRexTT.webp',
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 24000, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'ikan-seafood',
                'sku' => 'TK-MUU4RJ',
                'name' => 'Ikan Lele Fillet 300 - 400 gram',
                'slug' => 'ikan-lele-fillet-300-400-gram-svgf',
                'unit' => '400 gr',
                'price' => 46000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Origin : Indonesia/Lokal
Fat Ratio : +/- 5 gram lemak per 100 gram
Gramation :  300-400 gram
Glazing : 5-10%
Part : Ikan Lele yang dipotong fillet
Item Size : P 15, L 10, T 1,5 cm
Item pcs/packs : 3-4 Pcs
Packaging : Vacuum Pack

Ikan lele b...',
                'description' => 'Origin : Indonesia/Lokal
Fat Ratio : +/- 5 gram lemak per 100 gram
Gramation :  300-400 gram
Glazing : 5-10%
Part : Ikan Lele yang dipotong fillet
Item Size : P 15, L 10, T 1,5 cm
Item pcs/packs : 3-4 Pcs
Packaging : Vacuum Pack

Ikan lele beku lokal. Sudah dipotong fillet, dagingnya tebal, lembut, dan ada sedikit duri halus. 
Potongan daging lele tanpa tulang yang diproses secara higienis sehingga lebih praktis dan siap langsung diolah. Teksturnya lembut dengan rasa gurih alami, cocok untuk berbagai masakan seperti lele crispy, tumis saus tiram, sambal matah, atau olahan bumbu kuning. Dikemas dalam ukuran pas untuk kebutuhan rumah tangga, produk ini menjadi pilihan protein harian yang lezat, praktis, dan mudah dimasak.',
                'image' => 'storage/products/jtUAD1gtYrcAMQYGluZo2fKmp54wuPLsaVBv0eew.webp',
                'gallery_images' => ['storage/products/ms09MaIf8eG5tThahwTFXv4RzgPSNI1gZAgQ8cIH.webp'],
                'variants' => [
                    ['label' => '400 gr', 'unit_type' => 'gram', 'unit_value' => 400, 'price' => 46000, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'telur-tahu-tempe',
                'sku' => 'TK-UNDAZA',
                'name' => 'Sunny Farm Telur Ayam Probiotik',
                'slug' => 'sunny-farm-telur-ayam-probiotik-plka',
                'unit' => '10 pcs',
                'price' => 28500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => '10 pcs telur Ayam Probiotik yang 100% Tersertifikasi NKV. Berasal dari ayam pilihan dan diternak secara organik. Tanpa terpapar bahan kimia apapun. Sehingga menghasilkan telur berkualitas tinggi.
Nomor Kontrol Veteriner (NKV) adalah sertifikat telah...',
                'description' => '10 pcs telur Ayam Probiotik yang 100% Tersertifikasi NKV. Berasal dari ayam pilihan dan diternak secara organik. Tanpa terpapar bahan kimia apapun. Sehingga menghasilkan telur berkualitas tinggi.
Nomor Kontrol Veteriner (NKV) adalah sertifikat telah dipenuhinya persyaratan higiene dan sanitasi sebagai jaminan keamanan produk hewan pada unit usaha produk hewan.
1 pack = 550 - 600 gram Produk ini dapat digunakan sebagai menu MPASI',
                'image' => 'storage/products/ArkYOLaqSnIKeN3dDWjekb3ktSjbhRCIwrXAUIcG.webp',
                'gallery_images' => ['storage/products/5ofOh9oNdUHfahPr6gMTuSENOmTsaJBdVP8Oj4I2.webp', 'storage/products/VN6QMu98K2nXb9CXWkPYLcpm4Zo79X8o6UG5xZvx.webp'],
                'variants' => [
                    ['label' => '10 pcs', 'unit_type' => 'pcs', 'unit_value' => 10, 'price' => 28500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'telur-tahu-tempe',
                'sku' => 'TK-AZZ4WW',
                'name' => 'Tahu Cina Sayurbox Value',
                'slug' => 'tahu-cina-sayurbox-value-nuwp',
                'unit' => '500 gr',
                'price' => 8900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => '1 pack = 400-500 g 
Tahu Cina berukuran cukup besar ini dapat dipotong menjadi bagian-bagian kecil dengan tekstur tahu yang lembut.',
                'description' => '1 pack = 400-500 g 
Tahu Cina berukuran cukup besar ini dapat dipotong menjadi bagian-bagian kecil dengan tekstur tahu yang lembut.',
                'image' => 'storage/products/gysQAHHxC9riqvmlLhGM1wcN98eNWH1GliKlxoOu.webp',
                'gallery_images' => ['storage/products/wEKGTFIyUaDVRgfwcHB6FMI9zcNFaV6uRJqXHLr4.webp'],
                'variants' => [
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 8900, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'telur-tahu-tempe',
                'sku' => 'TK-I2MF3U',
                'name' => 'Tahu Sutra Kuning',
                'slug' => 'tahu-sutra-kuning-npq2',
                'unit' => '900 gr',
                'price' => 16900,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Petani Mitra TaniKita',
                'short_description' => 'Tahu sutra yang lembut yang dibuat tanpa bahan pengawet. Bebas boraks dan formalin. Dapat diolah menjadi sup miso, mapo tahu, agedashi, steamboat, dll.',
                'description' => 'Tahu sutra yang lembut yang dibuat tanpa bahan pengawet. Bebas boraks dan formalin. Dapat diolah menjadi sup miso, mapo tahu, agedashi, steamboat, dll.',
                'image' => 'storage/products/MmaxR7Xm4t6A1G38Ot16efhgsjSDkwojxMTA2VAS.webp',
                'gallery_images' => ['storage/products/FZH9UQYHx7BtbnHWeXSna4hbKg15GeLBihToeJJd.webp', 'storage/products/7kiFfTG5j67moy3xEfR7bePI0ka6nBwUUhZFiO2C.webp'],
                'variants' => [
                    ['label' => '900 gr', 'unit_type' => 'gram', 'unit_value' => 900, 'price' => 16900, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
        ];

        $activeSkus = collect($productsData)->pluck('sku')->all();

        $products = collect();
        foreach ($productsData as $item) {
            $category = $categories->get($item['category']);
            $variants = $item['variants'] ?? [];
            unset($item['category'], $item['variants']);

            $product = Product::query()->updateOrCreate(
                ['sku' => $item['sku']],
                array_merge($item, ['category_id' => $category->id])
            );

            $keepLabels = [];
            foreach ($variants as $idx => $v) {
                $keepLabels[] = $v['label'];
                ProductVariant::query()->updateOrCreate(
                    ['product_id' => $product->id, 'label' => $v['label']],
                    [
                        'unit_type' => $v['unit_type'],
                        'unit_value' => $v['unit_value'],
                        'price' => $v['price'],
                        'flash_sale_price' => $v['flash_sale_price'],
                        'is_default' => $v['is_default'],
                        'sort_order' => $idx + 1,
                    ]
                );
            }
            if (! empty($keepLabels)) {
                ProductVariant::query()
                    ->where('product_id', $product->id)
                    ->whereNotIn('label', $keepLabels)
                    ->delete();
            }

            $products->push($product);
        }

        // Permanently remove any products outside the curated catalog list
        Product::query()->whereNotIn('sku', $activeSkus)->delete();
        Category::query()->whereNotIn('slug', $activeSlugs)->whereDoesntHave('products')->delete();

        $now = now();
        $stockRows = [];
        foreach ($stores as $storeIndex => $store) {
            foreach ($products as $prodIndex => $product) {
                $baseStock = $product->is_flash_sale
                    ? (6 + (($prodIndex + $storeIndex * 2) % 9))
                    : (20 + (($prodIndex * 7 + $storeIndex * 5) % 45));

                $stockRows[] = [
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'stock' => $baseStock,
                    'is_available' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        StoreProductStock::query()->upsert($stockRows, ['store_id', 'product_id'], ['stock', 'is_available', 'updated_at']);

        $firstStore = $stores->first();
        $firstZone = $firstStore->deliveryZones()->first();

        $b2bProfile = B2bProfile::query()->updateOrCreate(
            ['user_id' => $b2bUser->id],
            [
                'preferred_store_id' => $firstStore->id,
                'company_name' => 'Kopi Banua Roastery & Kitchen',
                'business_type' => 'cafe',
                'pic_name' => 'Hendra Wijaya',
                'pic_phone' => '081251223344',
                'tax_id' => '09.451.220.8-731.000',
                'business_address' => 'Jl. A. Yani Km 3,5 No. 18, Banjarmasin',
                'estimated_monthly_spend' => 12000000,
                'status' => 'approved',
                'discount_percent' => 10,
                'payment_term_days' => 7,
                'credit_limit' => 15000000,
                'approved_by' => $superAdmin->id,
                'approved_at' => now()->subDays(10),
            ]
        );

        if (Order::query()->count() === 0) {
            $p1 = $products[0];
            $p2 = $products->firstWhere('sku', 'TK-SSU-001') ?? $products[1];
            $v1 = $p1->defaultVariant();
            $v2 = $p2->defaultVariant();

            $order = Order::query()->create([
                'order_number' => 'TK-20261214-0001',
                'invoice_number' => 'INV-20261214-0001',
                'user_id' => $customer->id,
                'store_id' => $firstStore->id,
                'order_channel' => 'retail',
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'fulfillment_type' => 'delivery',
                'delivery_service' => 'scheduled',
                'delivery_zone_id' => $firstZone?->id,
                'delivery_slot' => 'Hari Ini · Sore (17:00 - 20:00 WITA)',
                'delivery_date' => now()->toDateString(),
                'shipping_address' => $customer->address,
                'notes' => 'Tolong pilih tomat yang agak mengkal ya.',
                'subtotal' => ($p1->effective_price * 2) + $p2->effective_price,
                'discount_amount' => 0,
                'delivery_fee' => $firstZone?->delivery_fee ?? 8000,
                'total_amount' => ($p1->effective_price * 2) + $p2->effective_price + ($firstZone?->delivery_fee ?? 8000),
                'payment_status' => 'paid',
                'order_status' => 'preparing',
                'payment_method' => 'qris',
                'paid_at' => now()->subMinutes(35),
                'invoice_issued_at' => now()->subMinutes(40),
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $p1->id,
                'product_variant_id' => $v1?->id,
                'product_name' => $p1->name,
                'unit' => $v1?->label ?? $p1->unit,
                'unit_price' => $p1->effective_price,
                'quantity' => 2,
                'subtotal' => $p1->effective_price * 2,
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $p2->id,
                'product_variant_id' => $v2?->id,
                'product_name' => $p2->name,
                'unit' => $v2?->label ?? $p2->unit,
                'unit_price' => $p2->effective_price,
                'quantity' => 1,
                'subtotal' => $p2->effective_price,
            ]);

            // Sample B2B Purchase Order (NET 7)
            $b2bUnitPrice = $p2->b2bUnitPrice($b2bProfile);
            $b2bSubtotal = $b2bUnitPrice * 12;
            $b2bOrder = Order::query()->create([
                'order_number' => 'TK-B2B-20261214-0001',
                'invoice_number' => 'INV-B2B-20261214-0001',
                'po_number' => 'PO-KB-0012',
                'user_id' => $b2bUser->id,
                'b2b_profile_id' => $b2bProfile->id,
                'store_id' => $firstStore->id,
                'order_channel' => 'b2b',
                'customer_name' => $b2bProfile->company_name.' (PIC: '.$b2bProfile->pic_name.')',
                'customer_email' => $b2bUser->email,
                'customer_phone' => $b2bProfile->pic_phone,
                'fulfillment_type' => 'delivery',
                'delivery_service' => 'b2b_morning',
                'delivery_slot' => 'Subuh B2B · 05:30 - 07:30 WITA',
                'delivery_date' => now()->addDay()->toDateString(),
                'shipping_address' => $b2bProfile->business_address,
                'notes' => 'Serahkan ke barista shift pagi.',
                'subtotal' => $b2bSubtotal,
                'discount_amount' => max(0, ($p2->price * 12) - $b2bSubtotal),
                'delivery_fee' => 25000,
                'total_amount' => $b2bSubtotal + 25000,
                'payment_status' => 'unpaid',
                'order_status' => 'confirmed',
                'payment_method' => 'b2b_invoice',
                'payment_term_days' => 7,
                'payment_due_at' => now()->addDays(7),
                'invoice_issued_at' => now()->subHours(2),
            ]);

            OrderItem::query()->create([
                'order_id' => $b2bOrder->id,
                'product_id' => $p2->id,
                'product_name' => $p2->name,
                'unit' => $p2->unit,
                'unit_price' => $b2bUnitPrice,
                'quantity' => 12,
                'subtotal' => $b2bSubtotal,
            ]);

            StockMovement::query()->create([
                'store_id' => $firstStore->id,
                'product_id' => $p2->id,
                'user_id' => $b2bUser->id,
                'type' => 'sale',
                'quantity_change' => -12,
                'stock_before' => 40,
                'stock_after' => 28,
                'reference' => $b2bOrder->order_number,
                'notes' => 'Penjualan PO B2B (Kopi Banua Roastery & Kitchen)',
            ]);

            // Sample Monthly Prepaid TaniBox Subscription with 4 deliveries
            $sub = Subscription::query()->create([
                'subscription_code' => 'TBX-20261214-DEMO01',
                'user_id' => $customer->id,
                'store_id' => $firstStore->id,
                'plan_name' => 'TaniBox Keluarga',
                'plan_slug' => 'keluarga',
                'billing_cycle' => 'monthly',
                'price_per_week' => 124750,
                'price_per_month' => 499000,
                'delivery_day' => 'Setiap Senin',
                'delivery_slot' => 'Pagi (08:00 - 11:00 WITA)',
                'deliveries_per_month' => 4,
                'deliveries_remaining' => 3,
                'next_delivery_date' => now()->addDays(5)->toDateString(),
                'current_period_start' => now()->subDays(2),
                'current_period_end' => now()->addDays(28),
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'shipping_address' => $customer->address,
                'status' => 'active',
                'payment_status' => 'paid',
                'payment_method' => 'qris',
                'paid_at' => now()->subDays(2),
            ]);

            for ($i = 0; $i < 4; $i++) {
                TaniBoxDelivery::query()->create([
                    'subscription_id' => $sub->id,
                    'sequence_number' => $i + 1,
                    'scheduled_date' => now()->subDays(2)->addWeeks($i)->toDateString(),
                    'status' => $i === 0 ? 'delivered' : 'scheduled',
                    'delivered_at' => $i === 0 ? now()->subDays(1) : null,
                ]);
            }
        }

        // Sample Tracked B2B RFQ (authenticated requester + admin quote response)
        B2bQuote::query()->updateOrCreate(
            ['quote_number' => 'RFQ-20261214-DEMO'],
            [
                'user_id' => $b2bUser->id,
                'b2b_profile_id' => $b2bProfile->id,
                'company_name' => $b2bProfile->company_name,
                'contact_name' => $b2bProfile->pic_name,
                'contact_phone' => $b2bProfile->pic_phone,
                'contact_email' => $b2bUser->email,
                'items_summary' => "- Greenfields Fresh Milk 1L: 36 karton\n- Ultra Milk Full Cream 1L: 48 karton\n- Alpukat Mentega Matang: 15 kg",
                'requested_delivery_date' => now()->addDays(3)->toDateString(),
                'status' => 'quoted',
                'quoted_total' => 2480000,
                'admin_notes' => 'Penawaran harga khusus kontrak mingguan sudah termasuk kirim subuh 05:30 WITA gratis ongkir dari Hub Kayutangi.',
                'responded_by' => $b2bManager->id,
                'responded_at' => now()->subHours(3),
            ]
        );

        // Seed Real Catalog Promo Campaigns (5.5 & 11.11)
        $productsBySku = $products->keyBy('sku');

        $campaign55 = PromoCampaign::query()->updateOrCreate(
            ['slug' => '5-5-panen-raya'],
            [
                'code' => '5.5',
                'title' => '5.5 Panen Raya Sale',
                'subtitle' => 'Harga panen langsung untuk sayur segar, protein pilihan, susu & minyak goreng harian.',
                'badge_text' => 'EVENT 5.5 · HEMAT S/D 35%',
                'theme_gradient' => 'from-[#135031] via-[#1B6B42] to-[#237E4F]',
                'voucher_code' => 'TANI55',
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(14),
                'is_active' => true,
                'priority' => 1,
            ]
        );

        $sync55 = [];
        foreach (['TK-I2MF3U', 'TK-AZZ4WW', 'TK-UNDAZA', 'TK-MUU4RJ', 'TK-9OGBOY', 'TK-G38FXU', 'TK-MKR-003', 'TK-SMB-003'] as $idx => $sku) {
            if ($prod = $productsBySku->get($sku)) {
                $sync55[$prod->id] = [
                    'campaign_price' => $prod->effective_price,
                    'sort_order' => $idx + 1,
                ];
            }
        }
        $campaign55->products()->sync($sync55);

        $campaign1111 = PromoCampaign::query()->updateOrCreate(
            ['slug' => '11-11-festival-pangan'],
            [
                'code' => '11.11',
                'title' => '11.11 Festival Pangan Akbar',
                'subtitle' => 'Stok bulanan daging premium, salmon, buah segar & beras dengan ekstra kode diskon Rp 20.000.',
                'badge_text' => 'EVENT 11.11 · EXTRA RP 20RB',
                'theme_gradient' => 'from-[#9E231D] via-[#C8322B] to-[#D95525]',
                'voucher_code' => 'FESTIVAL1111',
                'starts_at' => now()->subDay(),
                'ends_at' => now()->addDays(21),
                'is_active' => true,
                'priority' => 2,
            ]
        );

        $sync1111 = [];
        foreach (['TK-EIKTUV', 'TK-QECVRT', 'TK-CS1HSE', 'TK-WCXVBZ', 'TK-S4VLP5', 'TK-BGX3FT', 'TK-MNY-005', 'TK-BMB-004'] as $idx => $sku) {
            if ($prod = $productsBySku->get($sku)) {
                $sync1111[$prod->id] = [
                    'campaign_price' => $prod->effective_price,
                    'sort_order' => $idx + 1,
                ];
            }
        }
        $campaign1111->products()->sync($sync1111);

        // Seed Discount Codes / Vouchers
        $vouchersData = [
            [
                'code' => 'TANI55',
                'name' => 'Diskon 5.5 Panen Raya 15%',
                'description' => 'Diskon 15% hingga Rp 25.000 untuk belanja min. Rp 75.000.',
                'type' => 'percent',
                'value' => 15,
                'max_discount' => 25000,
                'min_subtotal' => 75000,
                'courier_restriction' => null,
                'usage_limit' => 500,
                'per_user_limit' => 3,
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
                'is_public' => true,
            ],
            [
                'code' => 'FESTIVAL1111',
                'name' => 'Potongan 11.11 Rp 20.000',
                'description' => 'Potongan langsung Rp 20.000 untuk belanja min. Rp 120.000.',
                'type' => 'fixed',
                'value' => 20000,
                'max_discount' => null,
                'min_subtotal' => 120000,
                'courier_restriction' => null,
                'usage_limit' => 500,
                'per_user_limit' => 3,
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(30),
                'is_active' => true,
                'is_public' => true,
            ],
            [
                'code' => 'TANIEXPRESS',
                'name' => 'Gratis Ongkir TaniExpress',
                'description' => 'Subsidi ongkir TaniExpress hingga Rp 15.000 (min. belanja Rp 50.000).',
                'type' => 'shipping',
                'value' => 15000,
                'max_discount' => 15000,
                'min_subtotal' => 50000,
                'courier_restriction' => 'taniexpress',
                'usage_limit' => 1000,
                'per_user_limit' => 5,
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(60),
                'is_active' => true,
                'is_public' => true,
            ],
            [
                'code' => 'PANENBARU',
                'name' => 'Voucher Belanja Hemat Rp 10.000',
                'description' => 'Potongan langsung Rp 10.000 untuk pesanan min. Rp 50.000.',
                'type' => 'fixed',
                'value' => 10000,
                'max_discount' => null,
                'min_subtotal' => 50000,
                'courier_restriction' => null,
                'usage_limit' => 300,
                'per_user_limit' => 1,
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(60),
                'is_active' => true,
                'is_public' => true,
            ],
        ];

        foreach ($vouchersData as $v) {
            Voucher::query()->updateOrCreate(['code' => $v['code']], $v);
        }

        // Seed Historical Culinary Baskets for ML Collaborative Filtering (isolated demo account)
        $mlHistoryUser = User::query()->updateOrCreate(
            ['email' => 'riwayat.ml@tanikita.id'],
            [
                'name' => 'Rina Kartika',
                'phone' => '081349991100',
                'address' => 'Jl. Pramuka Komplek Melati, Banjarmasin',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer->value,
                'is_active' => true,
            ]
        );

        $sampleBaskets = [
            ['TK-VYFKFT', 'TK-LA2DCB', 'TK-9HPK5V', 'TK-CS1HSE', 'TK-BMB-001'],
            ['TK-EIKTUV', 'TK-LA2DCB', 'TK-BMB-004', 'TK-UNDAZA'],
            ['TK-SSU-001', 'TK-ZSCXYJ', 'TK-BGX3FT', 'TK-TLR-001'],
            ['TK-SMB-003', 'TK-MNY-005', 'TK-TLR-001', 'TK-VYFKFT'],
            ['TK-QECVRT', 'TK-BMB-001', 'TK-NDXLEU', 'TK-WCXVBZ'],
            ['TK-IKN-001', 'TK-VYFKFT', 'TK-LA2DCB', 'TK-VM7FTT'],
            ['TK-SSU-001', 'TK-MNY-005', 'TK-SMB-001', 'TK-RCGTFA'],
            ['TK-QYM56F', 'TK-LBZMVO', 'TK-XNI5HU', 'TK-MKR-003'],
            ['TK-IKN-002', 'TK-BMB-001', 'TK-NDXLEU', 'TK-9HPK5V'],
            ['TK-IKN-003', 'TK-BMB-004', 'TK-NDXLEU', 'TK-SMB-002'],
            ['TK-TLR-002', 'TK-AZZ4WW', 'TK-VYFKFT', 'TK-MNY-005'],
            ['TK-I2MF3U', 'TK-VTF2NN', 'TK-VYFKFT', 'TK-BMB-004'],
            ['TK-SMB-002', 'TK-9OGBOY', 'TK-NDXLEU', 'TK-MNY-005'],
            ['TK-MUU4RJ', 'TK-BMB-004', 'TK-TLR-002', 'TK-SMB-003'],
            ['TK-G38FXU', 'TK-9HPK5V', 'TK-LA2DCB', 'TK-BMB-001'],
            ['TK-WCXVBZ', 'TK-VTF2NN', 'TK-LA2DCB', 'TK-UNDAZA'],
            ['TK-SKBUKA', 'TK-ZSCXYJ', 'TK-S4VLP5', 'TK-SSU-001'],
            ['TK-VM7FTT', 'TK-BGX3FT', 'TK-SSU-001', 'TK-MKR-003'],
            ['TK-LB0OMH', 'TK-YC1VXU', 'TK-SMB-001', 'TK-TLR-001'],
            ['TK-YC1VXU', 'TK-BMB-001', 'TK-TLR-001', 'TK-MNY-002'],
            ['TK-RCGTFA', 'TK-QYM56F', 'TK-XNI5HU', 'TK-MNY-005'],
            ['TK-LBZMVO', 'TK-XNI5HU', 'TK-MNY-002', 'TK-SSU-001'],
            ['TK-MNY-002', 'TK-SMB-001', 'TK-MNY-005', 'TK-XNI5HU'],
            ['TK-SMB-002', 'TK-IKN-003', 'TK-AZZ4WW', 'TK-VYFKFT'],
            ['TK-CS1HSE', 'TK-BMB-004', 'TK-NDXLEU', 'TK-SMB-003'],
            ['TK-EIKTUV', 'TK-BMB-001', 'TK-BMB-004', 'TK-LA2DCB'],
            ['TK-QECVRT', 'TK-9HPK5V', 'TK-VM7FTT', 'TK-SSU-001'],
            ['TK-IKN-001', 'TK-IKN-002', 'TK-BMB-001', 'TK-9HPK5V'],
            ['TK-9OGBOY', 'TK-MUU4RJ', 'TK-BMB-004', 'TK-NDXLEU'],
            ['TK-UNDAZA', 'TK-I2MF3U', 'TK-AZZ4WW', 'TK-TLR-002'],
            ['TK-SKBUKA', 'TK-S4VLP5', 'TK-BGX3FT', 'TK-ZSCXYJ'],
            ['TK-MKR-003', 'TK-SSU-001', 'TK-ZSCXYJ', 'TK-MNY-002'],
            ['TK-LB0OMH', 'TK-SMB-002', 'TK-TLR-001', 'TK-BMB-004'],
            ['TK-G38FXU', 'TK-WCXVBZ', 'TK-CS1HSE', 'TK-LA2DCB'],
            ['TK-VTF2NN', 'TK-VYFKFT', 'TK-TLR-002', 'TK-BMB-004'],
            ['TK-SMB-001', 'TK-MNY-005', 'TK-MNY-002', 'TK-TLR-001', 'TK-SSU-001'],
        ];

        $existingHistCount = Order::query()->where('order_number', 'like', 'TK-MLHIST-%')->count();
        if ($existingHistCount < count($sampleBaskets)) {
            $zonesForHist = StoreDeliveryZone::query()->where('store_id', $firstStore->id)->orderBy('min_distance_km')->get();
            $weatherProfiles = [
                ['weather' => 'clear', 'weather_label' => 'Cerah', 'rain_intensity' => 0.0, 'traffic_index' => 0.35],
                ['weather' => 'cloudy', 'weather_label' => 'Berawan', 'rain_intensity' => 0.15, 'traffic_index' => 0.52],
                ['weather' => 'light_rain', 'weather_label' => 'Hujan Ringan', 'rain_intensity' => 0.50, 'traffic_index' => 0.68],
                ['weather' => 'heavy_rain', 'weather_label' => 'Hujan Deras', 'rain_intensity' => 0.90, 'traffic_index' => 0.88],
            ];

            foreach ($sampleBaskets as $bIdx => $skuList) {
                $orderNo = 'TK-MLHIST-'.str_pad((string) ($bIdx + 1), 4, '0', STR_PAD_LEFT);
                if (Order::query()->where('order_number', $orderNo)->exists()) {
                    continue;
                }

                $basketProducts = collect($skuList)->map(fn (string $sku) => $productsBySku->get($sku))->filter()->values();
                if ($basketProducts->isEmpty()) {
                    continue;
                }

                $profile = $weatherProfiles[$bIdx % count($weatherProfiles)];
                $distKm = round(1.4 + (($bIdx * 1.15) % 10.5), 2);
                $matchedZone = $zonesForHist->first(fn ($z) => $distKm >= $z->min_distance_km && $distKm <= $z->max_distance_km)
                    ?? $zonesForHist->last()
                    ?? $firstZone;
                $baseFee = (int) ($matchedZone?->delivery_fee ?? 10000);
                $isInstant = $bIdx % 2 === 0;
                $surgeMult = 1.0 + ($profile['rain_intensity'] * 0.16) + max(0.0, ($profile['traffic_index'] - 0.5) * 0.18);
                $subTotal = (int) $basketProducts->sum('effective_price');
                $computedFee = (int) (round((($baseFee + ($isInstant ? 4000 : 0)) * $surgeMult) / 500) * 500);
                $etaMin = (int) round(13 + ($distKm * 2.4) + ($profile['rain_intensity'] * 8) + ($profile['traffic_index'] * 9));
                $actualVariance = (($bIdx % 5) - 2) * 2;
                $actualDeliveryMin = $isInstant ? max(14, min(140, $etaMin + $actualVariance)) : null;
                $orderDay = now()->subDays(($bIdx % 25) + 1);
                $paidAt = $orderDay->copy()->setTime(9 + ($bIdx % 9), 5);
                $dispatchedAt = $paidAt->copy()->addMinutes(10);
                $deliveredAt = $actualDeliveryMin !== null ? $dispatchedAt->copy()->addMinutes($actualDeliveryMin) : $dispatchedAt->copy()->addMinutes(45);

                $histOrder = Order::query()->create([
                    'order_number' => $orderNo,
                    'invoice_number' => 'INV-MLHIST-'.str_pad((string) ($bIdx + 1), 4, '0', STR_PAD_LEFT),
                    'user_id' => $mlHistoryUser->id,
                    'store_id' => $firstStore->id,
                    'order_channel' => 'retail',
                    'customer_name' => $mlHistoryUser->name,
                    'customer_email' => $mlHistoryUser->email,
                    'customer_phone' => $mlHistoryUser->phone,
                    'fulfillment_type' => 'delivery',
                    'delivery_service' => $isInstant ? 'instant' : 'scheduled',
                    'courier_provider' => 'taniexpress',
                    'courier_service_name' => $isInstant ? 'TaniExpress Instan' : 'TaniExpress Reguler Terjadwal',
                    'estimated_eta_minutes' => $etaMin,
                    'dispatched_at' => $dispatchedAt,
                    'delivered_at' => $deliveredAt,
                    'actual_delivery_minutes' => $actualDeliveryMin,
                    'delivery_zone_id' => $matchedZone?->id,
                    'delivery_slot' => 'Hari Ini · Pagi (08:00 - 11:00 WITA)',
                    'delivery_date' => $orderDay->toDateString(),
                    'shipping_address' => $mlHistoryUser->address,
                    'delivery_latitude' => round(($firstStore->latitude ?? -3.3194) + (($bIdx % 7) - 3) * 0.011, 7),
                    'delivery_longitude' => round(($firstStore->longitude ?? 114.5908) + (($bIdx % 5) - 2) * 0.012, 7),
                    'delivery_distance_km' => $distKm,
                    'ml_pricing_snapshot' => [
                        'distance_km' => $distKm,
                        'weather' => $profile['weather'],
                        'weather_label' => $profile['weather_label'],
                        'rain_intensity' => $profile['rain_intensity'],
                        'traffic_index' => $profile['traffic_index'],
                        'basket_weight_kg' => round(1.2 + ($basketProducts->count() * 0.65), 2),
                        'perishable_ratio' => 0.65,
                    ],
                    'subtotal' => $subTotal,
                    'discount_amount' => 0,
                    'delivery_fee' => $computedFee,
                    'total_amount' => $subTotal + $computedFee,
                    'payment_status' => 'paid',
                    'order_status' => 'completed',
                    'payment_method' => 'qris',
                    'paid_at' => $paidAt,
                    'invoice_issued_at' => $paidAt,
                ]);

                foreach ($basketProducts as $bp) {
                    $defVar = $bp->defaultVariant();
                    OrderItem::query()->create([
                        'order_id' => $histOrder->id,
                        'product_id' => $bp->id,
                        'product_variant_id' => $defVar?->id,
                        'product_name' => $bp->name,
                        'unit' => $defVar?->label ?? $bp->unit,
                        'unit_price' => $bp->effective_price,
                        'quantity' => 1,
                        'subtotal' => $bp->effective_price,
                    ]);
                }
            }
        }
    }
}

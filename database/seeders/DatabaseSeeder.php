<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@tanikita.id'],
            [
                'name' => 'Admin TaniKita Store',
                'phone' => '081255001122',
                'address' => 'Jl. Brigjen H. Hasan Basri, Kayutangi, Banjarmasin',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $customer = User::query()->updateOrCreate(
            ['email' => 'pelanggan@tanikita.id'],
            [
                'name' => 'Nadia Rahmawati',
                'phone' => '081348901234',
                'address' => 'Komplek Bumi Mas Raya, Banjarmasin',
                'password' => Hash::make('password'),
                'role' => 'customer',
            ]
        );

        $storesData = [
            [
                'name' => 'TaniKita Kayutangi',
                'slug' => 'banjarmasin-kayutangi',
                'city' => 'Banjarmasin',
                'address' => 'Jl. Brigjen H. Hasan Basri, Kayutangi, Banjarmasin Utara',
                'phone' => '0511-3304512',
                'opening_hours' => '07:00 - 21:00 WITA',
                'delivery_fee' => 10000,
                'free_delivery_min' => 100000,
            ],
            [
                'name' => 'TaniKita Loktabat',
                'slug' => 'banjarbaru-loktabat',
                'city' => 'Banjarbaru',
                'address' => 'Jl. Panglima Batur Timur, Loktabat Utara, Banjarbaru',
                'phone' => '0511-4772810',
                'opening_hours' => '07:00 - 21:00 WITA',
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
            ],
            [
                'name' => 'TaniKita Sekumpul',
                'slug' => 'martapura-sekumpul',
                'city' => 'Martapura',
                'address' => 'Jl. Sekumpul Raya, Martapura, Kab. Banjar',
                'phone' => '0511-4721904',
                'opening_hours' => '07:00 - 20:30 WITA',
                'delivery_fee' => 12000,
                'free_delivery_min' => 120000,
            ],
        ];

        $stores = collect();
        foreach ($storesData as $data) {
            $stores->push(Store::query()->updateOrCreate(['slug' => $data['slug']], $data));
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
                'description' => 'Beras Sania & beras lokal Anjir Muara pilihan',
                'sort_order' => 9,
            ],
            [
                'name' => 'Siap Masak & Segar Potong',
                'slug' => 'siap-masak-umkm',
                'layer' => 'value_added',
                'icon' => 'sparkles',
                'description' => 'Sayur sop cuci bersih & buah potong siap santap',
                'sort_order' => 10,
            ],
        ];

        $activeSlugs = collect($categoriesData)->pluck('slug')->all();

        $categories = collect();
        foreach ($categoriesData as $cat) {
            $categories->put($cat['slug'], Category::query()->updateOrCreate(['slug' => $cat['slug']], $cat));
        }

        $productsData = [
            // === 1. SAYURAN ===
            [
                'category' => 'sayuran',
                'sku' => 'TK-SYR-001',
                'name' => 'Tomat Merah Grade A',
                'slug' => 'tomat-merah-segar-grade-a',
                'unit' => '500 gr',
                'price' => 14500,
                'flash_sale_price' => 9500,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Segar · Kebun Pelaihari',
                'short_description' => 'Daging tebal, kulit kencang, panen pagi.',
                'description' => 'Tomat merah matang pohon dari petani mitra Pelaihari. Disortir seragam setiap pagi untuk sambal, sup, tumisan, dan jus segar.',
                'image' => 'images/products/tomat.webp',
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 8000, 'flash_sale_price' => 5500, 'is_default' => false],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 14500, 'flash_sale_price' => 9500, 'is_default' => true],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 27500, 'flash_sale_price' => 18500, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-SYR-002',
                'name' => 'Bayam Hijau Hidroponik',
                'slug' => 'bayam-hijau-hidroponik',
                'unit' => '1 ikat (250 gr)',
                'price' => 8500,
                'flash_sale_price' => 5900,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Hidroponik · Landasan Ulin',
                'short_description' => 'Akar bersih tanpa tanah, bebas residu pestisida.',
                'description' => 'Bayam hijau budidaya greenhouse hidroponik Landasan Ulin. Daun muda renyah dan disimpan di chiller 4°C hingga dikirim.',
                'image' => 'images/products/bayam.webp',
                'variants' => [
                    ['label' => '1 ikat (250 gr)', 'unit_type' => 'ikat', 'unit_value' => 1, 'price' => 8500, 'flash_sale_price' => 5900, 'is_default' => true],
                    ['label' => '2 ikat (500 gr)', 'unit_type' => 'ikat', 'unit_value' => 2, 'price' => 16000, 'flash_sale_price' => 11000, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-SYR-003',
                'name' => 'Kentang Kuning Dieng Super',
                'slug' => 'kentang-pelaihari-pilihan',
                'unit' => '1 kg',
                'price' => 22500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Umbi Segar · Sortir Grade A',
                'short_description' => 'Daging kuning pulen, kulit tipis, kering bersih.',
                'description' => 'Kentang kuning ukuran sedang-besar seragam, tidak berair saat digoreng maupun dibuat perkedel dan sop daging.',
                'image' => 'images/products/kentang.webp',
                'variants' => [
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 12000, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 22500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '2 kg', 'unit_type' => 'kg', 'unit_value' => 2, 'price' => 43000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-SYR-004',
                'name' => 'Wortel Brastagi Manis',
                'slug' => 'wortel-brastagi-manis',
                'unit' => '500 gr',
                'price' => 13500,
                'flash_sale_price' => 9200,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Chiller · Brastagi',
                'short_description' => 'Oranye cerah, renyah manis untuk sup dan jus.',
                'description' => 'Wortel Brastagi ukuran seragam dengan rasa manis alami dan tekstur garing untuk MPASI, capcay, dan jus sehat.',
                'image' => 'images/products/wortel.webp',
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 7500, 'flash_sale_price' => 5200, 'is_default' => false],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 13500, 'flash_sale_price' => 9200, 'is_default' => true],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 25000, 'flash_sale_price' => 17500, 'is_default' => false],
                ],
            ],
            [
                'category' => 'sayuran',
                'sku' => 'TK-SYR-005',
                'name' => 'Jagung Manis Madu Kupas',
                'slug' => 'jagung-manis-kupas-segar',
                'unit' => '2 pcs (750 gr)',
                'price' => 13000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => false,
                'is_private_label' => false,
                'origin' => 'Panen Pagi · Gambut',
                'short_description' => 'Biji penuh kuning keemasan, siap rebus atau bakwan.',
                'description' => 'Jagung manis panen petani Gambut yang sudah dikupas kulit luarnya, praktis untuk sayur bening, bakwan jagung, dan jasuke.',
                'image' => 'images/products/jagung.webp',
                'variants' => [
                    ['label' => '2 pcs (750 gr)', 'unit_type' => 'pcs', 'unit_value' => 2, 'price' => 13000, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '4 pcs (1,5 kg)', 'unit_type' => 'pcs', 'unit_value' => 4, 'price' => 24500, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],

            // === 2. BUAH-BUAHAN ===
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-BUH-001',
                'name' => 'Apel Fuji SunMoon Premium',
                'slug' => 'apel-fuji-manis-renyah',
                'unit' => '1 kg (5–6 buah)',
                'price' => 38500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'SunMoon · Chiller 4°C',
                'short_description' => 'Garing berair, manis segar, bebas memar.',
                'description' => 'Apel Fuji pilihan dengan daging buah renyah dan rasa manis seimbang, disimpan dalam suhu dingin terjaga.',
                'image' => 'images/products/apel.webp',
                'variants' => [
                    ['label' => '500 gr (2–3 buah)', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 20500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 kg (5–6 buah)', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 38500, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-BUH-002',
                'name' => 'Sunpride Pisang Cavendish',
                'slug' => 'pisang-cavendish-sun-ripened',
                'unit' => '1 sisir (1 kg)',
                'price' => 24500,
                'flash_sale_price' => 17900,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Sunpride · Dijamin Manis',
                'short_description' => 'Kulit kuning bersih, tekstur lembut kaya kalium.',
                'description' => 'Pisang Cavendish Sunpride matang merata untuk sarapan sehat, smoothie, maupun bekal sekolah anak.',
                'image' => 'images/products/pisang.webp',
                'variants' => [
                    ['label' => '500 gr (Single Pack)', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 13500, 'flash_sale_price' => 9900, 'is_default' => false],
                    ['label' => '1 sisir (1 kg)', 'unit_type' => 'sisir', 'unit_value' => 1, 'price' => 24500, 'flash_sale_price' => 17900, 'is_default' => true],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-BUH-003',
                'name' => 'Semangka Merah Tanpa Biji',
                'slug' => 'semangka-merah-tanpa-biji',
                'unit' => '1 buah (2,5 kg)',
                'price' => 32000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => false,
                'is_private_label' => false,
                'origin' => 'Lokal · Tanah Laut',
                'short_description' => 'Merah menyala, manis segar & tanpa biji.',
                'description' => 'Semangka merah non-biji panen petani Tanah Laut yang telah disortir tingkat kemanisannya.',
                'image' => 'images/products/semangka.webp',
                'variants' => [
                    ['label' => '1/2 buah (1,2 kg)', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 17500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '1 buah (2,5 kg)', 'unit_type' => 'buah', 'unit_value' => 1, 'price' => 32000, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],
            [
                'category' => 'buah-buahan',
                'sku' => 'TK-BUH-004',
                'name' => 'Anggur Autumn Crisp / Seedless',
                'slug' => 'anggur-merah-seedless-premium',
                'unit' => '500 gr / pack',
                'price' => 42000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Impor · Cold Chain',
                'short_description' => 'Tanpa biji, kulit tipis renyah dalam mika higienis.',
                'description' => 'Anggur tanpa biji berkualitas tinggi dalam kemasan mika berventilasi agar buah tetap kencang dan manis.',
                'image' => 'images/products/anggur.webp',
                'variants' => [
                    ['label' => '250 gr / pack', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 22500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '500 gr / pack', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 42000, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '1 kg / pack', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 79000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],

            // === 3. DAGING & UNGGAS ===
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-DGG-001',
                'name' => 'Daging Sapi Has Dalam (Tenderloin)',
                'slug' => 'daging-sapi-has-dalam-tenderloin',
                'unit' => '500 gr',
                'price' => 76000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Chilled · Halal Bersertifikat',
                'short_description' => 'Potongan empuk serat halus, dikemas vakum dingin.',
                'description' => 'Daging sapi segar potongan has dalam halal dan higienis. Cocok untuk tumis sapi lada hitam, teriyaki, empal lembut, dan steak.',
                'image' => 'images/products/daging-sapi.jpg',
                'variants' => [
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 39500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 76000, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '1 kg', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 148000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'daging-unggas',
                'sku' => 'TK-DGG-002',
                'name' => 'Japfa Best Dada Ayam Fillet',
                'slug' => 'dada-ayam-fillet-tanpa-tulang',
                'unit' => '500 gr / pack',
                'price' => 33500,
                'flash_sale_price' => 27900,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Japfa Best · Tanpa Tulang',
                'short_description' => 'Dada ayam bersih tanpa kulit dan tulang, tinggi protein.',
                'description' => 'Dada ayam boneless skinless Japfa Best berstandar NKV & Halal. Praktis langsung diiris untuk chicken katsu, tumisan, atau sop ayam.',
                'image' => 'images/products/ayam-japfa.jpg',
                'variants' => [
                    ['label' => '250 gr / pack', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 17500, 'flash_sale_price' => 14900, 'is_default' => false],
                    ['label' => '500 gr / pack', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 33500, 'flash_sale_price' => 27900, 'is_default' => true],
                    ['label' => '1 kg / pack', 'unit_type' => 'kg', 'unit_value' => 1, 'price' => 64000, 'flash_sale_price' => 53900, 'is_default' => false],
                ],
            ],

            // === 4. IKAN & SEAFOOD ===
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

            // === 5. TELUR, TAHU & TEMPE ===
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

            // === 6. BUMBU & REMPAH ===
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
                'category' => 'bumbu-rempah',
                'sku' => 'TK-BMB-002',
                'name' => 'Daun Seledri Sup Segar',
                'slug' => 'daun-seledri-wangi-segar',
                'unit' => '100 gr / pack',
                'price' => 6500,
                'flash_sale_price' => 4200,
                'is_flash_sale' => true,
                'is_featured' => false,
                'is_private_label' => false,
                'origin' => 'Kebun Banjarbaru',
                'short_description' => 'Daun hijau wangi khas soto Banjar & sop bening.',
                'description' => 'Daun seledri segar dipetik pagi hari dan dikemas rapi agar batang tidak layu.',
                'image' => 'images/products/seledri.webp',
                'variants' => [
                    ['label' => '100 gr / pack', 'unit_type' => 'gram', 'unit_value' => 100, 'price' => 6500, 'flash_sale_price' => 4200, 'is_default' => true],
                    ['label' => '250 gr / pack', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 14500, 'flash_sale_price' => 9500, 'is_default' => false],
                ],
            ],
            [
                'category' => 'bumbu-rempah',
                'sku' => 'TK-BMB-003',
                'name' => 'Cabai Rawit Hiyung / Lokal Segar',
                'slug' => 'cabai-rawit-merah-segar',
                'unit' => '100 gr',
                'price' => 9500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Tapin · Pedas Segar',
                'short_description' => 'Tangkai hijau segar, pedas kuat khas Kalimantan.',
                'description' => 'Cabai rawit petik segar petani Tapin untuk sambal acan Banjar, nasi goreng, dan lauk penyetan.',
                'image' => 'images/products/cabai-rawit.jpg',
                'variants' => [
                    ['label' => '100 gr', 'unit_type' => 'gram', 'unit_value' => 100, 'price' => 9500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '250 gr', 'unit_type' => 'gram', 'unit_value' => 250, 'price' => 22500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '500 gr', 'unit_type' => 'gram', 'unit_value' => 500, 'price' => 43000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],

            // === 7. SUSU & DAIRY (PRODUK NYATA FMCG) ===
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
                'category' => 'susu-olahan',
                'sku' => 'TK-SSU-002',
                'name' => 'Kraft Keju Cheddar All in 1',
                'slug' => 'keju-cheddar-olahan-blok',
                'unit' => '150 gr / box',
                'price' => 24500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Kraft · Cheddar Blok',
                'short_description' => 'Mudah diparut tidak mudah putus, gurih susu asli.',
                'description' => 'Keju cheddar olahan Kraft kemasan blok praktis untuk taburan roti bakar, pisang keju Banjar, pasta, dan kue kering.',
                'image' => 'images/products/keju-kraft.jpg',
                'variants' => [
                    ['label' => '150 gr / box', 'unit_type' => 'box', 'unit_value' => 1, 'price' => 24500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '2 box (300 gr)', 'unit_type' => 'box', 'unit_value' => 2, 'price' => 46900, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'susu-olahan',
                'sku' => 'TK-SSU-003',
                'name' => 'Cimory Greek Style Yogurt Blueberry',
                'slug' => 'cimory-yogurt-blueberry',
                'unit' => '120 gr / cup',
                'price' => 11500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Cimory · Chiller 4°C',
                'short_description' => 'Yogurt kental lembut dengan selai buah blueberry asli.',
                'description' => 'Yogurt dingin tinggi kultur baik dari Cimory dengan rasa manis asam menyegarkan untuk sarapan atau camilan sehat.',
                'image' => 'images/products/yogurt-cimory.jpg',
                'variants' => [
                    ['label' => '120 gr / cup', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 11500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '4 cup (480 gr)', 'unit_type' => 'pack', 'unit_value' => 4, 'price' => 43500, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],

            // === 8. SEMBAKO & MINYAK (PRODUK NYATA FMCG) ===
            [
                'category' => 'sembako-minyak',
                'sku' => 'TK-MNY-001',
                'name' => 'Bimoli Minyak Goreng Klasik Pouch',
                'slug' => 'minyak-goreng-sawit-premium',
                'unit' => '2 L / pouch',
                'price' => 39500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => false,
                'origin' => 'Indofood · Bimoli Klasik',
                'short_description' => 'Jernih keemasan, panas stabil untuk gorengan renyah.',
                'description' => 'Bimoli Minyak Goreng Klasik dari biji kelapa sawit pilihan melalui pemurnian multi-proses sehingga gorengan lebih garing dan tidak cepat hitam.',
                'image' => 'images/products/bimoli-pouch.jpg',
                'variants' => [
                    ['label' => '1 L / pouch', 'unit_type' => 'liter', 'unit_value' => 1, 'price' => 20500, 'flash_sale_price' => null, 'is_default' => false],
                    ['label' => '2 L / pouch', 'unit_type' => 'liter', 'unit_value' => 2, 'price' => 39500, 'flash_sale_price' => null, 'is_default' => true],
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
                'category' => 'sembako-minyak',
                'sku' => 'TK-MNY-003',
                'name' => 'Tropicana Slim Minyak Bunga Matahari',
                'slug' => 'minyak-bunga-matahari-tropicana',
                'unit' => '946 ml / botol',
                'price' => 54000,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => false,
                'is_private_label' => false,
                'origin' => 'Nutrifood · Rendah Lemak Jenuh',
                'short_description' => 'Minyak biji bunga matahari ringan untuk tumis & salad.',
                'description' => 'Minyak bunga matahari tinggi Vitamin E dan rendah lemak jenuh untuk pilihan menumis harian yang lebih sehat.',
                'image' => 'images/products/minyak-bimoli.jpg',
                'variants' => [
                    ['label' => '946 ml / botol', 'unit_type' => 'botol', 'unit_value' => 1, 'price' => 54000, 'flash_sale_price' => null, 'is_default' => true],
                ],
            ],

            // === 9. BERAS & BIJI-BIJIAN ===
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

            // === 10. SIAP MASAK & SEGAR POTONG ===
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-RTC-001',
                'name' => 'Paket Sayur Sop Komplit Siap Masak',
                'slug' => 'paket-sayur-sop-komplit-tanikita',
                'unit' => '1 pack (450 gr)',
                'price' => 16500,
                'flash_sale_price' => 11500,
                'is_flash_sale' => true,
                'is_featured' => true,
                'is_private_label' => true,
                'origin' => 'Dapur TaniKita · Cuci Bersih',
                'short_description' => 'Wortel, kentang, buncis, seledri & tomat potong higienis.',
                'description' => 'Paket sayur sop siap rebus dalam 10 menit, dicuci air mengalir dan dipotong segar setiap pagi di dapur gerai TaniKita.',
                'image' => 'images/products/paket-sop.jpg',
                'variants' => [
                    ['label' => '1 pack (450 gr)', 'unit_type' => 'pack', 'unit_value' => 1, 'price' => 16500, 'flash_sale_price' => 11500, 'is_default' => true],
                    ['label' => '2 pack (900 gr)', 'unit_type' => 'pack', 'unit_value' => 2, 'price' => 31000, 'flash_sale_price' => 22000, 'is_default' => false],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-PLB-001',
                'name' => 'Nanas Madu Tamban Kupas Dingin',
                'slug' => 'nanas-madu-kupas-segar-tanikita',
                'unit' => '350 gr / box',
                'price' => 17500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => true,
                'origin' => 'Siap Santap · Chiller 4°C',
                'short_description' => 'Manis segar mata bersih, siap santap dari box dingin.',
                'description' => 'Nanas madu matang pohon dikupas bersih tanpa mata dan disimpan dingin, segar dimakan langsung kapan saja.',
                'image' => 'images/products/nanas.webp',
                'variants' => [
                    ['label' => '350 gr / box', 'unit_type' => 'box', 'unit_value' => 1, 'price' => 17500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '700 gr / box', 'unit_type' => 'box', 'unit_value' => 2, 'price' => 33000, 'flash_sale_price' => null, 'is_default' => false],
                ],
            ],
            [
                'category' => 'siap-masak-umkm',
                'sku' => 'TK-PLB-002',
                'name' => 'Mix Buah Potong Segar Dingin',
                'slug' => 'mix-buah-potong-segar-tanikita',
                'unit' => '400 gr / box',
                'price' => 22500,
                'flash_sale_price' => null,
                'is_flash_sale' => false,
                'is_featured' => true,
                'is_private_label' => true,
                'origin' => 'Dapur TaniKita · Siap Makan',
                'short_description' => 'Semangka tanpa biji, nanas madu, apel Fuji & anggur.',
                'description' => 'Empat macam buah segar dipotong dadu setiap pagi dalam kemasan food-grade dingin untuk bekal sehat di kantor.',
                'image' => 'images/products/buah-potong.jpg',
                'variants' => [
                    ['label' => '400 gr / box', 'unit_type' => 'box', 'unit_value' => 1, 'price' => 22500, 'flash_sale_price' => null, 'is_default' => true],
                    ['label' => '800 gr / box', 'unit_type' => 'box', 'unit_value' => 2, 'price' => 42500, 'flash_sale_price' => null, 'is_default' => false],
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

        // Deactivate obsolete SKUs from older seeds so SVG/duplicate items never show
        Product::query()->whereNotIn('sku', $activeSkus)->update(['is_active' => false]);
        Category::query()->whereNotIn('slug', $activeSlugs)->whereDoesntHave('products')->delete();

        foreach ($stores as $storeIndex => $store) {
            foreach ($products as $prodIndex => $product) {
                $baseStock = $product->is_flash_sale
                    ? (6 + (($prodIndex + $storeIndex * 2) % 9))
                    : (20 + (($prodIndex * 7 + $storeIndex * 5) % 45));

                StoreProductStock::query()->updateOrCreate(
                    ['store_id' => $store->id, 'product_id' => $product->id],
                    ['stock' => $baseStock, 'is_available' => true]
                );
            }
        }

        if (Order::query()->count() === 0) {
            $firstStore = $stores->first();
            $p1 = $products[0];
            $p2 = $products->firstWhere('sku', 'TK-SSU-001') ?? $products[1];
            $v1 = $p1->defaultVariant();
            $v2 = $p2->defaultVariant();

            $order = Order::query()->create([
                'order_number' => 'TK-20261124-0001',
                'user_id' => $customer->id,
                'store_id' => $firstStore->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'fulfillment_type' => 'delivery',
                'delivery_slot' => 'Sore (17:00 - 20:00 WITA)',
                'shipping_address' => $customer->address,
                'notes' => 'Tolong pilih tomat yang agak mengkal ya.',
                'subtotal' => ($p1->effective_price * 2) + $p2->effective_price,
                'discount_amount' => 0,
                'delivery_fee' => 10000,
                'total_amount' => ($p1->effective_price * 2) + $p2->effective_price + 10000,
                'payment_status' => 'paid',
                'order_status' => 'preparing',
                'payment_method' => 'qris',
                'paid_at' => now()->subMinutes(35),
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

            Subscription::query()->create([
                'user_id' => $customer->id,
                'store_id' => $firstStore->id,
                'plan_name' => 'Kotak Panen Keluarga',
                'plan_slug' => 'keluarga',
                'price_per_week' => 149000,
                'delivery_day' => 'Senin & Kamis Pagi',
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'shipping_address' => $customer->address,
                'status' => 'active',
            ]);
        }
    }
}

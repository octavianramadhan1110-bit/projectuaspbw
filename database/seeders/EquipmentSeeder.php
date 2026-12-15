<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        // Sinkronisasi 8 kategori utama agar sesuai dengan database aktif
        $categories = [
            'tenda'      => 'Tenda',
            'carrier'    => 'Tas & Carrier',
            'masak'      => 'Alat Masak',
            'tidur'      => 'Alat Tidur',
            'penerangan' => 'Penerangan',
            'camp-gear'  => 'Camp Gear',
            'pakaian'    => 'Pakaian & Sepatu',
            'beli'       => 'Logistik & Beli',
        ];

        $catMap = [];
        foreach ($categories as $slug => $catName) {
            $cat = Category::firstOrCreate(
                ['slug' => $slug],
                ['name' => $catName]
            );
            $catMap[$slug] = $cat->id;
        }

        // Katalog prototype (37 item representative dari seluruh kategori)
        $items = [
            // 1. Tenda (sewa)
            [
                'category_id'   => $catMap['tenda'],
                'name'          => 'Tenda Kapasitas 2 Orang',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tenda double layer anti hujan kapasitas 2-3 orang.',
                'price_per_day' => 25000,
                'stock_total'   => 8,
                'photo'         => 'images/alat/tenda/6.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['tenda'],
                'name'          => 'Tenda Kapasitas 4 Orang',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tenda keluarga/rombongan double layer frame alloy.',
                'price_per_day' => 35000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/tenda/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['tenda'],
                'name'          => 'Tenda Kapasitas 4 Orang (Blue)',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tenda dome kapasitas 4 orang warna biru tahan angin dan hujan.',
                'price_per_day' => 35000,
                'stock_total'   => 5,
                'photo'         => 'images/alat/tenda/5.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['tenda'],
                'name'          => 'Flysheet Outdoor',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Flysheet waterproof pelindung tambahan area camp.',
                'price_per_day' => 15000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/flysheet/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['tenda'],
                'name'          => 'Tiang Flysheet',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Set tiang penyangga flysheet bahan kokoh dan ringan.',
                'price_per_day' => 10000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/flysheet/2.png',
                'is_active'     => true,
            ],

            // 2. Tas & Carrier (sewa)
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Carrier 60L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tas gunung 60 liter lengkap dengan rain cover.',
                'price_per_day' => 25000,
                'stock_total'   => 7,
                'photo'         => 'images/alat/carrier/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Carrier Irco Gatotkaca 50+10L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Carrier 50+10L dengan backsystem nyaman untuk pendakian multi-hari.',
                'price_per_day' => 25000,
                'stock_total'   => 5,
                'photo'         => 'images/alat/carrier/2.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Carrier Arei Sentani 55L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tas gunung kapasitas 55L dengan kompartemen luas.',
                'price_per_day' => 25000,
                'stock_total'   => 5,
                'photo'         => 'images/alat/carrier/3.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Carrier Sportex Adventure 65L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Carrier kapasitas besar 65L untuk ekspedisi panjang.',
                'price_per_day' => 28000,
                'stock_total'   => 4,
                'photo'         => 'images/alat/carrier/5.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Daypack Eiger Kingfisher 10L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Daypack ringkas 10L cocok untuk summit attack atau tektok.',
                'price_per_day' => 12000,
                'stock_total'   => 8,
                'photo'         => 'images/alat/daypack/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Daypack Arei Orivesi 25L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Daypack 25L multifungsi untuk hiking harian.',
                'price_per_day' => 18000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/daypack/2.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['carrier'],
                'name'          => 'Daypack Arei Pandora 10L',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tas ringkas 10L ringan untuk kebutuhan logistik singkat.',
                'price_per_day' => 12000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/daypack/3.png',
                'is_active'     => true,
            ],

            // 3. Alat Masak (sewa)
            [
                'category_id'   => $catMap['masak'],
                'name'          => 'Kompor Portable Mini',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Kompor lipat windproof bahan stainless.',
                'price_per_day' => 10000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/alat-masak/5.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['masak'],
                'name'          => 'Cooking Set Nesting',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Paket panci, wajan, dan teko gunung anti lengket.',
                'price_per_day' => 15000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/alat-masak/3.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['masak'],
                'name'          => 'Kompor Kembang',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Kompor camping model kembang dengan pelindung angin lipat.',
                'price_per_day' => 12000,
                'stock_total'   => 8,
                'photo'         => 'images/alat/alat-masak/4.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['masak'],
                'name'          => 'Kompor Koper',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Kompor portable model koper stabil untuk masak kelompok.',
                'price_per_day' => 20000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/alat-masak/6.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['masak'],
                'name'          => 'Kompor Ultralight',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Kompor selang ultralight bertenaga besar dan hemat ruang.',
                'price_per_day' => 15000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/alat-masak/7.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['masak'],
                'name'          => 'Grill Pan BBQ',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Panggangan anti lengket praktis untuk acara camp/BBQ.',
                'price_per_day' => 15000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/alat-masak/8.png',
                'is_active'     => true,
            ],

            // 4. Alat Tidur (sewa)
            [
                'category_id'   => $catMap['tidur'],
                'name'          => 'Sleeping Bag Polar',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Sleeping bag bahan polar hangat untuk suhu dingin.',
                'price_per_day' => 10000,
                'stock_total'   => 15,
                'photo'         => 'images/alat/sleep/4.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['tidur'],
                'name'          => 'Matras Camping',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Matras spons gulung tebal nyaman untuk alas tidur.',
                'price_per_day' => 5000,
                'stock_total'   => 20,
                'photo'         => 'images/alat/sleep/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['tidur'],
                'name'          => 'Matras Alumunium Foil',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Matras foil penahan hawa dingin dari permukaan tanah.',
                'price_per_day' => 8000,
                'stock_total'   => 12,
                'photo'         => 'images/alat/sleep/2.png',
                'is_active'     => true,
            ],

            // 5. Penerangan (sewa)
            [
                'category_id'   => $catMap['penerangan'],
                'name'          => 'Headlamp LED',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Lampu kepala LED baterai isi ulang terang dan tahan lama.',
                'price_per_day' => 10000,
                'stock_total'   => 12,
                'photo'         => 'images/alat/alat-masak/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['penerangan'],
                'name'          => 'Lampu Tenda Emergency',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Lampu gantung tenda multifungsi dengan cahaya merata.',
                'price_per_day' => 10000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/penerangan/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['penerangan'],
                'name'          => 'Senter LED TaffLED',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Senter jarak jauh sorot fokus untuk navigasi malam.',
                'price_per_day' => 10000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/penerangan/2.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['penerangan'],
                'name'          => 'Power Bank 10.000 mAh',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Power bank kapasitas 10.000 mAh untuk cadangan daya di gunung.',
                'price_per_day' => 15000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/power-bank.png',
                'is_active'     => true,
            ],

            // 6. Camp Gear (sewa)
            [
                'category_id'   => $catMap['camp-gear'],
                'name'          => 'Kursi Lipat',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Kursi lipat portable kuat dan nyaman untuk bersantai di camp.',
                'price_per_day' => 15000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/chill/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['camp-gear'],
                'name'          => 'Hammock Outdoor',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Ayunan gantung nylon lengkap dengan tali webbing.',
                'price_per_day' => 12000,
                'stock_total'   => 8,
                'photo'         => 'images/alat/chill/2.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['camp-gear'],
                'name'          => 'Meja Lipat',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Meja lipat aluminium ringan untuk perlengkapan makan/masak.',
                'price_per_day' => 20000,
                'stock_total'   => 6,
                'photo'         => 'images/alat/chill/3.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['camp-gear'],
                'name'          => 'Trekking Pole',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Tongkat bantu pendakian adjustable dengan peredam kejut.',
                'price_per_day' => 15000,
                'stock_total'   => 12,
                'photo'         => 'images/alat/hiking/2.png',
                'is_active'     => true,
            ],

            // 7. Pakaian & Sepatu (sewa)
            [
                'category_id'   => $catMap['pakaian'],
                'name'          => 'Sepatu Gunung',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Sepatu tracking sol grip anti selip untuk jalur berbatu.',
                'price_per_day' => 30000,
                'stock_total'   => 8,
                'photo'         => 'images/alat/hiking/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['pakaian'],
                'name'          => 'Jaket Outdoor',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Jaket gunung windproof dan water-repellent.',
                'price_per_day' => 25000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/jaket/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['pakaian'],
                'name'          => 'Sarung Tangan Polar',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Sarung tangan hangat penahan angin di puncak.',
                'price_per_day' => 8000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/sarung-tangan/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['pakaian'],
                'name'          => 'Topi Rimba',
                'type'          => Equipment::TYPE_SEWA,
                'description'   => 'Topi rimba pelindung panas matahari dengan tali pengikat.',
                'price_per_day' => 8000,
                'stock_total'   => 10,
                'photo'         => 'images/alat/topi/1.png',
                'is_active'     => true,
            ],

            // 8. Logistik & Beli (jual putus / habis pakai)
            [
                'category_id'   => $catMap['beli'],
                'name'          => 'hand warmer',
                'type'          => Equipment::TYPE_JUAL,
                'description'   => 'Penghangat tangan instan sekali pakai untuk suhu ekstrem.',
                'price_per_day' => 10000,
                'stock_total'   => 25,
                'photo'         => 'images/alat/sale-only/4.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['beli'],
                'name'          => 'Gas Portabel',
                'type'          => Equipment::TYPE_JUAL,
                'description'   => 'Tabung gas kaleng portabel untuk kompor camping (beli putus).',
                'price_per_day' => 25000,
                'stock_total'   => 30,
                'photo'         => 'images/alat/sleep/3.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['beli'],
                'name'          => 'Emergency Blanket',
                'type'          => Equipment::TYPE_JUAL,
                'description'   => 'Selimut thermal darurat penahan panas tubuh (beli putus).',
                'price_per_day' => 15000,
                'stock_total'   => 20,
                'photo'         => 'images/alat/sale-only/1.png',
                'is_active'     => true,
            ],
            [
                'category_id'   => $catMap['beli'],
                'name'          => 'Body Warmer',
                'type'          => Equipment::TYPE_JUAL,
                'description'   => 'Koyo penghangat badan tahan hingga 10+ jam (beli putus).',
                'price_per_day' => 15000,
                'stock_total'   => 20,
                'photo'         => 'images/alat/sale-only/5.png',
                'is_active'     => true,
            ],
        ];

        foreach ($items as $item) {
            Equipment::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}

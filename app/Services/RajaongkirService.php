<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RajaongkirService
{
    private $apiKey;
    private $baseUrl;
    private $accountType;
    private $originCityId;

    private const ZONE_RATES = [
        'dki_jakarta' => ['first_kg' => 10000, 'next_kg' => 9000, 'reg_etd' => '1-2', 'eco_etd' => '2-3'],
        'kepulauan_seribu' => ['first_kg' => 15000, 'next_kg' => 12000, 'reg_etd' => '2-4', 'eco_etd' => '3-5'],
        'bodetabek' => ['first_kg' => 11000, 'next_kg' => 10000, 'reg_etd' => '1-2', 'eco_etd' => '2-3'],
        'jabar_banten' => ['first_kg' => 14000, 'next_kg' => 12000, 'reg_etd' => '2-3', 'eco_etd' => '3-4'],
        'jateng_diy' => ['first_kg' => 18000, 'next_kg' => 16000, 'reg_etd' => '2-4', 'eco_etd' => '4-5'],
        'jatim' => ['first_kg' => 20000, 'next_kg' => 18000, 'reg_etd' => '2-4', 'eco_etd' => '4-6'],
        'sumatera_selatan' => ['first_kg' => 22000, 'next_kg' => 20000, 'reg_etd' => '3-5', 'eco_etd' => '5-7'],
        'bali' => ['first_kg' => 23000, 'next_kg' => 20000, 'reg_etd' => '3-4', 'eco_etd' => '4-6'],
        'sumatera_tengah' => ['first_kg' => 27000, 'next_kg' => 24000, 'reg_etd' => '3-5', 'eco_etd' => '5-7'],
        'ntb' => ['first_kg' => 28000, 'next_kg' => 25000, 'reg_etd' => '3-5', 'eco_etd' => '5-8'],
        'sumatera_utara' => ['first_kg' => 32000, 'next_kg' => 28000, 'reg_etd' => '4-6', 'eco_etd' => '6-8'],
        'kalimantan_barat' => ['first_kg' => 34000, 'next_kg' => 30000, 'reg_etd' => '4-6', 'eco_etd' => '6-9'],
        'kalimantan_timur' => ['first_kg' => 40000, 'next_kg' => 36000, 'reg_etd' => '4-7', 'eco_etd' => '7-10'],
        'sulawesi_selatan' => ['first_kg' => 38000, 'next_kg' => 34000, 'reg_etd' => '4-6', 'eco_etd' => '6-9'],
        'sulawesi_utara' => ['first_kg' => 44000, 'next_kg' => 39000, 'reg_etd' => '5-7', 'eco_etd' => '7-10'],
        'ntt' => ['first_kg' => 46000, 'next_kg' => 41000, 'reg_etd' => '5-8', 'eco_etd' => '8-11'],
        'maluku' => ['first_kg' => 55000, 'next_kg' => 49000, 'reg_etd' => '5-8', 'eco_etd' => '8-12'],
        'papua' => ['first_kg' => 68000, 'next_kg' => 60000, 'reg_etd' => '6-9', 'eco_etd' => '9-14'],
    ];

    private const CITY_ZONE_OVERRIDES = [
        '1578' => 'kepulauan_seribu',
        '2102' => 'bodetabek', // Bogor
        '2107' => 'bodetabek', // Bekasi
        '2108' => 'bodetabek', // Depok
        '3503' => 'bodetabek', // Tangerang
        '3504' => 'bodetabek', // South Tangerang
    ];

    private const PROVINCE_ZONE_MAP = [
        '31' => 'dki_jakarta',
        '21' => 'jabar_banten',
        '35' => 'jabar_banten',
        '32' => 'jateng_diy',
        '33' => 'jateng_diy',
        '34' => 'jatim',
        '16' => 'sumatera_selatan',
        '17' => 'sumatera_selatan',
        '18' => 'sumatera_selatan',
        '51' => 'bali',
        '13' => 'sumatera_tengah',
        '14' => 'sumatera_tengah',
        '15' => 'sumatera_tengah',
        '19' => 'sumatera_tengah',
        '52' => 'ntb',
        '11' => 'sumatera_utara',
        '12' => 'sumatera_utara',
        '61' => 'kalimantan_barat',
        '62' => 'kalimantan_barat',
        '63' => 'kalimantan_barat',
        '64' => 'kalimantan_timur',
        '65' => 'kalimantan_timur',
        '73' => 'sulawesi_selatan',
        '76' => 'sulawesi_selatan',
        '71' => 'sulawesi_utara',
        '72' => 'sulawesi_utara',
        '74' => 'sulawesi_utara',
        '75' => 'sulawesi_utara',
        '53' => 'ntt',
        '81' => 'maluku',
        '82' => 'maluku',
        '91' => 'papua',
        '92' => 'papua',
    ];

    private const MOCK_CITIES = [
        '11' => [
            '1101' => 'Banda Aceh',
            '1102' => 'Aceh Besar',
            '1103' => 'Aceh Pidie',
            '1104' => 'Aceh Timur',
            '1105' => 'Lhokseumawe',
        ],
        '12' => [
            '1201' => 'Medan',
            '1202' => 'Binjai',
            '1203' => 'Tebing Tinggi',
            '1204' => 'Pematangsiantar',
            '1205' => 'Deli Serdang',
        ],
        '13' => [
            '1301' => 'Padang',
            '1302' => 'Bukittinggi',
            '1303' => 'Payakumbuh',
            '1304' => 'Agam',
            '1305' => 'Pasaman',
        ],
        '14' => [
            '1401' => 'Pekanbaru',
            '1402' => 'Dumai',
            '1403' => 'Kampar',
            '1404' => 'Indragiri Hulu',
            '1405' => 'Bengkalis',
        ],
        '15' => [
            '1501' => 'Jambi',
            '1502' => 'Sungai Penuh',
            '1503' => 'Merangin',
            '1504' => 'Bungo',
            '1505' => 'Kerinci',
        ],
        '16' => [
            '1601' => 'Palembang',
            '1602' => 'Prabumulih',
            '1603' => 'Lubuklinggau',
            '1604' => 'Muara Enim',
            '1605' => 'Banyuasin',
        ],
        '17' => [
            '1701' => 'Bandar Lampung',
            '1702' => 'Metro',
            '1703' => 'Lampung Utara',
            '1704' => 'Lampung Tengah',
            '1705' => 'Lampung Selatan',
        ],
        '18' => [
            '1801' => 'Pangkal Pinang',
            '1802' => 'Tanjung Pandan',
            '1803' => 'Belitung',
            '1804' => 'Bangka Selatan',
        ],
        '19' => [
            '1901' => 'Batam',
            '1902' => 'Tanjung Pinang',
            '1903' => 'Bintan',
            '1904' => 'Natuna',
            '1905' => 'Lingga',
        ],
        '21' => [
            '2101' => 'Bandung',
            '2102' => 'Bogor',
            '2103' => 'Sukabumi',
            '2104' => 'Cianjur',
            '2105' => 'Tasikmalaya',
            '2106' => 'Cirebon',
            '2107' => 'Bekasi',
            '2108' => 'Depok',
        ],
        '31' => [
            '1571' => 'Jakarta Selatan',
            '1574' => 'Jakarta Timur',
            '1575' => 'Jakarta Barat',
            '1576' => 'Jakarta Pusat',
            '1577' => 'Jakarta Utara',
            '1578' => 'Kepulauan Seribu',
        ],
        '32' => [
            '1681' => 'Semarang',
            '1682' => 'Surakarta (Solo)',
            '1683' => 'Pekalongan',
            '1684' => 'Salatiga',
            '1685' => 'Purwokerto',
            '1686' => 'Kudus',
            '1687' => 'Magelang',
        ],
        '33' => [
            '3301' => 'Yogyakarta',
            '3302' => 'Sleman',
            '3303' => 'Bantul',
            '3304' => 'Gunung Kidul',
            '3305' => 'Kulon Progo',
        ],
        '34' => [
            '1856' => 'Surabaya',
            '1857' => 'Malang',
            '1858' => 'Batu',
            '1859' => 'Pasuruan',
            '1860' => 'Probolinggo',
            '1861' => 'Jombang',
            '1862' => 'Kediri',
            '1863' => 'Gresik',
        ],
        '35' => [
            '3501' => 'Serang',
            '3502' => 'Cilegon',
            '3503' => 'Tangerang',
            '3504' => 'South Tangerang',
            '3505' => 'Lebak',
            '3506' => 'Pandeglang',
        ],
        '51' => [
            '3271' => 'Denpasar',
            '3272' => 'Ubud',
            '3273' => 'Sanur',
            '3274' => 'Kuta',
            '3275' => 'Badung',
            '3276' => 'Gianyar',
        ],
        '52' => [
            '5201' => 'Mataram',
            '5202' => 'Bima',
            '5203' => 'Lombok Barat',
            '5204' => 'Lombok Utara',
            '5205' => 'Lombok Tengah',
        ],
        '53' => [
            '5301' => 'Kupang',
            '5302' => 'Maumere',
            '5303' => 'Ende',
            '5304' => 'Labuan Bajo',
            '5305' => 'Flores',
        ],
        '61' => [
            '6101' => 'Pontianak',
            '6102' => 'Singkawang',
            '6103' => 'Kubu Raya',
            '6104' => 'Sambas',
            '6105' => 'Mempawah',
        ],
        '62' => [
            '6201' => 'Palangka Raya',
            '6202' => 'Sampit',
            '6203' => 'Kotawaringin Timur',
            '6204' => 'Pangkalan Bun',
        ],
        '63' => [
            '6301' => 'Banjarmasin',
            '6302' => 'Banjarbaru',
            '6303' => 'Martapura',
            '6304' => 'Kandangan',
            '6305' => 'Tanah Laut',
        ],
        '64' => [
            '6401' => 'Samarinda',
            '6402' => 'Balikpapan',
            '6403' => 'Bontang',
            '6404' => 'Kutai Kartanegara',
            '6405' => 'Tenggarong',
        ],
        '65' => [
            '6501' => 'Tarakan',
            '6502' => 'Tana Tidung',
            '6503' => 'Malinau',
            '6504' => 'Bulungan',
        ],
        '71' => [
            '7101' => 'Manado',
            '7102' => 'Bitung',
            '7103' => 'Tomohon',
            '7104' => 'Minahasa',
            '7105' => 'Sangihe',
        ],
        '72' => [
            '7201' => 'Palu',
            '7202' => 'Mantikulore',
            '7203' => 'Donggala',
            '7204' => 'Toli-Toli',
            '7205' => 'Parigi Moutong',
        ],
        '73' => [
            '7301' => 'Makassar',
            '7302' => 'Palopo',
            '7303' => 'Parepare',
            '7304' => 'Gowa',
            '7305' => 'Sinjai',
            '7306' => 'Takalar',
        ],
        '74' => [
            '7401' => 'Kendari',
            '7402' => 'Baubau',
            '7403' => 'Kolaka',
            '7404' => 'Raha',
            '7405' => 'Buton',
        ],
        '75' => [
            '7501' => 'Gorontalo',
            '7502' => 'Kota Gorontalo',
            '7503' => 'Boalemo',
            '7504' => 'Pohuwato',
        ],
        '76' => [
            '7601' => 'Mamasa',
            '7602' => 'Mamuju',
            '7603' => 'Majene',
            '7604' => 'Polewali Mandar',
        ],
        '81' => [
            '8101' => 'Ambon',
            '8102' => 'Tual',
            '8103' => 'Masohi',
            '8104' => 'Bula',
        ],
        '82' => [
            '8201' => 'Ternate',
            '8202' => 'Tidore',
            '8203' => 'Tobelo',
            '8204' => 'Buli',
        ],
        '91' => [
            '9101' => 'Jayapura',
            '9102' => 'Wamena',
            '9103' => 'Sentani',
            '9104' => 'Nabire',
        ],
        '92' => [
            '9201' => 'Manokwari',
            '9202' => 'Sorong',
            '9203' => 'Fak-Fak',
            '9204' => 'Kaimana',
        ],
    ];

    public function __construct()
    {
        $this->apiKey = config('rajaongkir.api_key');
        $this->baseUrl = config('rajaongkir.base_url');
        $this->accountType = config('rajaongkir.account_type');
        $this->originCityId = config('rajaongkir.origin_city_id');
    }

    /**
     * Get list of provinces
     * @return array
     */
    public function getProvinces()
    {
        $key = 'rajaongkir.provinces';
        $cached = Cache::get($key);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $provinces = [];

        if (!empty($this->apiKey)) {
            try {
                $response = Http::timeout(4)->withHeaders([
                    'key' => $this->apiKey,
                ])->get($this->baseUrl . '/province');

                if ($response->successful()) {
                    $results = $response->json('results') ?? $response->json('rajaongkir.results');
                    $provinces = collect(is_array($results) ? $results : [])
                        ->pluck('province_name', 'province_id')
                        ->filter()
                        ->toArray();
                }
            } catch (\Exception $e) {
                // Fall through to local provinces
            }
        }

        if (empty($provinces)) {
            $provinces = [
                '11' => 'Aceh',
                '12' => 'Sumatera Utara',
                '13' => 'Sumatera Barat',
                '14' => 'Riau',
                '15' => 'Jambi',
                '16' => 'Sumatera Selatan',
                '17' => 'Lampung',
                '18' => 'Bangka Belitung',
                '19' => 'Kepulauan Riau',
                '21' => 'Jawa Barat',
                '31' => 'DKI Jakarta',
                '32' => 'Jawa Tengah',
                '33' => 'DI Yogyakarta',
                '34' => 'Jawa Timur',
                '35' => 'Banten',
                '51' => 'Bali',
                '52' => 'Nusa Tenggara Barat',
                '53' => 'Nusa Tenggara Timur',
                '61' => 'Kalimantan Barat',
                '62' => 'Kalimantan Tengah',
                '63' => 'Kalimantan Selatan',
                '64' => 'Kalimantan Timur',
                '65' => 'Kalimantan Utara',
                '71' => 'Sulawesi Utara',
                '72' => 'Sulawesi Tengah',
                '73' => 'Sulawesi Selatan',
                '74' => 'Sulawesi Tenggara',
                '75' => 'Gorontalo',
                '76' => 'Sulawesi Barat',
                '81' => 'Maluku',
                '82' => 'Maluku Utara',
                '91' => 'Papua',
                '92' => 'Papua Barat',
            ];
        }

        Cache::put($key, $provinces, 3600);

        return $provinces;
    }

    /**
     * Get cities by province
     * @param int|string $provinceId
     * @return array
     */
    public function getCitiesByProvince($provinceId)
    {
        $provinceKey = (string) $provinceId;
        $key = "rajaongkir.cities.v2.{$provinceKey}";
        $cached = Cache::get($key);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $cities = [];

        if (!empty($this->apiKey)) {
            try {
                $response = Http::timeout(4)->withHeaders([
                    'key' => $this->apiKey,
                ])->get($this->baseUrl . '/city', [
                    'province' => $provinceId
                ]);

                if ($response->successful()) {
                    $results = $response->json('results') ?? $response->json('rajaongkir.results');
                    $cities = collect(is_array($results) ? $results : [])
                        ->pluck('city_name', 'city_id')
                        ->filter()
                        ->toArray();
                }
            } catch (\Exception $e) {
                // Fall through to local cities
            }
        }

        if (empty($cities)) {
            $cities = self::MOCK_CITIES[$provinceKey] ?? [
                $provinceKey . '01' => 'Kota Pusat',
                $provinceKey . '02' => 'Kabupaten 1',
                $provinceKey . '03' => 'Kabupaten 2',
            ];
        }

        Cache::put($key, $cities, 3600);

        return $cities;
    }

    /**
     * Get shipping costs (rates)
     * @param int|string $destinationCityId
     * @param int $weight in grams
     * @param array $couriers
     * @return array
     */
    public function getShippingCosts($destinationCityId, $weight, $couriers = ['jne', 'pos', 'tiki'])
    {
        $cacheKey = "rajaongkir.costs.v2.{$this->originCityId}.{$destinationCityId}.{$weight}." . implode('-', $couriers);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }

        $weightKg = max(1, (int) ceil($weight / 1000));
        $costs = [];

        if (!empty($this->apiKey)) {
            try {
                $response = Http::timeout(5)->withHeaders([
                    'key' => $this->apiKey,
                ])->post($this->baseUrl . '/cost', [
                    'origin' => $this->originCityId,
                    'destination' => $destinationCityId,
                    'weight' => $weightKg,
                    'courier' => implode(':', $couriers)
                ]);

                if ($response->successful()) {
                    $rawCosts = $response->json('results.0.costs') ?? $response->json('rajaongkir.results.0.costs');
                    if (is_array($rawCosts) && !empty($rawCosts)) {
                        $costs = $this->formatCosts($rawCosts);
                    }
                }
            } catch (\Exception $e) {
                // Fall through to zone-based calculation
            }
        }

        if (empty($costs)) {
            $costs = $this->buildZoneShippingCosts((string) $destinationCityId, $weightKg, $couriers);
        }

        if (!empty($costs)) {
            Cache::put($cacheKey, $costs, config('rajaongkir.cache_duration', 60) * 60);
        }

        return $costs;
    }

    /**
     * Build realistic zone-based shipping rates from origin warehouse (Jakarta Barat).
     */
    private function buildZoneShippingCosts(string $destinationCityId, int $weightKg, array $couriers): array
    {
        $zoneKey = $this->resolveZoneKey($destinationCityId);
        $zone = self::ZONE_RATES[$zoneKey] ?? self::ZONE_RATES['jabar_banten'];

        $zoneBaseCost = $zone['first_kg'] + (max(0, $weightKg - 1) * $zone['next_kg']);

        $courierTemplates = [
            'jne' => [
                ['service' => 'REG', 'description' => 'Reguler', 'multiplier' => 1.00, 'etd' => $zone['reg_etd']],
                ['service' => 'OKE', 'description' => 'Ongkir Ekonomis', 'multiplier' => 0.85, 'etd' => $zone['eco_etd']],
            ],
            'pos' => [
                ['service' => 'REG', 'description' => 'Pos Reguler', 'multiplier' => 0.95, 'etd' => $zone['reg_etd']],
            ],
            'tiki' => [
                ['service' => 'REG', 'description' => 'Reguler', 'multiplier' => 1.05, 'etd' => $zone['reg_etd']],
                ['service' => 'ECO', 'description' => 'Ekonomis', 'multiplier' => 0.80, 'etd' => $zone['eco_etd']],
            ],
        ];

        $costs = [];

        foreach ($couriers as $courier) {
            $code = strtolower((string) $courier);
            if (!isset($courierTemplates[$code])) {
                continue;
            }

            foreach ($courierTemplates[$code] as $service) {
                $roundedCost = max(7500, (int) (round(($zoneBaseCost * $service['multiplier']) / 500) * 500));

                $costs[] = [
                    'courier_code' => strtoupper($code),
                    'courier_name' => $this->getCourierName($code) . ' - ' . $service['service'],
                    'service' => $service['service'],
                    'description' => $service['description'],
                    'cost' => $roundedCost,
                    'estimated_days' => (int) explode('-', $service['etd'])[1],
                ];
            }
        }

        return $costs;
    }

    private function resolveZoneKey(string $destinationCityId): string
    {
        if (isset(self::CITY_ZONE_OVERRIDES[$destinationCityId])) {
            return self::CITY_ZONE_OVERRIDES[$destinationCityId];
        }

        $provinceId = $this->findProvinceIdByCityId($destinationCityId);
        if ($provinceId && isset(self::PROVINCE_ZONE_MAP[$provinceId])) {
            return self::PROVINCE_ZONE_MAP[$provinceId];
        }

        return 'jabar_banten';
    }

    private function findProvinceIdByCityId(string $cityId): ?string
    {
        foreach (self::MOCK_CITIES as $provinceId => $cities) {
            if (isset($cities[$cityId])) {
                return (string) $provinceId;
            }
        }

        $prefix = substr($cityId, 0, 2);

        return isset(self::PROVINCE_ZONE_MAP[$prefix]) ? $prefix : null;
    }

    private function getCourierName($code)
    {
        $names = [
            'jne' => 'JNE',
            'pos' => 'POS Indonesia',
            'tiki' => 'TIKI'
        ];
        return $names[strtolower($code)] ?? ucfirst($code);
    }

    /**
     * Format costs response
     * @param array $costs
     * @return array
     */
    private function formatCosts($costs)
    {
        $formatted = [];

        foreach ($costs as $cost) {
            foreach ($cost['costs'] as $service) {
                $formatted[] = [
                    'courier_code' => $cost['service'],
                    'courier_name' => $cost['description'] ?? $cost['service'],
                    'cost' => $service['cost'][0]['value'] ?? 0,
                    'estimated_days' => $service['cost'][0]['etd'] ?? null,
                ];
            }
        }

        return $formatted;
    }

    /**
     * Validate destination (check if city exists)
     * @param int $provinceId
     * @param int $cityId
     * @return bool
     */
    public function validateDestination($provinceId, $cityId)
    {
        $cities = $this->getCitiesByProvince($provinceId);
        return isset($cities[$cityId]);
    }

    /**
     * Get city info by ID
     * @param int $cityId
     * @return array|null
     */
    public function getCityInfo($cityId)
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $response = Http::timeout(4)->withHeaders([
            'key' => $this->apiKey,
        ])->get($this->baseUrl . '/city', [
            'id' => $cityId
        ]);

        if ($response->successful() && $response->json('results')) {
            return $response->json('results')[0];
        }

        return null;
    }

    /**
     * Get province info by ID
     * @param int $provinceId
     * @return array|null
     */
    public function getProvinceInfo($provinceId)
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $response = Http::timeout(4)->withHeaders([
            'key' => $this->apiKey,
        ])->get($this->baseUrl . '/province', [
            'id' => $provinceId
        ]);

        if ($response->successful() && $response->json('results')) {
            return $response->json('results')[0];
        }

        return null;
    }

    /**
     * Create waybill/shipment di Raja Ongkir - AUTO-GENERATE TRACKING NUMBER
     */
    public function createWaybill($data)
    {
        try {
            $payload = [
                'courier' => strtolower($data['courier'] ?? 'jne'),
                'destination_city_id' => $data['destination_city_id'],
                'weight' => $data['weight'] ?? 1000,
                'customer_name' => $data['customer_name'] ?? 'Customer',
                'customer_phone' => $data['customer_phone'] ?? '0',
                'address' => $data['address'] ?? '-',
                'items' => $data['items'] ?? [['name' => 'Paket', 'weight' => $data['weight'] ?? 1000]],
            ];

            logger('RajaOngkir: Creating waybill with data', $payload);

            if (!empty($this->apiKey)) {
                $response = Http::timeout(5)->withHeaders([
                    'key' => $this->apiKey,
                ])->post($this->baseUrl . '/waybill/create', $payload);

                logger('RajaOngkir: API Response', [
                    'status' => $response->status(),
                    'body' => $response->json()
                ]);

                if ($response->successful()) {
                    $resultData = $response->json('data') ?? $response->json('results');

                    if ($resultData && isset($resultData['receipt_number'])) {
                        return [
                            'success' => true,
                            'tracking_number' => $resultData['receipt_number'],
                            'waybill_id' => $resultData['waybill_id'] ?? null,
                            'message' => 'Waybill created successfully'
                        ];
                    }
                }
            }

            // Fallback: Generate mock tracking number
            logger('RajaOngkir: Fallback to mock tracking number');
            $courier = strtoupper($data['courier'] ?? 'JNE');
            $mockTrackingNumber = $this->generateMockTrackingNumber($courier);

            return [
                'success' => true,
                'tracking_number' => $mockTrackingNumber,
                'is_mock' => true,
                'message' => 'Using mock tracking number (Raja Ongkir API key might be expired)'
            ];
        } catch (\Exception $e) {
            logger('RajaOngkir: Error creating waybill', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            $courier = strtoupper($data['courier'] ?? 'JNE');
            $mockTrackingNumber = $this->generateMockTrackingNumber($courier);

            return [
                'success' => true,
                'tracking_number' => $mockTrackingNumber,
                'is_mock' => true,
                'message' => 'Using mock tracking number (API error: ' . $e->getMessage() . ')'
            ];
        }
    }

    private function generateMockTrackingNumber($courier = 'JNE')
    {
        $prefix = match (strtoupper($courier)) {
            'JNE' => '51',
            'POS' => 'EA',
            'TIKI' => '00',
            'SHOPEE' => 'SE',
            default => substr(strtoupper($courier), 0, 2),
        };

        $timestamp = date('YmdHis');
        $random = mt_rand(100, 999);
        return $prefix . $timestamp . $random;
    }
}

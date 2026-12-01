<?php

declare(strict_types=1);

namespace App\Services\Onboarding;

class RegionCatalog
{
    /**
     * Cascading wilayah Indonesia: Provinsi -> Kota/Kabupaten -> Kecamatan.
     *
     * @var array<string, array<string, list<string>>>
     */
    private const CATALOG = [
        'DKI Jakarta' => [
            'Jakarta Selatan' => ['Kebayoran Baru', 'Setiabudi', 'Tebet', 'Pancoran', 'Cilandak'],
            'Jakarta Pusat' => ['Menteng', 'Tanah Abang', 'Gambir', 'Senen'],
            'Jakarta Barat' => ['Kebon Jeruk', 'Grogol Petamburan', 'Palmerah', 'Cengkareng'],
            'Jakarta Timur' => ['Matraman', 'Jatinegara', 'Duren Sawit', 'Cakung'],
            'Jakarta Utara' => ['Kelapa Gading', 'Penjaringan', 'Tanjung Priok'],
        ],
        'Jawa Barat' => [
            'Kota Bandung' => ['Coblong', 'Bandung Wetan', 'Cicendo', 'Sukajadi', 'Lengkong'],
            'Kota Bekasi' => ['Bekasi Selatan', 'Bekasi Barat', 'Bekasi Timur', 'Pondok Gede'],
            'Kota Bogor' => ['Bogor Tengah', 'Bogor Selatan', 'Bogor Utara', 'Tanah Sareal'],
            'Kota Depok' => ['Beji', 'Pancoran Mas', 'Sukmajaya', 'Cimanggis'],
        ],
        'Banten' => [
            'Kota Tangerang Selatan' => ['Serpong', 'Pondok Aren', 'Ciputat', 'Pamulang'],
            'Kota Tangerang' => ['Tangerang', 'Cipondoh', 'Karawaci', 'Ciledug'],
        ],
        'Jawa Tengah' => [
            'Kota Semarang' => ['Semarang Tengah', 'Semarang Selatan', 'Banyumanik', 'Tembalang'],
            'Kota Surakarta' => ['Laweyan', 'Banjarsari', 'Pasar Kliwon', 'Serengan'],
        ],
        'DI Yogyakarta' => [
            'Kota Yogyakarta' => ['Gondokusuman', 'Jetis', 'Kotagede', 'Umbulharjo'],
            'Kabupaten Sleman' => ['Depok', 'Mlati', 'Ngaglik', 'Kalasan'],
        ],
        'Jawa Timur' => [
            'Kota Surabaya' => ['Gubeng', 'Tegalsari', 'Wonokromo', 'Sukolilo', 'Rungkut'],
            'Kota Malang' => ['Klojen', 'Lowokwaru', 'Blimbing', 'Sukun'],
        ],
        'Sumatera Utara' => [
            'Kota Medan' => ['Medan Baru', 'Medan Petisah', 'Medan Polonia', 'Medan Johor'],
        ],
        'Bali' => [
            'Kota Denpasar' => ['Denpasar Selatan', 'Denpasar Barat', 'Denpasar Timur', 'Denpasar Utara'],
            'Kabupaten Badung' => ['Kuta', 'Kuta Selatan', 'Kuta Utara', 'Mengwi'],
        ],
        'Sulawesi Selatan' => [
            'Kota Makassar' => ['Panakkukang', 'Rappocini', 'Ujung Pandang', 'Tamalanrea'],
        ],
        'Kalimantan Timur' => [
            'Kota Balikpapan' => ['Balikpapan Selatan', 'Balikpapan Kota', 'Balikpapan Tengah'],
        ],
        'Papua' => [
            'Kota Jayapura' => ['Jayapura Selatan', 'Jayapura Utara', 'Abepura'],
        ],
    ];

    /**
     * @return array<string, array<string, list<string>>>
     */
    public function tree(): array
    {
        return self::CATALOG;
    }

    /**
     * @return list<string>
     */
    public function provinces(): array
    {
        return array_keys(self::CATALOG);
    }

    /**
     * @return list<string>
     */
    public function citiesFor(string $province): array
    {
        return array_keys(self::CATALOG[$province] ?? []);
    }

    /**
     * @return list<string>
     */
    public function districtsFor(string $province, string $city): array
    {
        return self::CATALOG[$province][$city] ?? [];
    }

    public function isValidSelection(string $province, string $city, string $district): bool
    {
        $districts = $this->districtsFor($province, $city);

        return in_array($district, $districts, true);
    }

    public function timezoneForProvince(string $province): string
    {
        return match ($province) {
            'Bali', 'Sulawesi Selatan', 'Kalimantan Timur' => 'Asia/Makassar',
            'Papua' => 'Asia/Jayapura',
            default => 'Asia/Jakarta',
        };
    }
}

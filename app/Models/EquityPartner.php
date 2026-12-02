<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EquityPartner extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bendera',
        'negara',
        'kode_iso',
        'institusi',
        'nama_mitra',
        'order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    /**
     * Map of common country names (ID & EN, lowercase) to ISO 3166-1 alpha-2 codes.
     */
    public const COUNTRY_ISO_MAP = [
        'indonesia' => 'ID',
        'malaysia' => 'MY',
        'singapura' => 'SG',
        'singapore' => 'SG',
        'thailand' => 'TH',
        'filipina' => 'PH',
        'philippines' => 'PH',
        'vietnam' => 'VN',
        'brunei' => 'BN',
        'brunei darussalam' => 'BN',
        'kamboja' => 'KH',
        'cambodia' => 'KH',
        'laos' => 'LA',
        'myanmar' => 'MM',
        'timor leste' => 'TL',
        'jepang' => 'JP',
        'japan' => 'JP',
        'tiongkok' => 'CN',
        'china' => 'CN',
        'cina' => 'CN',
        'taiwan' => 'TW',
        'hong kong' => 'HK',
        'hongkong' => 'HK',
        'makau' => 'MO',
        'macau' => 'MO',
        'korea selatan' => 'KR',
        'south korea' => 'KR',
        'korea' => 'KR',
        'india' => 'IN',
        'pakistan' => 'PK',
        'bangladesh' => 'BD',
        'sri lanka' => 'LK',
        'nepal' => 'NP',
        'yordania' => 'JO',
        'jordan' => 'JO',
        'arab saudi' => 'SA',
        'saudi arabia' => 'SA',
        'uni emirat arab' => 'AE',
        'uae' => 'AE',
        'qatar' => 'QA',
        'turki' => 'TR',
        'turkey' => 'TR',
        'mesir' => 'EG',
        'egypt' => 'EG',
        'austria' => 'AT',
        'ceko' => 'CZ',
        'czechia' => 'CZ',
        'czech republic' => 'CZ',
        'republik ceko' => 'CZ',
        'jerman' => 'DE',
        'germany' => 'DE',
        'prancis' => 'FR',
        'perancis' => 'FR',
        'france' => 'FR',
        'belanda' => 'NL',
        'netherlands' => 'NL',
        'inggris' => 'GB',
        'britania raya' => 'GB',
        'united kingdom' => 'GB',
        'uk' => 'GB',
        'italia' => 'IT',
        'italy' => 'IT',
        'spanyol' => 'ES',
        'spain' => 'ES',
        'portugal' => 'PT',
        'swiss' => 'CH',
        'switzerland' => 'CH',
        'swedia' => 'SE',
        'sweden' => 'SE',
        'norwegia' => 'NO',
        'norway' => 'NO',
        'denmark' => 'DK',
        'finlandia' => 'FI',
        'finland' => 'FI',
        'polandia' => 'PL',
        'poland' => 'PL',
        'belgia' => 'BE',
        'belgium' => 'BE',
        'irlandia' => 'IE',
        'ireland' => 'IE',
        'rusia' => 'RU',
        'russia' => 'RU',
        'hungaria' => 'HU',
        'hungary' => 'HU',
        'yunani' => 'GR',
        'greece' => 'GR',
        'amerika serikat' => 'US',
        'united states' => 'US',
        'usa' => 'US',
        'kanada' => 'CA',
        'canada' => 'CA',
        'australia' => 'AU',
        'selandia baru' => 'NZ',
        'new zealand' => 'NZ',
        'brasil' => 'BR',
        'brazil' => 'BR',
        'meksiko' => 'MX',
        'mexico' => 'MX',
        'afrika selatan' => 'ZA',
        'south africa' => 'ZA',
        'maroko' => 'MA',
        'morocco' => 'MA',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (self $partner) {
            $partner->negara = trim((string) $partner->negara);
            $partner->institusi = trim((string) $partner->institusi);
            $partner->nama_mitra = trim((string) $partner->nama_mitra);

            $iso = strtoupper(trim((string) $partner->kode_iso));
            if ($iso === '' && $partner->negara !== '') {
                $iso = self::resolveIsoFromCountry($partner->negara) ?? '';
            }
            $partner->kode_iso = $iso !== '' ? $iso : null;

            $bendera = trim((string) $partner->bendera);
            if ($bendera === '' && $partner->kode_iso) {
                $bendera = self::isoToFlagEmoji($partner->kode_iso);
            }
            $partner->bendera = $bendera !== '' ? $bendera : null;
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function resolveIsoFromCountry(string $country): ?string
    {
        $normalized = mb_strtolower(trim($country));
        return self::COUNTRY_ISO_MAP[$normalized] ?? null;
    }

    public static function isoToFlagEmoji(?string $iso): ?string
    {
        if (!$iso) {
            return null;
        }
        $iso = strtoupper(trim($iso));
        if (!preg_match('/^[A-Z]{2}$/', $iso)) {
            return null;
        }

        $first = mb_chr(0x1F1E6 + (ord($iso[0]) - ord('A')), 'UTF-8');
        $second = mb_chr(0x1F1E6 + (ord($iso[1]) - ord('A')), 'UTF-8');

        return $first . $second;
    }

    public function getFlagUrlAttribute(): ?string
    {
        if (!$this->kode_iso || !preg_match('/^[A-Za-z]{2}$/', $this->kode_iso)) {
            return null;
        }

        return 'https://flagcdn.com/w40/' . strtolower($this->kode_iso) . '.png';
    }
}

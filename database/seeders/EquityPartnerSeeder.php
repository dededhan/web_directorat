<?php

namespace Database\Seeders;

use App\Models\EquityPartner;
use Illuminate\Database\Seeder;

class EquityPartnerSeeder extends Seeder
{
    public function run(): void
    {
        if (EquityPartner::count() > 0) {
            return;
        }

        $partners = [
            ['MY', 'Malaysia', 'International Islamic University Malaysia', 'Irwandi Jaswir'],
            ['MY', 'Malaysia', 'International Islamic University Malaysia', 'Prof. Dr. Betania Kartika Muflih'],
            ['MY', 'Malaysia', 'International Islamic University Malaysia', 'Mohd Hafiz Arzmi'],
            ['MY', 'Malaysia', 'Universiti Pendidikan Sultan Idris', 'Dr. Chamil Arkhasa Nikko bin Mazlan'],
            ['MY', 'Malaysia', 'Universiti Pendidikan Sultan Idris', 'Zulezwan bin Ab Malik'],
            ['MY', 'Malaysia', 'Universiti Pendidikan Sultan Idris', 'ChM. Dr. Aisyah binti Mohamad Sharif'],
            ['MY', 'Malaysia', 'Universiti Teknologi MARA', 'Dr. Ireena Nasiha Ibnu'],
            ['MY', 'Malaysia', 'Universiti Teknologi MARA', 'Muhammad Zulqarnain bin Mohd Nasir'],
            ['MY', 'Malaysia', 'Universiti Teknologi MARA', 'Prof. Madya Ts. Dr. Rosita Mohd. Tajuddin'],
            ['MY', 'Malaysia', 'Universiti Kebangsaan Malaysia', 'Prof. Dr. Mohd Hizam bin Hanafiah'],
            ['MY', 'Malaysia', 'Universiti Kebangsaan Malaysia', 'Prof. Dr. Mohd Hasimi Yaacob'],
            ['MY', 'Malaysia', 'Universiti Kebangsaan Malaysia', 'Prof. Mohd Nizam bin Ab Rahman'],
            ['MY', 'Malaysia', 'Universiti Kebangsaan Malaysia', 'Prof. Dr. Mohd Ambri Mohamed'],
            ['MY', 'Malaysia', 'Universiti Malaya', 'Prof. Dr. Fonny Dameaty Hutagalung'],
            ['MY', 'Malaysia', 'Universiti Malaya', 'Muhammad Faizal A. Ghani'],
            ['MY', 'Malaysia', 'Universiti Malaya', 'Prof. Dr. Goh Boon Tong'],
            ['MY', 'Malaysia', 'Universiti Malaya', 'Prof. Ir. Ts. Dr. Lai Chin Wei'],
            ['MY', 'Malaysia', 'Universiti Malaysia Sabah', 'Dr. Andrew Saw Tek Wei'],
            ['MY', 'Malaysia', 'Universiti Malaysia Sabah', 'Dr. Geoffrey Harvey Tanakinjal'],
            ['MY', 'Malaysia', 'Universiti Teknologi Malaysia', 'Hesham A. El Enshasy'],
            ['MY', 'Malaysia', 'Universiti Teknologi Malaysia', 'Prof. Dr. Noor Azean Atan'],
            ['MY', 'Malaysia', 'Management and Science University', 'Dr. Norarbaiyah binti Yaacob'],
            ['MY', 'Malaysia', 'Sanggar Bimbingan Al Amin Segambut', 'Shohenuddin, M.Ed.'],
            ['MY', 'Malaysia', 'Universiti Putra Malaysia', 'Ir. Ts. Dr. Mohamed Thariq Hameed Sultan'],
            ['MY', 'Malaysia', 'Universiti Putra Malaysia', 'Prof. Dr. Yun-Hin Taufiq-Yap'],
            ['MY', 'Malaysia', 'Universiti Sultan Zainal Abidin', 'Muaz Azinuddin'],
            ['MY', 'Malaysia', 'Universiti Tun Hussein Onn Malaysia', 'Alias Masek'],
            ['MY', 'Malaysia', 'Universiti Sains Malaysia', 'Prof. Dr. Zainuriah Hassan'],
            ['MY', 'Malaysia', "Taylor's University", 'Prof. Dr. Noor Zaman Jhanjhi, Ph.D.'],
            ['ID', 'Indonesia', 'Universitas Negeri Semarang', 'Prof. Dr. Woro Sumarni, M.Si.'],
            ['ID', 'Indonesia', 'Universitas Negeri Semarang', 'Dr. Andry Akhiruyanto, S.Pd., M.Pd.'],
            ['ID', 'Indonesia', 'Universitas Indonesia', 'Chairul Hudaya, Ph.D.'],
            ['ID', 'Indonesia', 'Universitas Negeri Malang', 'Bagus Shandy Narmaditya'],
            ['ID', 'Indonesia', 'Universitas Negeri Surabaya', 'Binar Kurnia Prahani'],
            ['ID', 'Indonesia', 'Universitas Negeri Yogyakarta', 'Yuyun Yulia, Ph.D'],
            ['JP', 'Jepang', 'Okayama University', 'Prof. Keigo Watanabe'],
            ['JP', 'Jepang', 'Osaka University', 'Prof. Dr. Norikazu Nishiyama'],
            ['JP', 'Jepang', 'Tamagawa University', 'Shinnosuke Ikeda'],
            ['JP', 'Jepang', 'Japan Advanced Institute of Science and Technology', 'Prof. Dr. Shinya Maenosono'],
            ['CN', 'Tiongkok', 'Donghua University', 'Prof. Lianjun Wang, Ph.D.'],
            ['CN', 'Tiongkok', 'Nanjing University', 'Hongyan Guo, Ph.D.'],
            ['TW', 'Taiwan', 'National Chung Cheng University', 'Sim Yong Huei, Teddy'],
            ['TW', 'Taiwan', 'National Cheng Kung University', 'Prof. Nai-Ying Ko, RN, Ph.D.'],
            ['KR', 'Korea Selatan', 'Yeungnam University', 'Prof. Thomas Nesakumar Jebakumar Immanuel Edison'],
            ['IN', 'India', 'Lovely Professional University', 'Prof. Dr. Amrik Singh, Ph.D'],
            ['IN', 'India', 'Vellore Institute of Technology', 'Dr. Ramalingam Udhayakumar'],
            ['PK', 'Pakistan', 'University of Sargodha', 'Dr. Muhammad Irfan'],
            ['JO', 'Yordania', 'The University of Jordan', 'Prof. Mamoon Allan, Ph.D'],
            ['AT', 'Austria', 'Johannes Kepler University Linz', 'Univ.-Prof. Zsolt Lavicza'],
            ['CZ', 'Ceko', 'University of Pardubice', 'Jan Pidanic'],
            ['TH', 'Thailand', 'Chulalongkorn University', 'Dr. Warinthorn Chavasiri'],
            ['PH', 'Filipina', 'Batangas University', 'Dr. Alvin Ryan'],
            ['HK', 'Hong Kong', 'The Education University of Hong Kong', 'Professor Sedat Gümüş'],
            ['SG', 'Singapura', 'National University of Singapore', 'Yiyun Shou'],
        ];

        foreach ($partners as $index => [$iso, $negara, $institusi, $namaMitra]) {
            EquityPartner::create([
                'kode_iso' => $iso,
                'negara' => $negara,
                'institusi' => $institusi,
                'nama_mitra' => $namaMitra,
                'order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}

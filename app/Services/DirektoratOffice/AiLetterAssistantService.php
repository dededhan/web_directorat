<?php

namespace App\Services\DirektoratOffice;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiLetterAssistantService
{
    /**
     * Generate a formal Indonesian university official letter draft.
     * Uses Gemini/OpenAI API if configured in .env, otherwise falls back to the UNJ Tata Naskah template engine.
     */
    public function generateDraft(array $input): array
    {
        $jenisSurat = $input['jenis_surat'] ?? 'Surat Tugas';
        $perihal = $input['perihal'] ?? '';
        $tujuan = $input['tujuan_penerima'] ?? '';
        $unit = $input['unit'] ?? 'Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan';
        $ringkasan = $input['ringkasan_isi'] ?? '';

        $geminiKey = env('GEMINI_API_KEY');
        if (! empty($geminiKey)) {
            $aiText = $this->callGeminiApi($geminiKey, $jenisSurat, $perihal, $tujuan, $unit, $ringkasan);
            if ($aiText !== null) {
                return [
                    'source' => 'gemini_ai',
                    'draft' => $aiText,
                ];
            }
        }

        return [
            'source' => 'template_engine',
            'draft' => $this->buildTemplateDraft($jenisSurat, $perihal, $tujuan, $unit, $ringkasan),
        ];
    }

    /**
     * Suggest an appropriate reviewer role/note based on letter type and content.
     */
    public function suggestReviewerNote(string $jenisSurat, string $unit): string
    {
        return match ($jenisSurat) {
            'Surat Tugas' => "Periksa kesesuaian nama, NIP/NIDN, periode penugasan, dan unit pengusul ({$unit}).",
            'Surat Undangan' => 'Pastikan hari, tanggal, waktu, tempat/tautan rapat, dan daftar undangan sudah lengkap.',
            'Surat Permohonan' => 'Verifikasi tujuan instansi, dasar hukum/kegiatan, dan kelengkapan lampiran.',
            'Nota Dinas' => "Tinjau urgensi teknis dan koordinasi antar-unit di lingkungan {$unit}.",
            default => "Periksa format tata naskah dinas UNJ dan substansi surat dari {$unit}.",
        };
    }

    private function callGeminiApi(string $apiKey, string $jenisSurat, string $perihal, string $tujuan, string $unit, string $ringkasan): ?string
    {
        try {
            $prompt = "Bertindaklah sebagai staf tata naskah dinas Universitas Negeri Jakarta (DITISIP UNJ). "
                . "Buatkan draf isi surat resmi berbahasa Indonesia baku dan formal (format HTML paragraf <p>...</p> saja tanpa kop surat dan tanpa tanda tangan). "
                . "Jenis Surat: {$jenisSurat}\n"
                . "Perihal: {$perihal}\n"
                . "Tujuan Penerima: {$tujuan}\n"
                . "Unit Pengusul: {$unit}\n"
                . "Poin/Ringkasan Isi: {$ringkasan}";

            $response = Http::timeout(15)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}",
                [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                ]
            );

            if ($response->successful()) {
                $text = $response->json('candidates.0.content.parts.0.text');
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('AI Letter Assistant Gemini fallback triggered: ' . $e->getMessage());
        }

        return null;
    }

    private function buildTemplateDraft(string $jenisSurat, string $perihal, string $tujuan, string $unit, string $ringkasan): string
    {
        $ringkasanClean = trim($ringkasan) !== '' ? $ringkasan : $perihal;

        return match ($jenisSurat) {
            'Surat Tugas' => "<p>Direktur Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan (DITISIP) Universitas Negeri Jakarta dengan ini menugaskan kepada:</p>"
                . "<p><strong>Pihak/Tim Terkait:</strong> {$tujuan}<br><strong>Unit Pengusul:</strong> {$unit}</p>"
                . "<p>Untuk melaksanakan kegiatan sesuai perihal <strong>{$perihal}</strong>, yaitu: {$ringkasanClean}</p>"
                . "<p>Demikian surat tugas ini dibuat untuk dilaksanakan dengan penuh tanggung jawab dan melaporkan hasilnya kepada Direktur DITISIP UNJ.</p>",

            'Surat Undangan' => "<p>Yth. {$tujuan}</p>"
                . "<p>Dengan hormat,</p>"
                . "<p>Sehubungan dengan agenda <strong>{$perihal}</strong> yang diselenggarakan oleh {$unit} DITISIP Universitas Negeri Jakarta, kami mengundang Bapak/Ibu untuk berkenan hadir pada kegiatan tersebut.</p>"
                . "<p><strong>Pokok Pembahasan:</strong> {$ringkasanClean}</p>"
                . "<p>Atas perhatian dan kehadiran Bapak/Ibu, kami ucapkan terima kasih.</p>",

            'Nota Dinas' => "<p><strong>Kepada Yth.:</strong> {$tujuan}<br><strong>Dari:</strong> {$unit}<br><strong>Perihal:</strong> {$perihal}</p>"
                . "<p>Dengan hormat, bersama ini kami sampaikan hal terkait {$ringkasanClean}</p>"
                . "<p>Mohon kiranya dapat ditindaklanjuti sesuai ketentuan yang berlaku di lingkungan Universitas Negeri Jakarta. Atas perhatian dan kerja samanya diucapkan terima kasih.</p>",

            default => "<p>Yth. {$tujuan}</p>"
                . "<p>Dengan hormat,</p>"
                . "<p>Sehubungan dengan <strong>{$perihal}</strong> dari {$unit} Direktorat Inovasi dan Hilirisasi, Sistem Informasi dan Pemeringkatan (DITISIP) Universitas Negeri Jakarta, bersama ini kami sampaikan bahwa:</p>"
                . "<p>{$ringkasanClean}</p>"
                . "<p>Demikian {$jenisSurat} ini kami sampaikan. Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>",
        };
    }
}

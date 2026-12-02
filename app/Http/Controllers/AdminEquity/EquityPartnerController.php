<?php

namespace App\Http\Controllers\AdminEquity;

use App\Http\Controllers\Controller;
use App\Models\EquityPartner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EquityPartnerController extends Controller
{
    public function index()
    {
        $partners = EquityPartner::orderBy('order')->orderBy('id')->get();
        $countryIsoMap = EquityPartner::COUNTRY_ISO_MAP;

        return view('admin_equity.partners.index', compact('partners', 'countryIsoMap'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'negara' => 'required|string|max:100',
            'kode_iso' => 'nullable|string|max:10',
            'bendera' => 'nullable|string|max:20',
            'institusi' => 'required|string|max:255',
            'nama_mitra' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable',
        ]);

        $nextOrder = $validated['order'] ?? ((int) EquityPartner::max('order') + 1);

        EquityPartner::create([
            'user_id' => Auth::id(),
            'negara' => $validated['negara'],
            'kode_iso' => $validated['kode_iso'] ?? null,
            'bendera' => $validated['bendera'] ?? null,
            'institusi' => $validated['institusi'],
            'nama_mitra' => $validated['nama_mitra'],
            'order' => $nextOrder,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin_equity.partners.index')
            ->with('success', 'Data mitra berhasil ditambahkan!');
    }

    public function update(Request $request, EquityPartner $partner)
    {
        $validated = $request->validate([
            'negara' => 'required|string|max:100',
            'kode_iso' => 'nullable|string|max:10',
            'bendera' => 'nullable|string|max:20',
            'institusi' => 'required|string|max:255',
            'nama_mitra' => 'required|string|max:255',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable',
        ]);

        $partner->update([
            'negara' => $validated['negara'],
            'kode_iso' => $validated['kode_iso'] ?? null,
            'bendera' => $validated['bendera'] ?? null,
            'institusi' => $validated['institusi'],
            'nama_mitra' => $validated['nama_mitra'],
            'order' => $validated['order'] ?? $partner->order,
            'is_active' => $request->has('is_active'),
        ]);

        return redirect()->route('admin_equity.partners.index')
            ->with('success', 'Data mitra berhasil diperbarui!');
    }

    public function destroy(EquityPartner $partner)
    {
        $partner->delete();

        return redirect()->route('admin_equity.partners.index')
            ->with('success', 'Data mitra berhasil dihapus!');
    }

    public function clear()
    {
        EquityPartner::query()->delete();

        return redirect()->route('admin_equity.partners.index')
            ->with('success', 'Semua data mitra berhasil dihapus.');
    }

    /**
     * Parse CSV from uploaded file (in memory, never saved to server) or pasted text.
     */
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'nullable|file|mimes:csv,txt|max:5120',
            'csv_text' => 'nullable|string',
            'import_mode' => 'required|in:append,replace',
        ]);

        $rawContent = '';
        if ($request->hasFile('csv_file')) {
            $rawContent = file_get_contents($request->file('csv_file')->getRealPath()) ?: '';
        } elseif ($request->filled('csv_text')) {
            $rawContent = (string) $request->input('csv_text');
        }

        // Strip UTF-8 BOM if present
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $rawContent = trim($rawContent);

        if ($rawContent === '') {
            return redirect()->back()
                ->with('error', 'Silakan unggah file CSV atau tempel (paste) data CSV terlebih dahulu.');
        }

        $lines = preg_split("/\r\n|\n|\r/", $rawContent);
        $lines = array_values(array_filter($lines, fn ($line) => trim($line) !== ''));

        if (empty($lines)) {
            return redirect()->back()->with('error', 'Tidak ada baris data yang ditemukan.');
        }

        // Auto-detect delimiter from the first non-empty line (comma, semicolon, or tab)
        $delimiter = $this->detectDelimiter($lines[0]);

        $rows = [];
        foreach ($lines as $line) {
            $parsed = str_getcsv($line, $delimiter);
            if ($parsed && count(array_filter($parsed, fn ($v) => trim((string) $v) !== '')) > 0) {
                $rows[] = array_map(fn ($v) => trim((string) $v), $parsed);
            }
        }

        if (empty($rows)) {
            return redirect()->back()->with('error', 'Format CSV tidak valid atau kosong.');
        }

        // Detect header row & column mapping
        $firstRowLower = array_map(fn ($v) => mb_strtolower($v), $rows[0]);
        $hasHeader = $this->isHeaderRow($firstRowLower);
        $colMap = $hasHeader ? $this->buildColumnMap($firstRowLower) : null;

        if ($hasHeader) {
            array_shift($rows);
        }

        $parsedPartners = [];
        foreach ($rows as $row) {
            $item = $this->extractPartnerRow($row, $colMap);
            if ($item !== null) {
                $parsedPartners[] = $item;
            }
        }

        if (empty($parsedPartners)) {
            return redirect()->back()
                ->with('error', 'Tidak ada baris mitra yang valid. Pastikan format sesuai template (Negara, Universitas / Institusi, Nama Mitra).');
        }

        DB::transaction(function () use ($request, $parsedPartners) {
            $startOrder = 1;
            if ($request->input('import_mode') === 'replace') {
                EquityPartner::query()->delete();
            } else {
                $startOrder = (int) EquityPartner::max('order') + 1;
            }

            $userId = Auth::id();
            foreach ($parsedPartners as $idx => $item) {
                EquityPartner::create([
                    'user_id' => $userId,
                    'bendera' => $item['bendera'],
                    'negara' => $item['negara'],
                    'kode_iso' => $item['kode_iso'],
                    'institusi' => $item['institusi'],
                    'nama_mitra' => $item['nama_mitra'],
                    'order' => $startOrder + $idx,
                    'is_active' => true,
                ]);
            }
        });

        $count = count($parsedPartners);
        $modeText = $request->input('import_mode') === 'replace' ? 'mengganti seluruh data' : 'ditambahkan';

        return redirect()->route('admin_equity.partners.index')
            ->with('success', "{$count} data mitra berhasil diimpor ({$modeText}) tanpa menyimpan file di server.");
    }

    /**
     * Stream CSV template directly from memory (no file stored on server).
     */
    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ];

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Excel opens emoji/accented chars cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['No', 'Bendera', 'Negara', 'Kode ISO', 'Universitas / Institusi', 'Nama Mitra']);
            fputcsv($handle, [1, '🇲🇾', 'Malaysia', 'MY', 'International Islamic University Malaysia', 'Irwandi Jaswir']);
            fputcsv($handle, [2, '🇮🇩', 'Indonesia', 'ID', 'Universitas Indonesia', 'Chairul Hudaya, Ph.D.']);
            fputcsv($handle, [3, '🇯🇵', 'Jepang', 'JP', 'Okayama University', 'Prof. Keigo Watanabe']);
            fclose($handle);
        }, 'Mitra_EQUITY_UNJ_template.csv', $headers);
    }

    private function detectDelimiter(string $firstLine): string
    {
        $counts = [
            ',' => substr_count($firstLine, ','),
            ';' => substr_count($firstLine, ';'),
            "\t" => substr_count($firstLine, "\t"),
        ];
        arsort($counts);
        $top = array_key_first($counts);

        return ($counts[$top] ?? 0) > 0 ? $top : ',';
    }

    private function isHeaderRow(array $rowLower): bool
    {
        $joined = implode(' ', $rowLower);
        return str_contains($joined, 'negara')
            || str_contains($joined, 'nama mitra')
            || str_contains($joined, 'institusi')
            || str_contains($joined, 'universitas')
            || str_contains($joined, 'kode iso');
    }

    private function buildColumnMap(array $headerLower): array
    {
        $map = [
            'bendera' => null,
            'negara' => null,
            'kode_iso' => null,
            'institusi' => null,
            'nama_mitra' => null,
        ];

        foreach ($headerLower as $idx => $col) {
            if (str_contains($col, 'bendera') || str_contains($col, 'flag')) {
                $map['bendera'] = $idx;
            } elseif (str_contains($col, 'negara') || str_contains($col, 'country')) {
                $map['negara'] = $idx;
            } elseif (str_contains($col, 'iso')) {
                $map['kode_iso'] = $idx;
            } elseif (str_contains($col, 'universitas') || str_contains($col, 'institusi') || str_contains($col, 'institution')) {
                $map['institusi'] = $idx;
            } elseif (str_contains($col, 'mitra') || str_contains($col, 'nama') || str_contains($col, 'partner')) {
                $map['nama_mitra'] = $idx;
            }
        }

        return $map;
    }

    private function extractPartnerRow(array $row, ?array $colMap): ?array
    {
        $bendera = null;
        $negara = '';
        $kodeIso = null;
        $institusi = '';
        $namaMitra = '';

        if ($colMap && $colMap['negara'] !== null && $colMap['institusi'] !== null && $colMap['nama_mitra'] !== null) {
            $bendera = $colMap['bendera'] !== null ? ($row[$colMap['bendera']] ?? null) : null;
            $negara = $row[$colMap['negara']] ?? '';
            $kodeIso = $colMap['kode_iso'] !== null ? ($row[$colMap['kode_iso']] ?? null) : null;
            $institusi = $row[$colMap['institusi']] ?? '';
            $namaMitra = $row[$colMap['nama_mitra']] ?? '';
        } else {
            // Positional fallback based on column count
            $count = count($row);
            if ($count >= 6) {
                // No, Bendera, Negara, Kode ISO, Institusi, Nama Mitra
                $bendera = $row[1] ?? null;
                $negara = $row[2] ?? '';
                $kodeIso = $row[3] ?? null;
                $institusi = $row[4] ?? '';
                $namaMitra = $row[5] ?? '';
            } elseif ($count === 5) {
                // Bendera, Negara, Kode ISO, Institusi, Nama Mitra
                $bendera = $row[0] ?? null;
                $negara = $row[1] ?? '';
                $kodeIso = $row[2] ?? null;
                $institusi = $row[3] ?? '';
                $namaMitra = $row[4] ?? '';
            } elseif ($count === 4) {
                // Negara, Kode ISO, Institusi, Nama Mitra
                $negara = $row[0] ?? '';
                $kodeIso = $row[1] ?? null;
                $institusi = $row[2] ?? '';
                $namaMitra = $row[3] ?? '';
            } elseif ($count === 3) {
                // Negara, Institusi, Nama Mitra
                $negara = $row[0] ?? '';
                $institusi = $row[1] ?? '';
                $namaMitra = $row[2] ?? '';
            } else {
                return null;
            }
        }

        if (trim($negara) === '' || trim($institusi) === '' || trim($namaMitra) === '') {
            return null;
        }

        return [
            'bendera' => $bendera ?: null,
            'negara' => trim($negara),
            'kode_iso' => $kodeIso ?: null,
            'institusi' => trim($institusi),
            'nama_mitra' => trim($namaMitra),
        ];
    }
}

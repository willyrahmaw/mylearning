<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResourceLibraryController extends Controller
{
    public function index(Request $request): View
    {
        $subjects = Subject::orderBy('name')->get();

        $resources = [
            'mathematics' => [
                'title' => 'Pustaka Rumus Cepat Matematika',
                'description' => 'Kompilasi ringkasan formula aljabar, trigonometri dasar & lanjut, matriks, serta kalkulus diferensial dan integral.',
                'items' => [
                    ['name' => 'Persamaan Kuadrat (Rumus ABC)', 'formula' => 'x = \frac{-b \pm \sqrt{b^2 - 4ac}}{2a}', 'category' => 'Aljabar'],
                    ['name' => 'Identitas Pokok Trigonometri', 'formula' => '\sin^2(\theta) + \cos^2(\theta) = 1', 'category' => 'Trigonometri'],
                    ['name' => 'Turunan Fungsi Pangkat', 'formula' => '\frac{d}{dx}[x^n] = n x^{n-1}', 'category' => 'Kalkulus'],
                    ['name' => 'Integral Tak Tentu Dasar', 'formula' => '\int x^n \, dx = \frac{x^{n+1}}{n+1} + C, \quad n \neq -1', 'category' => 'Kalkulus'],
                    ['name' => 'Determinan Matriks 2x2', 'formula' => '\det\begin{pmatrix} a & b \\ c & d \end{pmatrix} = ad - bc', 'category' => 'Matriks'],
                    ['name' => 'Jumlah Deret Aritmetika', 'formula' => 'S_n = \frac{n}{2}(2a + (n-1)b)', 'category' => 'Deret'],
                ],
            ],
            'physics' => [
                'title' => 'Pustaka Formula & Satuan SI Fisika',
                'description' => 'Daftar rumus mekanika gerak, hukum gaya Newton, energi kinetik & potensial, serta gelombang dan listrik.',
                'items' => [
                    ['name' => 'Hukum II Newton', 'formula' => '\Sigma \vec{F} = m \cdot \vec{a}', 'category' => 'Dinamika Gerak'],
                    ['name' => 'Energi Kinetik Benda', 'formula' => 'E_k = \frac{1}{2}mv^2 \quad [\text{Joule}]', 'category' => 'Usaha & Energi'],
                    ['name' => 'Gerak Lurus Berubah Beraturan (GLBB)', 'formula' => 'v_t^2 = v_0^2 + 2as', 'category' => 'Kinematika'],
                    ['name' => 'Hukum Kekekalan Energi Mekanik', 'formula' => 'E_{m1} = E_{m2} \implies E_{p1} + E_{k1} = E_{p2} + E_{k2}', 'category' => 'Usaha & Energi'],
                    ['name' => 'Hukum Ohm Arus Listrik', 'formula' => 'V = I \cdot R \quad [\text{Volt}]', 'category' => 'Elektromagnetik'],
                    ['name' => 'Persamaan Cepat Rambat Gelombang', 'formula' => 'v = \lambda \cdot f', 'category' => 'Gelombang'],
                ],
            ],
            'chemistry' => [
                'title' => 'Pustaka Reaksi & Stoikiometri Kimia',
                'description' => 'Konsep mol stoikiometri, molaritas larutan, tetapan gas ideal, dan penyetaraan reaksi redoks.',
                'items' => [
                    ['name' => 'Konsep Mol & Bilangan Avogadro', 'formula' => 'n = \frac{\text{massa}}{M_r} = \frac{N}{6{,}022 \times 10^{23}}', 'category' => 'Stoikiometri'],
                    ['name' => 'Persamaan Gas Ideal', 'formula' => 'P \cdot V = n \cdot R \cdot T', 'category' => 'Kimia Fisika'],
                    ['name' => 'Molaritas Larutan', 'formula' => 'M = \frac{n}{V_{\text{larutan}} \, (\text{Liter})}', 'category' => 'Larutan'],
                    ['name' => 'Derajat Keasaman (pH)', 'formula' => '\text{pH} = -\log[\text{H}^+]', 'category' => 'Asam Basa'],
                    ['name' => 'Reaksi Fotosintesis', 'formula' => '6\text{CO}_2 + 6\text{H}_2\text{O} \xrightarrow{\text{cahaya}} \text{C}_6\text{H}_{12}\text{O}_6 + 6\text{O}_2', 'category' => 'Persamaan Reaksi'],
                ],
            ],
            'javanese' => [
                'title' => 'Panduan Aksara Jawa & Unggah-Ungguh Basa',
                'description' => 'Tabel Unicode aksara Jawa Carakan (20 aksara nglegena), Sandhangan swara & panyigeg, serta tingkatan tata krama.',
                'items' => [
                    ['name' => 'Carakan / Pasangan 1 (Ha-Na-Ca-Ra-Ka)', 'text' => 'ꦲ ꦤ ꦕ ꦫ ꦏ', 'latin' => 'Ha, Na, Ca, Ra, Ka', 'category' => 'Aksara Nglegena'],
                    ['name' => 'Carakan / Pasangan 2 (Da-Ta-Sa-Wa-La)', 'text' => 'ꦢ ꦠ ꦱ ꦮ ꦭ', 'latin' => 'Da, Ta, Sa, Wa, La', 'category' => 'Aksara Nglegena'],
                    ['name' => 'Carakan / Pasangan 3 (Pa-Dha-Ja-Ya-Nya)', 'text' => 'ꦥ ꦝ ꦗ ꦪ ꦚ', 'latin' => 'Pa, Dha, Ja, Ya, Nya', 'category' => 'Aksara Nglegena'],
                    ['name' => 'Carakan / Pasangan 4 (Ma-Ga-Ba-Tha-Nga)', 'text' => 'ꦩ ꦒ ꦧ ꦛ ꦔ', 'latin' => 'Ma, Ga, Ba, Tha, Nga', 'category' => 'Aksara Nglegena'],
                    ['name' => 'Sandhangan Swara (Wulu, Suku, Pepet, Taling, Tarung)', 'text' => 'ꦶ (i), ꦸ (u), ꦼ (e), ꦺ (é), ꦴ (o)', 'latin' => 'Wulu [i], Suku [u], Pepet [e], Taling [é], Taling-Tarung [o]', 'category' => 'Sandhangan'],
                    ['name' => 'Tingkatan Basa (Ngoko - Krama Madya - Krama Inggil)', 'text' => 'Mangan ➔ Nedha ➔ Dhahar', 'latin' => 'Contoh kosa kata makan berdasarkan tingkat kehalusan', 'category' => 'Unggah-Ungguh'],
                ],
            ],
        ];

        return view('student.resources.index', compact('resources', 'subjects'));
    }
}


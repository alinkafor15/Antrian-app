<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Antrian PTSP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-200 min-h-screen p-8 font-sans flex flex-col">

    <header class="bg-emerald-900 text-white p-6 rounded-xl shadow-lg flex justify-between items-center mb-6">
        <div>
            <h1 class="text-4xl font-extrabold uppercase tracking-widest text-yellow-400">Layanan PTSP</h1>
            <p class="text-xl text-emerald-100 mt-1">Silakan menunggu nomor Anda dipanggil</p>
        </div>
        <div class="text-right text-emerald-100">
            <h2 class="text-3xl font-bold" id="jam-digital">00:00:00</h2>
            <p class="text-lg" id="tanggal-hari-ini"></p>
        </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 flex-grow mb-6">

        <div
            class="bg-white rounded-xl shadow-xl flex flex-col items-center justify-center border-t-8 border-emerald-700 p-8 relative">
            <h2 class="text-3xl font-bold text-gray-500 mb-4 uppercase tracking-widest">Bagian A</h2>
            <div class="text-[6.73rem] leading-none font-black text-emerald-900 drop-shadow-md transition-all duration-300"
                id="layar-A">
                ---
            </div>
        </div>

        <div
            class="bg-white rounded-xl shadow-xl flex flex-col items-center justify-center border-t-8 border-blue-700 p-8 relative">
            <h2 class="text-3xl font-bold text-gray-500 mb-4 uppercase tracking-widest">Bagian B</h2>
            <div class="text-[6.73rem] leading-none font-black text-blue-900 drop-shadow-md transition-all duration-300"
                id="layar-B">
                ---
            </div>
        </div>

        <div
            class="bg-white rounded-xl shadow-xl flex flex-col items-center justify-center border-t-8 border-purple-700 p-8 relative">
            <h2 class="text-3xl font-bold text-gray-500 mb-4 uppercase tracking-widest">Bagian C</h2>
            <div class="text-[6.73rem] leading-none font-black text-purple-900 drop-shadow-md transition-all duration-300"
                id="layar-C">
                ---
            </div>
        </div>

    </div>

    <div class="bg-white rounded-xl shadow-lg p-6 border-l-8 border-red-600">
        <h3 class="text-xl font-bold text-gray-700 mb-3 uppercase tracking-wider">Antrian Dilewati / Panggilan Ulang
        </h3>
        <div id="kotak-skip-global" class="flex flex-wrap gap-4">
        </div>
    </div>

    <script>
        // State untuk melacak ID terakhir agar suara tidak diulang-ulang setiap AJAX me-refresh
        let lastId = {
            A: null,
            B: null,
            C: null
        };
        let suaraPerempuan = null;

        function formatNomor(num) {
            return num.toString().padStart(3, '0');
        }

        // Persiapan Suara Google TTS
        function siapkanSuara() {
            let voices = window.speechSynthesis.getVoices();
            suaraPerempuan = voices.find(voice =>
                voice.lang === 'id-ID' && (voice.name.includes('Google') || voice.name.includes('Gadis') || voice.name
                    .includes('Female'))
            );
            if (!suaraPerempuan) {
                suaraPerempuan = voices.find(voice => voice.lang.includes('id'));
            }
        }

        if (speechSynthesis.onvoiceschanged !== undefined) {
            speechSynthesis.onvoiceschanged = siapkanSuara;
        } else {
            siapkanSuara();
        }

        // Fungsi Membunyikan Suara
        function ucapkanPanggilan(bagian, nomor) {
            // Gunakan ejaan untuk A, B, C agar diucapkan huruf tunggalnya
            let teks = `Nomor antrian, ${bagian}. ${nomor}. silakan menuju ke PTSP bagian, ${bagian}.`;
            let suara = new SpeechSynthesisUtterance(teks);

            suara.lang = 'id-ID';
            if (suaraPerempuan) suara.voice = suaraPerempuan;

            suara.rate = 0.85;
            suara.pitch = 1.2;

            // Browser otomatis memasukkan antrean suara jika ada beberapa panggilan bersamaan
            window.speechSynthesis.speak(suara);
        }

        // Fungsi AJAX Polling (Berjalan terus-menerus)
        function tarikDataMonitor() {
            fetch('/api/monitor-data')
                .then(response => response.json())
                .then(data => {

                    // Loop untuk ke-3 bagian
                    ['A', 'B', 'C'].forEach(bagian => {
                        const elemenLayar = document.getElementById('layar-' + bagian);
                        const dataBagian = data.aktif[bagian];

                        if (dataBagian) {
                            elemenLayar.innerText = bagian + '-' + formatNomor(dataBagian.nomor_antrian);

                            // Jika ini adalah ID baru yang belum pernah diucapkan
                            if (lastId[bagian] !== dataBagian.id) {
                                // Bunyikan suara
                                ucapkanPanggilan(bagian, dataBagian.nomor_antrian);
                                // Efek kedip sementara pada angka
                                elemenLayar.classList.add('opacity-0');
                                setTimeout(() => elemenLayar.classList.remove('opacity-0'), 200);

                                // Simpan ID agar tidak berbunyi lagi di siklus AJAX berikutnya
                                lastId[bagian] = dataBagian.id;
                            }
                        } else {
                            elemenLayar.innerText = "---";
                            lastId[bagian] = null;
                        }
                    });

                    // Render kotak skip global
                    const kotakSkip = document.getElementById('kotak-skip-global');
                    kotakSkip.innerHTML = '';

                    if (data.dilewati.length === 0) {
                        kotakSkip.innerHTML =
                            '<span class="text-gray-400 italic">Belum ada antrian yang dilewati hari ini.</span>';
                    } else {
                        data.dilewati.forEach(item => {
                            const badge = document.createElement('div');
                            // Warna berbeda menyesuaikan bagiannya
                            let warnaBorder = item.bagian === 'A' ? 'border-emerald-600' : (item.bagian ===
                                'B' ? 'border-blue-600' : 'border-purple-600');

                            badge.className =
                                `border-2 ${warnaBorder} bg-white text-gray-800 px-5 py-2 rounded-lg font-bold text-lg shadow-sm`;
                            badge.innerText = item.bagian + "-" + formatNomor(item.nomor_antrian);
                            kotakSkip.appendChild(badge);
                        });
                    }
                })
                .catch(error => console.error('Error fetching data:', error));
        }

        // Jam Digital Real-time
        // Jam Digital Real-time (Paksa ke WITA)
        setInterval(() => {
            const now = new Date();
            document.getElementById('jam-digital').innerText = now.toLocaleTimeString('id-ID', {
                timeZone: 'Asia/Makassar'
            });
        }, 1000);

        // Set Tanggal
        const opsiTanggal = {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        };
        document.getElementById('tanggal-hari-ini').innerText = new Date().toLocaleDateString('id-ID', opsiTanggal);

        // Tarik data pertama kali, lalu ulangi setiap 3 detik (3000ms)
        tarikDataMonitor();
        setInterval(tarikDataMonitor, 3000);

        // Workaround Autoplay Policy: Browser biasanya memblokir suara otomatis sebelum user berinteraksi dengan halaman.
        // Klik di mana saja pada layar monitor untuk mengaktifkan izin suara.
        document.body.addEventListener('click', () => {
            if ('speechSynthesis' in window) {
                // Memainkan suara kosong untuk membuka kunci audio browser
                let dummy = new SpeechSynthesisUtterance("");
                window.speechSynthesis.speak(dummy);
            }
        }, {
            once: true
        });
    </script>
</body>

</html>

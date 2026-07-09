<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Staf - Bagian {{ $bagian }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen p-8 font-sans">

    <header class="bg-emerald-900 text-white p-5 rounded-lg shadow-md flex justify-between items-center mb-8">
        <div>
            <h1 class="text-2xl font-bold uppercase tracking-wider">Dashboard PTSP</h1>
            <p class="text-emerald-300">Loket Bagian: <span class="font-bold text-xl">{{ $bagian }}</span></p>
        </div>
        <div class="text-right flex flex-col items-end gap-2">
            <p class="text-sm text-emerald-200">Tanggal: <span id="tanggal-hari-ini"></span></p>
            <button onclick="tambahAntrian()"
                class="bg-yellow-500 text-emerald-900 px-4 py-2 rounded-md font-bold hover:bg-yellow-400 transition shadow-lg border-2 border-yellow-600 active:scale-95">
                + Tambah Tiket Pengunjung
            </button>
        </div>
    </header>

    <div
        class="bg-white rounded-xl shadow-xl flex flex-col md:flex-row h-[500px] border-t-8 border-emerald-800 overflow-hidden">

        <div
            class="w-full md:w-1/2 flex flex-col border-r border-gray-200 p-8 justify-center gap-6 bg-gray-50 relative">

            <div
                class="absolute top-4 left-4 bg-yellow-100 border border-yellow-400 text-yellow-800 px-3 py-1 rounded-full font-bold text-sm shadow-sm">
                Sisa Menunggu: <span id="jumlah-menunggu">0</span> orang
            </div>

            <h3 class="text-xl font-bold text-emerald-900 text-center mb-4 mt-6">Kontrol Pemanggilan</h3>

            <button id="btn-next" onclick="panggilSelanjutnya()"
                class="bg-emerald-600 text-white py-5 rounded-lg text-xl font-bold hover:bg-emerald-500 shadow-md transition active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                Panggil Nomor Selanjutnya
            </button>

            <button id="btn-skip" onclick="lewatiAntrian()"
                class="bg-red-600 text-white py-4 rounded-lg text-lg font-bold hover:bg-red-500 shadow-md transition active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                Lewati (Skip) Nomor Ini
            </button>
        </div>

        <div class="w-full md:w-1/2 flex flex-col bg-white">
            <div class="h-1/2 p-6 flex flex-col items-center justify-center border-b border-gray-200 relative">
                <h2 class="text-xl font-bold text-gray-400 mb-2 uppercase tracking-widest">Sedang Dipanggil</h2>
                <div class="text-[8rem] leading-none font-black text-emerald-900" id="layar-nomor">
                    ---
                </div>
            </div>

            <div class="h-1/2 p-6 overflow-y-auto bg-gray-50">
                <h3 class="text-md font-semibold text-emerald-900 mb-3 border-b pb-2">Daftar Dilewati (Klik untuk
                    panggil ulang)</h3>
                <div id="kotak-skip" class="flex flex-wrap gap-3">
                </div>
            </div>
        </div>
    </div>

    <script>
        const bagian = "{{ $bagian }}";
        let antrianAktifId = null;

        function formatNomor(num) {
            return num.toString().padStart(3, '0');
        }

        const fetchOptions = {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        };

        function loadData() {
            fetch('/api/monitor-data')
                .then(response => response.json())
                .then(data => {
                    // 1. Update Layar Nomor Aktif
                    if (data.aktif[bagian]) {
                        antrianAktifId = data.aktif[bagian].id;
                        document.getElementById('layar-nomor').innerText = bagian + '-' + formatNomor(data.aktif[bagian]
                            .nomor_antrian);
                        document.getElementById('btn-skip').disabled = false;
                    } else {
                        antrianAktifId = null;
                        document.getElementById('layar-nomor').innerText = "---";
                        document.getElementById('btn-skip').disabled = true;
                    }

                    // 2. Update Jumlah Menunggu & Kunci/Buka Tombol Selanjutnya
                    const sisaMenunggu = data.menunggu[bagian] || 0;
                    document.getElementById('jumlah-menunggu').innerText = sisaMenunggu;

                    const btnNext = document.getElementById('btn-next');
                    if (sisaMenunggu > 0) {
                        btnNext.disabled = false;
                    } else {
                        btnNext.disabled = true;
                    }

                    // 3. Update Daftar Terlewat
                    const kotakSkip = document.getElementById('kotak-skip');
                    kotakSkip.innerHTML = '';
                    const antrianDilewati = data.dilewati.filter(item => item.bagian === bagian);

                    antrianDilewati.forEach(item => {
                        const btn = document.createElement('button');
                        btn.className =
                            "border-2 border-emerald-800 text-emerald-900 px-4 py-2 rounded-lg font-bold hover:bg-emerald-800 hover:text-white transition";
                        btn.innerText = bagian + "-" + formatNomor(item.nomor_antrian);
                        btn.onclick = () => panggilUlang(item.id);
                        kotakSkip.appendChild(btn);
                    });
                });
        }

        // Fungsi Tambah Antrian Baru (Menunggu)
        function tambahAntrian() {
            fetch(`/api/tambah/${bagian}`, fetchOptions)
                .then(response => response.json())
                .then(data => {
                    loadData(); // Segarkan jumlah sisa menunggu
                })
                .catch(error => console.error('Error:', error));
        }

        function panggilSelanjutnya() {
            fetch(`/api/panggil/${bagian}`, fetchOptions)
                .then(response => response.json())
                .then(data => {
                    loadData();
                })
                .catch(error => console.error('Error:', error));
        }

        function lewatiAntrian() {
            if (!antrianAktifId) return;
            fetch(`/api/lewati/${antrianAktifId}`, fetchOptions)
                .then(response => response.json())
                .then(data => {
                    loadData();
                })
                .catch(error => console.error('Error:', error));
        }

        function panggilUlang(id) {
            fetch(`/api/panggil-ulang/${id}`, fetchOptions)
                .then(response => response.json())
                .then(data => {
                    loadData();
                })
                .catch(error => console.error('Error:', error));
        }

        const opsiTanggal = {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        };
        document.getElementById('tanggal-hari-ini').innerText = new Date().toLocaleDateString('id-ID', opsiTanggal);

        loadData();
    </script>
</body>

</html>

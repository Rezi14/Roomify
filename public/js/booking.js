document.addEventListener("DOMContentLoaded", function () {
    function hitungTotal() {
        const hargaPerMalamEl = document.getElementById("hargaPerMalam");
        if (!hargaPerMalamEl) return;

        const hargaPerMalam = parseFloat(hargaPerMalamEl.value) || 0;
        const checkInVal = document.querySelector('[name="check_in_date"]')?.value;
        const checkOutVal = document.querySelector('[name="check_out_date"]')?.value;

        let total = 0;

        // Hitung lama menginap
        if (checkInVal && checkOutVal) {
            const masuk = new Date(checkInVal);
            const keluar = new Date(checkOutVal);
            const selisih = Math.round((keluar - masuk) / (1000 * 60 * 60 * 24));

            if (selisih > 0) {
                total += selisih * hargaPerMalam;
            }
        }

        // Tambah fasilitas x qty
        document
            .querySelectorAll('input[name="fasilitas_ids[]"]:checked')
            .forEach((cb) => {
                const biayaEl = document.querySelector(`.hargaFasilitas[data-id="${cb.value}"]`);
                const qtyEl = document.querySelector(`.qtyFasilitas[data-id="${cb.value}"]`);
                const biaya = biayaEl ? parseFloat(biayaEl.value) || 0 : 0;
                const qty = qtyEl ? Math.max(1, parseInt(qtyEl.value, 10) || 1) : 1;

                total += biaya * qty;
            });

        const totalEl = document.getElementById("totalHarga");
        if (totalEl) {
            totalEl.innerText = "Rp " + total.toLocaleString("id-ID");
        }
    }

    document.querySelectorAll("input").forEach((el) => {
        el.addEventListener("change", hitungTotal);
        el.addEventListener("input", hitungTotal);
    });

    hitungTotal();
});

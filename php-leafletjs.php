<?php
// php-leafletjs.php

error_reporting(E_ALL);
ini_set('display_errors', 1);

// DB
$DB = new mysqli('localhost', 'root', '', 'latihan');
if ($DB->connect_error) exit('DB error');

// AJAX endpoint: update / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'];

    if ($action === 'update') {
        $id = intval($_POST['id']);
        $k = trim($_POST['kecamatan']);
        $lng = floatval($_POST['longitude']);
        $lat = floatval($_POST['latitude']);
        $luas = floatval($_POST['luas']);
        $pop = intval($_POST['jumlah_penduduk']);

        $stmt = $DB->prepare("UPDATE penduduk SET kecamatan=?, longitude=?, latitude=?, luas=?, jumlah_penduduk=? WHERE id=?");
        $stmt->bind_param('sdddii', $k, $lng, $lat, $luas, $pop, $id);
        $ok = $stmt->execute();
        $stmt->close();
        echo json_encode(['ok' => (bool)$ok]);
        exit;
    }

    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $DB->prepare("DELETE FROM penduduk WHERE id=?");
        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();
        echo json_encode(['ok' => (bool)$ok]);
        exit;
    }

    echo json_encode(['ok' => false, 'msg' => 'unknown action']);
    exit;
}

// GET: tampilkan halaman
$res = $DB->query("SELECT id,kecamatan,luas,jumlah_penduduk,longitude,latitude FROM penduduk");
$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
$DB->close();
?>

<!doctype html>

<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Peta Penduduk — Pink</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        :root {
            --pink: #ff6fa3;
            --muted: #f9f2f5
        }

        body {
            font-family: Inter, Arial;
            margin: 12px;
            background: linear-gradient(180deg, #fff #fff);
            color: #333
        }

        h1 {
            color: var(--pink);
            text-align: center;
            margin: 6px 0 12px
        }

        #wrap {
            max-width: 1100px;
            margin: 0 auto
        }

        #map {
            height: 480px;
            border-radius: 10px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, .08);
            margin-bottom: 12px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .04)
        }

        th,
        td {
            padding: 8px 10px;
            text-align: center;
            font-size: 14px
        }

        thead th {
            background: linear-gradient(90deg, rgba(255, 111, 156, 0.12), rgba(255, 111, 156, 0.04));
            color: var(--pink)
        }

        tbody tr:nth-child(odd) {
            background: var(--muted)
        }

        .btn {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 13px;
            text-decoration: none;
            cursor: pointer
        }

        .btn-edit {
            background: #fff;
            border: 1px solid var(--pink);
            color: var(--pink)
        }

        .btn-del {
            background: var(--pink);
            color: #fff;
            border: 0
        }

        /* modal */
        .modal {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, .35)
        }

        .card {
            background: #fff;
            padding: 16px;
            border-radius: 10px;
            min-width: 320px;
            max-width: 520px
        }

        .row {
            display: flex;
            gap: 8px
        }

        label {
            font-size: 13px;
            color: #444
        }

        input[type=text],
        input[type=number] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 6px
        }

        .actions {
            text-align: right;
            margin-top: 8px
        }

        .small {
            font-size: 12px;
            color: #666
        }

        @media(max-width:600px) {
            #map {
                height: 320px
            }
        }
    </style>
</head>

<body>
    <div id="wrap">
        <h1>Sebaran & Kepadatan Penduduk</h1>
        <div id="map"></div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kecamatan</th>
                    <th>Luas</th>
                    <th>Jumlah</th>
                    <th>Kepadatan</th>
                    <th colspan="2">Aksi</th>
                </tr>
            </thead>
            <tbody id="table-body">
                <?php foreach ($rows as $r):
                    $kepadatan = $r['luas'] ? $r['jumlah_penduduk'] / $r['luas'] : 0;
                ?>
                    <tr data-id="<?= $r['id'] ?>">
                        <td><?= $r['id'] ?></td>
                        <td><?= htmlspecialchars($r['kecamatan']) ?></td>
                        <td><?= number_format($r['luas'], 2) ?></td>
                        <td><?= number_format($r['jumlah_penduduk']) ?></td>
                        <td><?= number_format($kepadatan, 2) ?></td>
                        <td><button class="btn btn-edit" onclick="openEdit(<?= $r['id'] ?>)">Edit</button></td>
                        <td><button class="btn btn-del" onclick="delItem(<?= $r['id'] ?>)">Hapus</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- modal edit -->

    <div id="modal" class="modal" onclick="if(event.target==this)closeModal()">
        <div class="card">
            <h3 style="margin:0 0 8px;color:var(--pink)">Edit Data</h3>
            <form id="form-edit">
                <input type="hidden" name="id" id="f-id">
                <label>Kecamatan <input type="text" name="kecamatan" id="f-kecamatan" required></label>
                <div class="row">
                    <label style="flex:1">Longitude <input type="text" name="longitude" id="f-long" required></label>
                    <label style="flex:1">Latitude <input type="text" name="latitude" id="f-lat" required></label>
                </div>
                <div class="row">
                    <label style="flex:1">Luas <input type="number" step="0.01" name="luas" id="f-luas" required></label>
                    <label style="flex:1">Jumlah <input type="number" name="jumlah_penduduk" id="f-pop" required></label>
                </div>
                <div class="actions">
                    <button type="button" class="btn" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn btn-edit">Simpan</button>
                </div>
                <div class="small" id="msg" style="margin-top:6px"></div>
            </form>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        const rows = <?= json_encode($rows) ?>;
        const map = L.map('map').setView(rows.length ? [rows[0].latitude, rows[0].longitude] : [-7.76, 110.25], 11);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OSM'
        }).addTo(map);

        // add markers
        rows.forEach(r => {
            const kep = r.luas ? (r.jumlah_penduduk / r.luas).toFixed(2) : '0.00';
            const m = L.marker([r.latitude, r.longitude]).addTo(map);
            const html = `<b>${escapeHtml(r.kecamatan)}</b><br/>Luas: ${r.luas} km²<br/>Pop: ${r.jumlah_penduduk}<br/>Kepadatan: ${kep}<br/>
    <button onclick="openEdit(${r.id})" class="btn btn-edit" style="margin-top:6px">Edit</button>
    <button onclick="delItem(${r.id})" class="btn btn-del" style="margin-left:6px">Hapus</button>`;
            m.bindPopup(html);
        });

        // helpers
        function escapeHtml(s) {
            return String(s).replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": "&#39;"
            } [c]));
        }

        // modal logic
        const modal = document.getElementById('modal');
        const form = document.getElementById('form-edit');
        const msg = document.getElementById('msg');

        function openEdit(id) {
            const r = rows.find(x => x.id == id);
            if (!r) return alert('Data tidak ditemukan');
            document.getElementById('f-id').value = r.id;
            document.getElementById('f-kecamatan').value = r.kecamatan;
            document.getElementById('f-long').value = r.longitude;
            document.getElementById('f-lat').value = r.latitude;
            document.getElementById('f-luas').value = r.luas;
            document.getElementById('f-pop').value = r.jumlah_penduduk;
            msg.textContent = '';
            modal.style.display = 'flex';
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        // delete
        function delItem(id) {
            if (!confirm('Hapus data ini?')) return;
            const fd = new FormData();
            fd.append('action', 'delete');
            fd.append('id', id);
            fetch('', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.json()).then(j => {
                    if (j.ok) location.reload();
                    else alert('Gagal hapus');
                }).catch(() => alert('Error'));
        }

        // submit update
        form.addEventListener('submit', e => {
            e.preventDefault();
            msg.textContent = 'Menyimpan...';
            const fd = new FormData(form);
            fd.append('action', 'update');
            fetch('', {
                    method: 'POST',
                    body: fd
                })
                .then(r => r.json()).then(j => {
                    if (j.ok) location.reload();
                    else msg.textContent = 'Gagal simpan';
                }).catch(() => msg.textContent = 'Error jaringan');
        });
    </script>

</body>

</html>
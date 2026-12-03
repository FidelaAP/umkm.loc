<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

function positive_id(mixed $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        json_response(['error' => 'ID tidak valid.'], 422);
    }
    return $id;
}

function required_text(array $input, string $key, int $maxLength, string $label): string
{
    $value = trim((string) ($input[$key] ?? ''));
    if ($value === '' || mb_strlen($value) > $maxLength) {
        json_response(['error' => "{$label} wajib diisi dan maksimal {$maxLength} karakter."], 422);
    }
    return $value;
}

function optional_text(array $input, string $key, int $maxLength, string $label): ?string
{
    $value = trim((string) ($input[$key] ?? ''));
    if (mb_strlen($value) > $maxLength) {
        json_response(['error' => "{$label} maksimal {$maxLength} karakter."], 422);
    }
    return $value === '' ? null : $value;
}

function coordinate(array $input, string $key, float $minimum, float $maximum, string $label): float
{
    $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_FLOAT);
    if ($value === false || $value < $minimum || $value > $maximum) {
        json_response(['error' => "{$label} berada di luar rentang yang valid."], 422);
    }
    return (float) $value;
}

function select_options(string $table, string $idColumn, string $labelColumn): array
{
    if ($table === 'kategori') {
        return db()->query(
            'SELECT MIN(id_kategori) AS id, nama_kategori AS label
             FROM kategori GROUP BY nama_kategori ORDER BY nama_kategori'
        )->fetchAll();
    }
    return db()->query("SELECT {$idColumn} AS id, {$labelColumn} AS label FROM {$table} ORDER BY {$labelColumn}")->fetchAll();
}

function business_query(string $search, string $category, ?array $location = null): array
{
    $sql = 'SELECT u.id_umkm, u.nama_usaha, u.alamat, u.deskripsi, u.id_kategori, u.id_pemilik,
                   k.nama_kategori, p.nama_lengkap AS nama_pemilik, p.kontak,
                   u.rentang_harga, u.jam_buka, u.status_verifikasi,
                   ST_Longitude(u.titik_koordinat) AS longitude,
                   ST_Latitude(u.titik_koordinat) AS latitude,
                   u.created_at
            FROM umkm_lokasi u
            INNER JOIN kategori k ON k.id_kategori = u.id_kategori
            INNER JOIN pemilik p ON p.id_pemilik = u.id_pemilik
            WHERE 1 = 1';
    $parameters = [];
    if ($search !== '') {
        $sql .= ' AND (u.nama_usaha LIKE :name_search OR k.nama_kategori LIKE :category_search OR p.nama_lengkap LIKE :owner_search)';
        $pattern = '%' . $search . '%';
        $parameters['name_search'] = $pattern;
        $parameters['category_search'] = $pattern;
        $parameters['owner_search'] = $pattern;
    }
    if ($category !== '') {
        $sql .= ' AND u.id_kategori = :category_id';
        $parameters['category_id'] = positive_id($category);
    }
    if ($location !== null) {
        $sql = str_replace(
            'u.created_at',
            "ST_Distance_Sphere(u.titik_koordinat, ST_GeomFromText(:user_point, 4326, 'axis-order=long-lat')) AS distance_meters, u.created_at",
            $sql
        );
        $parameters['user_point'] = sprintf('POINT(%.8F %.8F)', $location['longitude'], $location['latitude']);
        $sql .= ' ORDER BY distance_meters ASC, u.id_umkm DESC';
    } else {
        $sql .= ' ORDER BY u.created_at DESC, u.id_umkm DESC';
    }
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchAll();
}

$action = (string) ($_GET['action'] ?? '');

try {
    if ($action === 'categories') {
        json_response(select_options('kategori', 'id_kategori', 'nama_kategori'));
    }

    if ($action === 'businesses') {
        $search = trim((string) ($_GET['search'] ?? ''));
        if (mb_strlen($search) > 100) {
            json_response(['error' => 'Kata pencarian maksimal 100 karakter.'], 422);
        }
        json_response(business_query($search, trim((string) ($_GET['category'] ?? ''))));
    }

    if ($action === 'nearest') {
        $latitude = coordinate($_GET, 'latitude', -90, 90, 'Latitude');
        $longitude = coordinate($_GET, 'longitude', -180, 180, 'Longitude');
        $search = trim((string) ($_GET['search'] ?? ''));
        if (mb_strlen($search) > 100) {
            json_response(['error' => 'Kata pencarian maksimal 100 karakter.'], 422);
        }
        json_response(business_query(
            $search,
            trim((string) ($_GET['category'] ?? '')),
            ['latitude' => $latitude, 'longitude' => $longitude]
        ));
    }

    if ($action === 'dashboard') {
        require_admin();
        $pdo = db();
        $stats = [
            'businesses' => (int) $pdo->query('SELECT COUNT(*) FROM umkm_lokasi')->fetchColumn(),
            'verified' => (int) $pdo->query("SELECT COUNT(*) FROM umkm_lokasi WHERE status_verifikasi = 'Terverifikasi'")->fetchColumn(),
            'pending' => (int) $pdo->query("SELECT COUNT(*) FROM umkm_lokasi WHERE status_verifikasi = 'Menunggu'")->fetchColumn(),
            'categories' => (int) $pdo->query('SELECT COUNT(DISTINCT nama_kategori) FROM kategori')->fetchColumn(),
            'owners' => (int) $pdo->query('SELECT COUNT(*) FROM pemilik')->fetchColumn(),
        ];
        $categoryStats = $pdo->query(
            'SELECT MIN(k.id_kategori) AS id_kategori, k.nama_kategori, COUNT(DISTINCT u.id_umkm) AS total
             FROM kategori k LEFT JOIN umkm_lokasi u ON u.id_kategori = k.id_kategori
             GROUP BY k.nama_kategori ORDER BY total DESC, k.nama_kategori'
        )->fetchAll();
        $latest = business_query('', '');
        json_response([
            'stats' => $stats,
            'categories' => $categoryStats,
            'recent' => array_slice($latest, 0, 5),
            'businesses' => $latest,
            'owners' => $pdo->query('SELECT id_pemilik, nama_lengkap, kontak FROM pemilik ORDER BY nama_lengkap')->fetchAll(),
        ]);
    }

    if ($action === 'submit_business') {
        require_csrf();
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            json_response(['error' => 'Format data tidak valid.'], 400);
        }
        $name = required_text($input, 'nama_usaha', 120, 'Nama usaha');
        $categoryId = positive_id($input['id_kategori'] ?? null);
        $ownerName = required_text($input, 'nama_lengkap', 100, 'Nama pemilik');
        $contact = required_text($input, 'kontak', 30, 'Nomor WhatsApp');
        if (mb_strlen($contact) < 8) {
            json_response(['error' => 'Nomor WhatsApp harus berisi minimal 8 karakter.'], 422);
        }
        $price = required_text($input, 'rentang_harga', 50, 'Rentang harga');
        $hours = required_text($input, 'jam_buka', 50, 'Jam buka');
        $longitude = coordinate($input, 'longitude', 106.0, 106.2, 'Longitude');
        $latitude = coordinate($input, 'latitude', -2.2, -2.0, 'Latitude');
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $owner = $pdo->prepare('INSERT INTO pemilik (nama_lengkap, kontak) VALUES (:name, :contact)');
            $owner->execute(['name' => $ownerName, 'contact' => $contact]);
            $point = sprintf('POINT(%.8F %.8F)', $longitude, $latitude);
            $business = $pdo->prepare(
                "INSERT INTO umkm_lokasi (id_kategori, id_pemilik, nama_usaha, rentang_harga, jam_buka, status_verifikasi, titik_koordinat)
                 VALUES (:category, :owner, :name, :price, :hours, 'Menunggu', ST_GeomFromText(:point, 4326, 'axis-order=long-lat'))"
            );
            $business->execute([
                'category' => $categoryId,
                'owner' => (int) $pdo->lastInsertId(),
                'name' => $name,
                'price' => $price,
                'hours' => $hours,
                'point' => $point,
            ]);
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
        json_response(['message' => 'Pengajuan berhasil dikirim dan sedang menunggu verifikasi admin.'], 201);
    }

    if (str_starts_with($action, 'save_') || str_starts_with($action, 'delete_') || $action === 'verify_business') {
        require_admin();
        require_csrf();
        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            json_response(['error' => 'Format data tidak valid.'], 400);
        }
        $pdo = db();

        if ($action === 'save_category') {
            $id = !empty($input['id']) ? positive_id($input['id']) : null;
            $name = required_text($input, 'nama_kategori', 60, 'Nama kategori');
            if ($id) {
                $statement = $pdo->prepare('UPDATE kategori SET nama_kategori = :name WHERE id_kategori = :id');
                $statement->execute(['name' => $name, 'id' => $id]);
            } else {
                $statement = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (:name)');
                $statement->execute(['name' => $name]);
            }
            json_response(['message' => 'Kategori berhasil disimpan.']);
        }

        if ($action === 'delete_category') {
            $statement = $pdo->prepare('DELETE FROM kategori WHERE id_kategori = :id');
            $statement->execute(['id' => positive_id($input['id'] ?? null)]);
            json_response(['message' => 'Kategori berhasil dihapus.']);
        }

        if ($action === 'save_owner') {
            $id = !empty($input['id']) ? positive_id($input['id']) : null;
            $name = required_text($input, 'nama_lengkap', 100, 'Nama pemilik');
            $contact = optional_text($input, 'kontak', 30, 'Kontak');
            if ($contact !== null && mb_strlen($contact) < 6) {
                json_response(['error' => 'Kontak harus berisi minimal 6 karakter.'], 422);
            }
            if ($id) {
                $statement = $pdo->prepare('UPDATE pemilik SET nama_lengkap = :name, kontak = :contact WHERE id_pemilik = :id');
                $statement->execute(['name' => $name, 'contact' => $contact, 'id' => $id]);
            } else {
                $statement = $pdo->prepare('INSERT INTO pemilik (nama_lengkap, kontak) VALUES (:name, :contact)');
                $statement->execute(['name' => $name, 'contact' => $contact]);
            }
            json_response(['message' => 'Data pemilik berhasil disimpan.']);
        }

        if ($action === 'delete_owner') {
            $statement = $pdo->prepare('DELETE FROM pemilik WHERE id_pemilik = :id');
            $statement->execute(['id' => positive_id($input['id'] ?? null)]);
            json_response(['message' => 'Pemilik berhasil dihapus.']);
        }

        if ($action === 'save_business') {
            $id = !empty($input['id']) ? positive_id($input['id']) : null;
            $name = required_text($input, 'nama_usaha', 120, 'Nama usaha');
            $categoryId = positive_id($input['id_kategori'] ?? null);
            $ownerId = positive_id($input['id_pemilik'] ?? null);
            $longitude = coordinate($input, 'longitude', -180, 180, 'Longitude');
            $latitude = coordinate($input, 'latitude', -90, 90, 'Latitude');
            $address = optional_text($input, 'alamat', 255, 'Alamat');
            $description = optional_text($input, 'deskripsi', 1000, 'Deskripsi');
            $price = optional_text($input, 'rentang_harga', 50, 'Rentang harga');
            $hours = optional_text($input, 'jam_buka', 50, 'Jam buka');
            $point = sprintf('POINT(%.8F %.8F)', $longitude, $latitude);
            $geometry = "ST_GeomFromText(:point, 4326, 'axis-order=long-lat')";
            if ($id) {
                $statement = $pdo->prepare("UPDATE umkm_lokasi SET nama_usaha=:name, id_kategori=:category, id_pemilik=:owner, alamat=:address, deskripsi=:description, rentang_harga=:price, jam_buka=:hours, titik_koordinat={$geometry}, updated_at=CURRENT_TIMESTAMP WHERE id_umkm=:id");
                $statement->execute(['name' => $name, 'category' => $categoryId, 'owner' => $ownerId, 'address' => $address, 'description' => $description, 'price' => $price, 'hours' => $hours, 'point' => $point, 'id' => $id]);
            } else {
                $statement = $pdo->prepare("INSERT INTO umkm_lokasi (nama_usaha, id_kategori, id_pemilik, alamat, deskripsi, rentang_harga, jam_buka, titik_koordinat) VALUES (:name, :category, :owner, :address, :description, :price, :hours, {$geometry})");
                $statement->execute(['name' => $name, 'category' => $categoryId, 'owner' => $ownerId, 'address' => $address, 'description' => $description, 'price' => $price, 'hours' => $hours, 'point' => $point]);
            }
            json_response(['message' => 'Data UMKM berhasil disimpan.']);
        }

        if ($action === 'verify_business') {
            $statement = $pdo->prepare("UPDATE umkm_lokasi SET status_verifikasi = 'Terverifikasi' WHERE id_umkm = :id AND status_verifikasi = 'Menunggu'");
            $statement->execute(['id' => positive_id($input['id'] ?? null)]);
            json_response(['message' => $statement->rowCount() ? 'UMKM berhasil diverifikasi.' : 'Data tidak ditemukan atau sudah diverifikasi.']);
        }

        if ($action === 'delete_business') {
            $statement = $pdo->prepare('DELETE FROM umkm_lokasi WHERE id_umkm = :id');
            $statement->execute(['id' => positive_id($input['id'] ?? null)]);
            json_response(['message' => 'Data UMKM berhasil dihapus.']);
        }
    }

    json_response(['error' => 'Aksi tidak dikenali.'], 404);
} catch (PDOException $exception) {
    error_log('Database API error: ' . $exception->getMessage());
    if ($exception->getCode() === '23000') {
        json_response(['error' => 'Data tidak dapat disimpan atau dihapus karena nama duplikat atau masih digunakan oleh data UMKM.'], 409);
    }
    json_response(['error' => 'Terjadi kesalahan basis data. Periksa log PHP untuk detailnya.'], 500);
} catch (Throwable $exception) {
    error_log('API error: ' . $exception->getMessage());
    json_response(['error' => 'Permintaan tidak dapat diproses. Periksa log PHP untuk detailnya.'], 500);
}

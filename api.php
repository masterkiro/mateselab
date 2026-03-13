<?php
// Atur zona waktu ke Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');

// FILE: api.php
// Fungsi: Backend untuk menangani Database JSON dan Upload File

session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$dataFile = 'matese_data.json';
$uploadDir = 'uploads/'; // Folder foto

// 1. Inisialisasi Database
if (!file_exists($dataFile)) {
    $defaultData = [
        'publications' => [
            ['id' => 1, 'title' => "Analisis Kualitas Air Sungai Brantas", 'author' => "Dr. Budi Santoso", 'year' => 2023, 'type' => "Jurnal", 'abstract' => "Studi parameter fisika kimia air."],
            ['id' => 2, 'title' => "Sistem Monitoring Suhu IoT", 'author' => "Siti Aminah", 'year' => 2024, 'type' => "Prosiding", 'abstract' => "Implementasi ESP32 untuk lab."]
        ],
        'gallery' => [
            ['id' => 1, 'title' => "Penelitian Lab", 'url' => "https://images.unsplash.com/photo-1581093458791-9f3c3900df4b?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80"],
            ['id' => 2, 'title' => "Diskusi Tim", 'url' => "https://images.unsplash.com/photo-1517048676732-d65bc937f952?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80"]
        ],
        'submissions' => []
    ];
    file_put_contents($dataFile, json_encode($defaultData, JSON_PRETTY_PRINT));
}

// 2. Buat folder jika belum ada
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// 3. Routing
$action = isset($_GET['action']) ? $_GET['action'] : '';

// --- API GET DATA ---
// --- UPDATE DI BAGIAN API GET DATA ---
if ($action === 'get_data') {
    $currentData = json_decode(file_get_contents($dataFile), true);
    $category = isset($_GET['category']) ? $_GET['category'] : 'all'; // Baca kategori dari URL

    $response = [
        'is_logged_in' => isset($_SESSION['admin_logged_in']),
        'publications' => [],
        'gallery' => []
    ];

    // Filter Data Publikasi (Jurnal/Berita)
    if (isset($currentData['publications'])) {
        foreach ($currentData['publications'] as $pub) {
            // Jika kategori 'all' atau cocok dengan kategori yang diminta, masukkan
            // (Kita asumsikan nanti ada field 'category' di data, kalau tidak ada anggap umum)
            if ($category === 'all' || (isset($pub['category']) && $pub['category'] === $category)) {
                $response['publications'][] = $pub;
            }
        }
    }

    // Filter Galeri (Foto)
    if (isset($currentData['gallery'])) {
        foreach ($currentData['gallery'] as $img) {
            if ($category === 'all' || (isset($img['category']) && $img['category'] === $category)) {
                $response['gallery'][] = $img;
            }
        }
    }

    echo json_encode($response);
    exit;
}
// --- END UPDATE ---

// --- API LOGIN ---
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    if ($input['username'] === 'admin' && $input['password'] === 'admin123') {
        $_SESSION['admin_logged_in'] = true;
        echo json_encode(['status' => 'success']);
    } else {
        http_response_code(401);
        echo json_encode(['status' => 'error', 'message' => 'Login gagal']);
    }
    exit;
}

// --- API LOGOUT ---
if ($action === 'logout') {
    session_destroy();
    echo json_encode(['status' => 'success']);
    exit;
}

// --- API UPLOAD GAMBAR ---
if ($action === 'upload_image' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $tmpName = $_FILES['image']['tmp_name'];
        $name = basename($_FILES['image']['name']);
        $newName = time() . '_' . $name; 
        $targetPath = $uploadDir . $newName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            // Return path relatif untuk HTML
            $webPath = 'uploads/' . $newName;
            echo json_encode(['status' => 'success', 'url' => $webPath]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal simpan file']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Tidak ada file']);
    }
    exit;
}

// --- API SIMPAN DATA JSON ---
if ($action === 'save_data' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error']);
        exit;
    }
    $currentData = json_decode(file_get_contents($dataFile), true);
    $input = json_decode(file_get_contents('php://input'), true);
    
    if ($input) {
        $newData = [
            'publications' => $input['publications'] ?? $currentData['publications'],
            'gallery' => $input['gallery'] ?? $currentData['gallery']
        ];
        file_put_contents($dataFile, json_encode($newData, JSON_PRETTY_PRINT));
        echo json_encode(['status' => 'success']);
    }
    exit;
}

// --- API BARU: SUBMIT PAPER AKADEMIK ---
if ($action === 'submit_paper' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentData = json_decode(file_get_contents($dataFile), true);
    $input = json_decode(file_get_contents('php://input'), true);

    if ($input) {
        // Buat data submission baru
        $newSubmission = [
            'id' => time(),
            'name' => $input['name'],
            'institution' => $input['institution'],
            'title' => $input['title'],
            'output' => $input['output'],
            'date' => date('Y-m-d H:i:s')
        ];

        // Pastikan array submissions ada
        if (!isset($currentData['submissions'])) {
            $currentData['submissions'] = [];
        }

        // Simpan ke array
        $currentData['submissions'][] = $newSubmission;

        // Tulis ulang file JSON
        if (file_put_contents($dataFile, json_encode($currentData, JSON_PRETTY_PRINT))) {
            echo json_encode(['status' => 'success', 'message' => 'Paper berhasil dikirim!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menulis database']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data kosong']);
    }
    exit;
}

// --- API SUBMIT REGISTRATION (Full Form) ---
if ($action === 'submit_registration' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentData = json_decode(file_get_contents($dataFile), true);
    
    // Handle both JSON and form data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        // Fallback to form data
        $input = $_POST;
    }

    if ($input) {
        // Handle file uploads
        $paymentFile = '';
        $abstractFile = '';
        
        if (isset($_FILES['payment']) && $_FILES['payment']['error'] === UPLOAD_ERR_OK) {
            $paymentName = time() . '_' . basename($_FILES['payment']['name']);
            $paymentTarget = $uploadDir . $paymentName;
            if (move_uploaded_file($_FILES['payment']['tmp_name'], $paymentTarget)) {
                $paymentFile = 'uploads/' . $paymentName;
            }
        }
        
        if (isset($_FILES['abstract']) && $_FILES['abstract']['error'] === UPLOAD_ERR_OK) {
            $abstractName = time() . '_' . basename($_FILES['abstract']['name']);
            $abstractTarget = $uploadDir . $abstractName;
            if (move_uploaded_file($_FILES['abstract']['tmp_name'], $abstractTarget)) {
                $abstractFile = 'uploads/' . $abstractName;
            }
        }

        // Create new submission data
        $newSubmission = [
            'id' => time(),
            'first_name' => $input['first_name'] ?? '',
            'last_name' => $input['last_name'] ?? '',
            'email' => $input['email'] ?? '',
            'phone' => $input['phone'] ?? '',
            'institution' => $input['institution'] ?? '',
            'participant' => $input['participant'] ?? '',
            'nationality' => $input['nationality'] ?? '',
            'country' => $input['country'] ?? '',
            'sub_topic' => $input['sub_topic'] ?? '',
            'presence' => $input['presence'] ?? '',
            'information_source' => $input['information_source'] ?? '',
            'payment_file' => $paymentFile,
            'abstract_file' => $abstractFile,
            'date' => date('Y-m-d H:i:s')
        ];

        // Ensure submissions array exists
        if (!isset($currentData['submissions'])) {
            $currentData['submissions'] = [];
        }

        // Save to array
        $currentData['submissions'][] = $newSubmission;

        // Write JSON file
        if (file_put_contents($dataFile, json_encode($currentData, JSON_PRETTY_PRINT))) {
            echo json_encode(['status' => 'success', 'message' => 'Submission berhasil!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan data']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data kosong']);
    }
    exit;
}

// --- API MANAGE SUBMISSIONS (TRASH / RESTORE / DELETE) ---
if ($action === 'manage_submissions' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_logged_in'])) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
        exit;
    }
    
    $currentData = json_decode(file_get_contents($dataFile), true);
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || empty($input['ids'])) {
        echo json_encode(['status' => 'error', 'message' => 'No ids provided']);
        exit;
    }

    $action_type = $input['action_type']; // 'trash', 'restore', 'delete_permanent'
    $ids = $input['ids'];

    if (!isset($currentData['submissions'])) $currentData['submissions'] = [];
    if (!isset($currentData['trash_submissions'])) $currentData['trash_submissions'] = [];

    if ($action_type === 'trash') {
        foreach ($currentData['submissions'] as $k => $sub) {
            if (in_array((string)$sub['id'], array_map('strval', $ids))) {
                $currentData['trash_submissions'][] = $sub;
                unset($currentData['submissions'][$k]);
            }
        }
        $currentData['submissions'] = array_values($currentData['submissions']);
    } elseif ($action_type === 'restore') {
        foreach ($currentData['trash_submissions'] as $k => $sub) {
            if (in_array((string)$sub['id'], array_map('strval', $ids))) {
                $currentData['submissions'][] = $sub;
                unset($currentData['trash_submissions'][$k]);
            }
        }
        $currentData['trash_submissions'] = array_values($currentData['trash_submissions']);
    } elseif ($action_type === 'delete_permanent') {
        foreach ($currentData['trash_submissions'] as $k => $sub) {
            if (in_array((string)$sub['id'], array_map('strval', $ids))) {
                if (!empty($sub['payment_file']) && file_exists($sub['payment_file'])) unlink($sub['payment_file']);
                if (!empty($sub['abstract_file']) && file_exists($sub['abstract_file'])) unlink($sub['abstract_file']);
                unset($currentData['trash_submissions'][$k]);
            }
        }
        $currentData['trash_submissions'] = array_values($currentData['trash_submissions']);
    }

    if (file_put_contents($dataFile, json_encode($currentData, JSON_PRETTY_PRINT))) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Gagal mengubah data']);
    }
    exit;
}

// --- API GET SUBMISSIONS ---
if ($action === 'get_submissions') {
    $currentData = json_decode(file_get_contents($dataFile), true);
    $submissions = isset($currentData['submissions']) ? $currentData['submissions'] : [];
    $trash_submissions = isset($currentData['trash_submissions']) ? $currentData['trash_submissions'] : [];
    
    // Reverse to show newest first
    $submissions = array_reverse($submissions);
    $trash_submissions = array_reverse($trash_submissions);
    
    echo json_encode([
        'status' => 'success',
        'submissions' => $submissions,
        'trash_submissions' => $trash_submissions
    ]);
    exit;
}
?>

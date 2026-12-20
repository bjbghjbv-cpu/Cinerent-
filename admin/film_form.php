<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$uploadDir = __DIR__ . '/../uploads/posters';
$editId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $editId > 0;
$title = $isEdit ? 'Edit Film' : 'Add New Film';
$errors = [];
$old = ['title' => '', 'description' => '', 'director' => '', 'releaseYear' => '', 'stock' => '', 'genreId' => 0, 'image' => null];

if ($isEdit) {
    $stmt = $conn->prepare('SELECT * FROM Films WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $film = $stmt->get_result()->fetch_assoc();
    if (!$film) {
        set_flash('Film not found.', 'error');
        redirect('admin/films.php');
    }
    $old['image'] = $film['image']; // kept on POST too, so a save without a new poster keeps it
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $old = array_merge($old, ['title' => $film['title'], 'description' => $film['description'], 'director' => $film['director'],
            'releaseYear' => $film['releaseYear'], 'stock' => $film['stock'], 'genreId' => (int) $film['genreId']]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['director'] = trim($_POST['director'] ?? '');
    $old['releaseYear'] = trim($_POST['release_year'] ?? '');
    $old['stock'] = trim($_POST['stock'] ?? '');
    $old['genreId'] = (int) ($_POST['genre_id'] ?? 0);

    $len = fn($s) => mb_strlen($s);
    if ($old['title'] === '') {
        $errors['title'] = 'Film title is required.';
    } elseif ($len($old['title']) < 3 || $len($old['title']) > 50) {
        $errors['title'] = 'Film title must be 3–50 characters.';
    }
    if ($old['description'] === '') {
        $errors['description'] = 'Description is required.';
    } elseif ($len($old['description']) > 300) {
        $errors['description'] = 'Description must be at most 300 characters.';
    }
    if ($old['director'] === '') {
        $errors['director'] = 'Director is required.';
    } elseif ($len($old['director']) > 50) {
        $errors['director'] = 'Director must be at most 50 characters.';
    }
    if ($old['releaseYear'] === '') {
        $errors['release_year'] = 'Release year is required.';
    } elseif (!ctype_digit($old['releaseYear'])) {
        $errors['release_year'] = 'Release year must be numeric.';
    } elseif ((int) $old['releaseYear'] > (int) date('Y')) {
        $errors['release_year'] = 'Release year cannot exceed ' . date('Y') . '.';
    }
    if ($old['stock'] === '') {
        $errors['stock'] = 'Stock is required.';
    } elseif (!ctype_digit($old['stock'])) {
        $errors['stock'] = 'Stock must be a whole number, 0 or more.';
    }
    if ($old['genreId'] <= 0) {
        $errors['genre_id'] = 'Please choose a genre.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM Genres WHERE id = ?');
        $stmt->bind_param('i', $old['genreId']);
        $stmt->execute();
        if (!$stmt->get_result()->fetch_assoc()) {
            $errors['genre_id'] = 'Please choose a genre from the list.';
        }
    }

    // Poster: required on add, optional on edit. Only .jpg and .png.
    $newImage = null;
    $file = $_FILES['image'] ?? null;
    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $mime = $file['error'] === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
        $ext = $mime === 'image/jpeg' ? 'jpg' : ($mime === 'image/png' ? 'png' : null);
        if ($file['error'] !== UPLOAD_ERR_OK || !$ext) {
            $errors['image'] = 'Poster must be a .jpg or .png image.';
        } else {
            $newImage = uniqid('poster_', true) . '.' . $ext;
        }
    } elseif (!$isEdit) {
        $errors['image'] = 'Poster image is required.';
    }

    if (!$errors) {
        if ($newImage !== null) {
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }
            move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $newImage);
        }
        $imageToSave = $newImage ?? $old['image'];
        $year = (int) $old['releaseYear'];
        $stock = (int) $old['stock'];

        if ($isEdit) {
            $stmt = $conn->prepare('UPDATE Films SET genreId = ?, title = ?, description = ?, director = ?, releaseYear = ?, stock = ?, image = ? WHERE id = ?');
            $stmt->bind_param('isssiisi', $old['genreId'], $old['title'], $old['description'], $old['director'], $year, $stock, $imageToSave, $editId);
            $stmt->execute();
            if ($newImage !== null && !empty($old['image'])) {
                @unlink($uploadDir . '/' . $old['image']);
            }
            set_flash('"' . $old['title'] . '" was updated.');
        } else {
            $stmt = $conn->prepare('INSERT INTO Films (genreId, title, description, director, releaseYear, stock, image) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->bind_param('isssiis', $old['genreId'], $old['title'], $old['description'], $old['director'], $year, $stock, $imageToSave);
            $stmt->execute();
            set_flash('"' . $old['title'] . '" was added.');
        }
        redirect('admin/films.php');
    }
}

$genres = $conn->query('SELECT id, name FROM Genres ORDER BY name')->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/../includes/header.php';
?>
<div class="form-card film-form">
    <div class="form-head">
        <div class="page-title"><?= $isEdit ? '&#9998; Edit Film' : '+ Add New Film' ?></div>
        <a class="back" href="films.php">&larr; Back to Manage Films</a>
        <div style="height:1px;background:var(--border);margin-top:14px"></div>
    </div>

    <section class="card">
        <form method="post" action="film_form.php<?= $isEdit ? '?id=' . $editId : '' ?>" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="id" value="<?= $editId ?>">
            <div class="form-group<?= has_error($errors, 'title') ?>">
                <label for="title">Film Title <span class="req">*</span></label>
                <input type="text" id="title" name="title" placeholder="3–50 characters" value="<?= e($old['title']) ?>">
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="form-group<?= has_error($errors, 'description') ?>">
                <label for="description">Description <span class="req">*</span></label>
                <textarea id="description" name="description" placeholder="Film synopsis…"><?= e($old['description']) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="form-row-2">
                <div class="form-group<?= has_error($errors, 'director') ?>">
                    <label for="director">Director <span class="req">*</span></label>
                    <input type="text" id="director" name="director" placeholder="Max 50 characters" value="<?= e($old['director']) ?>">
                    <?= field_error($errors, 'director') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'release_year') ?>">
                    <label for="release_year">Release Year <span class="req">*</span></label>
                    <input type="text" id="release_year" name="release_year" placeholder="e.g. 2024" value="<?= e($old['releaseYear']) ?>">
                    <?= field_error($errors, 'release_year') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'stock') ?>">
                    <label for="stock">Stock <span class="req">*</span></label>
                    <input type="text" id="stock" name="stock" placeholder="0+" value="<?= e($old['stock']) ?>">
                    <?= field_error($errors, 'stock') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'genre_id') ?>">
                    <label for="genre_id">Genre <span class="req">*</span></label>
                    <select id="genre_id" name="genre_id">
                        <option value="0">-- Select Genre --</option>
                        <?php foreach ($genres as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"<?= $old['genreId'] === (int) $g['id'] ? ' selected' : '' ?>><?= e($g['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'genre_id') ?>
                </div>
            </div>
            <div class="form-group<?= has_error($errors, 'image') ?>">
                <label for="image">Poster Image <?php if (!$isEdit): ?><span class="req">*</span><?php endif; ?></label>
                <?php if ($isEdit && !empty($old['image'])): ?>
                    <div style="display:flex;gap:12px;align-items:flex-end;margin-bottom:10px">
                        <img src="../uploads/posters/<?= e($old['image']) ?>" alt="Current poster" style="width:60px;height:86px;object-fit:cover;border-radius:3px">
                        <span class="muted" style="font-size:0.85rem">Current image</span>
                    </div>
                <?php endif; ?>
                <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                <div class="hint">Accepted: .jpg, .png<?= $isEdit ? ' (leave blank to keep current)' : '' ?></div>
                <?= field_error($errors, 'image') ?>
            </div>
            <div class="form-actions">
                <button class="btn-red" type="submit"><?= $isEdit ? '&#10003; Save Changes' : '+ Add Film' ?></button>
                <a class="btn-outline" href="films.php">Cancel</a>
            </div>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

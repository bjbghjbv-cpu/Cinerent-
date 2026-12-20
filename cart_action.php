<?php
// Handles add / remove / checkout. Only accepts POST; always redirects back.
require_once __DIR__ . '/includes/auth.php';
require_member();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

$user = current_user();
$action = $_POST['action'] ?? '';
$uid = (int) $user['id'];

if ($action === 'add') {
    $filmId = (int) ($_POST['film_id'] ?? 0);
    $stmt = $conn->prepare('SELECT title, stock FROM Films WHERE id = ?');
    $stmt->bind_param('i', $filmId);
    $stmt->execute();
    $film = $stmt->get_result()->fetch_assoc();

    if (!$film) {
        set_flash('That film does not exist.', 'error');
        redirect('catalog.php');
    }
    if ((int) $film['stock'] <= 0) {
        set_flash('"' . $film['title'] . '" is out of stock.', 'error');
        redirect('film.php?id=' . $filmId);
    }

    $stmt = $conn->prepare('SELECT 1 FROM CartItems WHERE filmId = ? AND userId = ?');
    $stmt->bind_param('ii', $filmId, $uid);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        set_flash('"' . $film['title'] . '" is already in your cart.', 'error');
        redirect('film.php?id=' . $filmId);
    }

    $stmt = $conn->prepare('INSERT INTO CartItems (filmId, userId, addedDate) VALUES (?, ?, CURDATE())');
    $stmt->bind_param('ii', $filmId, $uid);
    $stmt->execute();
    set_flash('"' . $film['title'] . '" added to your cart.');
    redirect('film.php?id=' . $filmId);
}

if ($action === 'remove') {
    $filmId = (int) ($_POST['film_id'] ?? 0);
    $stmt = $conn->prepare('DELETE FROM CartItems WHERE filmId = ? AND userId = ?');
    $stmt->bind_param('ii', $filmId, $uid);
    $stmt->execute();
    set_flash('Film removed from your cart.');
    redirect('cart.php');
}

if ($action === 'checkout') {
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT c.filmId, f.title, f.stock FROM CartItems c JOIN Films f ON f.id = c.filmId WHERE c.userId = ? FOR UPDATE');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if (!$items) {
            throw new RuntimeException('Your cart is empty.');
        }
        foreach ($items as $item) {
            if ((int) $item['stock'] <= 0) {
                throw new RuntimeException('"' . $item['title'] . '" is out of stock. Remove it to continue.');
            }
        }

        $stmt = $conn->prepare("INSERT INTO Rentals (userId, borrowDate, dueDate, status) VALUES (?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Active')");
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $rentalId = $conn->insert_id;

        $detail = $conn->prepare('INSERT INTO RentalDetails (rentalId, filmId) VALUES (?, ?)');
        $stock = $conn->prepare('UPDATE Films SET stock = stock - 1 WHERE id = ? AND stock > 0');
        foreach ($items as $item) {
            $fid = (int) $item['filmId'];
            $detail->bind_param('ii', $rentalId, $fid);
            $detail->execute();
            $stock->bind_param('i', $fid);
            $stock->execute();
        }

        $clear = $conn->prepare('DELETE FROM CartItems WHERE userId = ?');
        $clear->bind_param('i', $uid);
        $clear->execute();

        $conn->commit();
        set_flash('Rental #' . $rentalId . ' confirmed. Please return your films by ' . date('d M Y', strtotime('+7 days')) . '.');
        redirect('rentals.php');
    } catch (RuntimeException $ex) {
        $conn->rollback();
        set_flash($ex->getMessage(), 'error');
        redirect('cart.php');
    }
}

redirect('cart.php');

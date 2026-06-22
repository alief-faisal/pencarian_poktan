<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['id'])) {
    header("Location: auth/login_user_poktan.php");
    exit;
}

$sender_id = $_SESSION['id'];
$receiver_id = isset($_GET['receiver_id']) ? intval($_GET['receiver_id']) : 0;

// Proses simpan pesan masuk via AJAX POST
if (isset($_POST['ajax_send'])) {
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    if (!empty($msg)) {
        mysqli_query($conn, "INSERT INTO messages (sender_id, receiver_id, message_text) VALUES ($sender_id, $receiver_id, '$msg')");
    }
    exit;
}

// Proses ambil pesan masuk via AJAX GET
if (isset($_GET['ajax_fetch'])) {
    $chats = query("SELECT * FROM messages WHERE (sender_id = $sender_id AND receiver_id = $receiver_id) OR (sender_id = $receiver_id AND receiver_id = $sender_id) ORDER BY id ASC");
    foreach ($chats as $c) {
        $align = ($c['sender_id'] == $sender_id) ? 'justify-end' : 'justify-start';
        $bg = ($c['sender_id'] == $sender_id) ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-800';
        echo '<div class="flex '. $align .' mb-2"><div class="max-w-xs px-3 py-1.5 rounded-lg text-xs '. $bg .'">'. htmlspecialchars($c['message_text']) .'</div></div>';
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Sipoktan Chat Box</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-['Inter'] text-xs text-slate-800">
    <div class="max-w-md mx-auto h-screen flex flex-col bg-white border-x border-slate-200">
        <div class="bg-emerald-600 p-4 text-white font-medium flex items-center justify-between shadow-sm">
            <span><i class="far fa-comments mr-2"></i>Ruang Obrolan Tani</span>
            <a href="index.php" class="text-emerald-100 text-[11px]">Tutup</a>
        </div>

        <div id="chatBox" class="flex-1 p-4 overflow-y-auto bg-slate-50/50"></div>

        <div class="p-3 border-t border-slate-200 bg-white">
            <form id="chatForm" class="flex gap-2">
                <input type="text" id="msgInput" placeholder="Ketik pesan konfirmasi di sini..."
                    class="flex-1 px-3 py-2 border border-slate-300 rounded focus:outline-none focus:border-emerald-600"
                    autocomplete="off">
                <button type="submit"
                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded font-medium">Kirim</button>
            </form>
        </div>
    </div>

    <script>
    const chatBox = document.getElementById('chatBox');
    const chatForm = document.getElementById('chatForm');
    const msgInput = document.getElementById('msgInput');

    function fetchMessages() {
        fetch('chat.php?receiver_id=<?= $receiver_id ?>&ajax_fetch=1')
            .then(res => res.text())
            .then(data => {
                chatBox.innerHTML = data;
                chatBox.scrollTop = chatBox.scrollHeight;
            });
    }

    chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const txt = msgInput.value.trim();
        if (!txt) return;

        const formData = new FormData();
        formData.append('ajax_send', '1');
        formData.append('message', txt);

        fetch('chat.php?receiver_id=<?= $receiver_id ?>', {
                method: 'POST',
                body: formData
            })
            .then(() => {
                msgInput.value = '';
                fetchMessages();
            });
    });

    // Loop pooling interval realtime (1.5 detik sekali)
    setInterval(fetchMessages, 1500);
    fetchMessages();
    </script>
</body>

</html>